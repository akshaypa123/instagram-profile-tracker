<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function check()
    {
        $failing = [];

        // DB check
        try {
            DB::selectOne('SELECT 1');
        } catch (\Throwable) {
            $failing[] = 'database';
        }

        // Redis check
        try {
            Redis::ping();
        } catch (\Throwable) {
            $failing[] = 'redis';
        }

        // Queue liveness: job writes a heartbeat key; check it's recent
        // In FetchProfileJob::handle(), add: Cache::put('queue:heartbeat', now(), 600);
        $lastJobAt = Cache::get('queue:heartbeat');
        if (! $lastJobAt || now()->diffInMinutes($lastJobAt) > 5) {
            $failing[] = 'queue';
        }

        if (! empty($failing)) {
            return response()->json([
                'status'  => 'degraded',
                'failing' => $failing,
            ], 503);
        }

        return response()->json(['status' => 'ok'], 200);
    }
}
