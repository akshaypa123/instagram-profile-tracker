<?php

namespace App\Jobs;

use App\Contracts\ProfileProvider;
use App\Exceptions\FatalApiException;
use App\Exceptions\RetriableApiException;
use App\Models\Profile;
use App\Services\CircuitBreaker;
use App\Services\RateLimiter\TokenBucket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FetchProfileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries    = 5;
    public int $maxExceptions = 5;

    public function __construct(public int $profileId) {}

    public function handle(ProfileProvider $provider): void
    {
        $startMs = microtime(true);
        $attempt = $this->attempts();

        $profile = Profile::find($this->profileId);
        if (! $profile) {
            Log::warning('[FetchProfileJob] Profile not found', ['profile_id' => $this->profileId]);
            return;
        }

        // ── Concurrency guard via Postgres advisory lock (§4.B.2) ──────────────
        // pg_try_advisory_lock is connection-scoped — auto-released when connection closes.
        $locked = DB::selectOne('SELECT pg_try_advisory_lock(?) AS acquired', [$this->profileId]);

        if (! $locked->acquired) {
            Log::info('[FetchProfileJob] Another worker holds lock — skipping.', [
                'profile_id' => $this->profileId,
            ]);
            return; // gracefully exit; job marked complete, no retry
        }

        try {
            // ── Circuit breaker check (§4.B.5) ──────────────────────────────────
            $breaker = new CircuitBreaker('apify');
            if ($breaker->isOpen()) {
                Log::warning('[FetchProfileJob] Circuit OPEN — deferring job.', [
                    'profile_id' => $this->profileId,
                ]);
                // Re-dispatch for later; do NOT count as a failure
                static::dispatch($this->profileId)->delay(now()->addSeconds(120));
                return;
            }

            // ── Token bucket rate limiter (§4.B.3) ──────────────────────────────
            $bucket = new TokenBucket(
                'apify',
                config('app.rate_bucket_capacity', 100),
                config('app.rate_refill_per_minute', 10),
            );

            if (! $bucket->consume()) {
                Log::warning('[FetchProfileJob] Rate bucket empty — backing off.', [
                    'profile_id' => $this->profileId,
                ]);
                // Exponential back-off, but do NOT increment failure counter
                $delay = 60 * (2 ** min($attempt - 1, 4));
                static::dispatch($this->profileId)->delay(now()->addSeconds($delay));
                return;
            }

            // ── Mark as fetching ─────────────────────────────────────────────────
            $profile->update(['status' => 'fetching']);

            // ── Call the API ─────────────────────────────────────────────────────
            $data = $provider->fetch($profile->username);

            // ── Transactional write (§4.B.7) ────────────────────────────────────
            DB::transaction(function () use ($profile, $data) {
                $previousFollowers = $profile->followers_count ?? 0;
                $delta             = ($data->followersCount ?? 0) - $previousFollowers;

                $profile->update([
                    'status'              => 'fetched',
                    'followers_count'     => $data->followersCount,
                    'following_count'     => $data->followingCount,
                    'posts_count'         => $data->postsCount,
                    'bio'                 => $data->bio,
                    'profile_picture_url' => $data->profilePictureUrl,
                    'full_name'           => $data->fullName,
                    'last_refreshed_at'   => now(),
                    'error_message'       => null,
                ]);

                $profile->snapshots()->create([
                    'followers_count'     => $data->followersCount,
                    'following_count'     => $data->followingCount,
                    'posts_count'         => $data->postsCount,
                    'bio'                 => $data->bio,
                    'profile_picture_url' => $data->profilePictureUrl,
                    'follower_delta'      => $delta,
                    'fetched_at'          => now(),
                ]);
            });

            $breaker->recordSuccess();

            $durationMs = (int) ((microtime(true) - $startMs) * 1000);
            Log::info('[FetchProfileJob]', [
                'job_id'      => $this->job?->getJobId(),
                'profile_id'  => $this->profileId,
                'attempt'     => $attempt,
                'duration_ms' => $durationMs,
                'outcome'     => 'success',
            ]);

        } catch (FatalApiException $e) {
            // No retries for fatal errors (404, 401, bad payload)
            $profile->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            $breaker->recordFailure();

            $durationMs = (int) ((microtime(true) - $startMs) * 1000);
            Log::error('[FetchProfileJob]', [
                'job_id'      => $this->job?->getJobId(),
                'profile_id'  => $this->profileId,
                'attempt'     => $attempt,
                'duration_ms' => $durationMs,
                'outcome'     => 'fatal',
                'error'       => $e->getMessage(),
            ]);

            $this->fail($e); // marks job as permanently failed, no retry

        } catch (RetriableApiException $e) {
            $breaker->recordFailure();

            $durationMs = (int) ((microtime(true) - $startMs) * 1000);
            Log::warning('[FetchProfileJob]', [
                'job_id'      => $this->job?->getJobId(),
                'profile_id'  => $this->profileId,
                'attempt'     => $attempt,
                'duration_ms' => $durationMs,
                'outcome'     => 'retriable',
                'error'       => $e->getMessage(),
            ]);

            // Exponential backoff with jitter
            $delay = (60 * (2 ** min($attempt - 1, 4))) + random_int(0, 30);
            $this->release($delay);

        } finally {
            // Always release the advisory lock
            DB::selectOne('SELECT pg_advisory_unlock(?)', [$this->profileId]);
        }
    }
}
