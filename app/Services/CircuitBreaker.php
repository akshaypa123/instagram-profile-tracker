<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * States: CLOSED → OPEN → HALF_OPEN → CLOSED
 *
 *   CLOSED:    normal operation. Failures increment counter.
 *   OPEN:      after N failures. All calls deferred for TIMEOUT seconds.
 *   HALF_OPEN: one probe allowed after timeout. Success closes; failure re-opens.
 */
class CircuitBreaker
{
    private string $failureKey;
    private string $stateKey;
    private string $openedAtKey;
    private int    $threshold;
    private int    $timeoutSeconds;

    public function __construct(string $service = 'apify')
    {
        $this->failureKey     = "circuit:{$service}:failures";
        $this->stateKey       = "circuit:{$service}:state";
        $this->openedAtKey    = "circuit:{$service}:opened_at";
        $this->threshold      = (int) config('app.circuit_breaker_threshold', 10);
        $this->timeoutSeconds = (int) config('app.circuit_breaker_timeout', 120);
    }

    public function isOpen(): bool
    {
        $state = Redis::get($this->stateKey);

        if ($state === 'open') {
            $openedAt = (float) Redis::get($this->openedAtKey);
            if ((microtime(true) - $openedAt) >= $this->timeoutSeconds) {
                // Transition to HALF_OPEN — allow one probe
                Redis::set($this->stateKey, 'half_open');
                Log::info('[CircuitBreaker] Transitioning to HALF_OPEN — probe allowed.');
                return false;
            }
            return true; // still OPEN
        }

        return false;
    }

    public function recordSuccess(): void
    {
        Redis::del($this->failureKey);
        Redis::set($this->stateKey, 'closed');
        Log::info('[CircuitBreaker] Circuit CLOSED after success.');
    }

    public function recordFailure(): void
    {
        $failures = Redis::incr($this->failureKey);
        Redis::expire($this->failureKey, 3600);

        if ($failures >= $this->threshold) {
            Redis::set($this->stateKey, 'open');
            Redis::set($this->openedAtKey, microtime(true));
            Log::error("[CircuitBreaker] Circuit OPENED after {$failures} failures.");
        }
    }
}
