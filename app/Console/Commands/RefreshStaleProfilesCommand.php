<?php

namespace App\Console\Commands;

use App\Jobs\FetchProfileJob;
use App\Models\Profile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RefreshStaleProfilesCommand extends Command
{
    protected $signature   = 'profiles:refresh-stale';
    protected $description = 'Enqueue FetchProfileJob for profiles stale > 1 hour';

    public function handle(): int
    {
        // Prevent overlapping runs (§4.A.3)
        $lock = Cache::lock('profiles:refresh-stale', 600); // 10-min TTL matches schedule

        if (! $lock->get()) {
            $this->warn('Previous run still in progress — skipping.');
            return self::SUCCESS;
        }

        try {
            $stale = Profile::query()
                ->where(function ($q) {
                    $q->whereNull('last_refreshed_at')
                      ->orWhere('last_refreshed_at', '<', now()->subHour());
                })
                ->whereNotIn('status', ['fetching']) // skip already-in-progress
                ->get();

            foreach ($stale as $profile) {
                FetchProfileJob::dispatch($profile->id);
            }

            $this->info("Dispatched {$stale->count()} jobs.");
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }
}
