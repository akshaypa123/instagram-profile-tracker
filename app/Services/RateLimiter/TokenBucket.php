<?php

namespace App\Services\RateLimiter;

use Illuminate\Support\Facades\Redis;

class TokenBucket
{
    private string $key;
    private int    $capacity;
    private int    $refillPerMinute;

    public function __construct(string $key, int $capacity, int $refillPerMinute)
    {
        $this->key            = "token_bucket:{$key}";
        $this->capacity       = $capacity;
        $this->refillPerMinute = $refillPerMinute;
    }

    /**
     * Try to consume one token. Returns true if allowed, false if bucket empty.
     */
    public function consume(): bool
    {
        $now        = microtime(true);
        $bucketData = Redis::get($this->key);

        if ($bucketData) {
            $bucket = json_decode($bucketData, true);
            $tokens = $bucket['tokens'];
            $last   = $bucket['last_refill'];

            // Refill based on elapsed time
            $elapsed       = $now - $last;
            $refillAmount  = ($elapsed / 60) * $this->refillPerMinute;
            $tokens        = min($this->capacity, $tokens + $refillAmount);
        } else {
            $tokens = $this->capacity; // first use: full bucket
        }

        if ($tokens < 1) {
            return false; // bucket empty
        }

        $tokens -= 1;

        Redis::setex($this->key, 3600, json_encode([
            'tokens'      => $tokens,
            'last_refill' => $now,
        ]));

        return true;
    }
}
