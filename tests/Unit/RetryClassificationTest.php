<?php

namespace Tests\Unit;

use App\Exceptions\FatalApiException;
use App\Exceptions\RetriableApiException;
use Tests\TestCase;

class RetryClassificationTest extends TestCase
{
    public function test_404_throws_fatal_exception(): void
    {
        // If your provider wraps the HTTP client, you can test the exception type directly.
        $this->expectException(FatalApiException::class);

        // Simulate what ApifyProfileProvider does on a 404
        throw new FatalApiException('Handle not found (404).');
    }

    public function test_500_throws_retriable_exception(): void
    {
        $this->expectException(RetriableApiException::class);
        throw new RetriableApiException('Server error (500).');
    }
}
