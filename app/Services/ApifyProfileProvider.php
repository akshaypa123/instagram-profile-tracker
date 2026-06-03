<?php

namespace App\Services;

use App\Contracts\ProfileProvider;
use App\Data\ProfileData;
use App\Exceptions\FatalApiException;
use App\Exceptions\RetriableApiException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApifyProfileProvider implements ProfileProvider
{
    public function fetch(string $username): ProfileData
    {
        $token   = config('services.apify.token');
        $actorId = config('services.apify.actor_id');

        // Start a synchronous Apify run (waits for result)
        $response = Http::timeout(15)          // read timeout
            ->connectTimeout(3)                // connect timeout — 3s reasonable for remote
            ->withToken($token)
            ->post("[api.apify.com](https://api.apify.com/v2/acts/{$actorId}/run-sync-get-dataset-items)", [
                'usernames' => [$username],
            ]);

        // --- Retry classification (§4.B.4) ---
        if ($response->status() === 404) {
            throw new FatalApiException("Handle @{$username} not found (404).");
        }

        if ($response->status() === 401) {
            throw new FatalApiException("API key invalid (401). Stop wasting quota.");
        }

        if ($response->serverError() || $response->status() === 429) {
            throw new RetriableApiException(
                "Retriable error {$response->status()} for @{$username}."
            );
        }

        if ($response->failed()) {
            throw new FatalApiException("Unexpected status {$response->status()}.");
        }

        $items = $response->json();

        if (empty($items) || ! is_array($items)) {
            throw new FatalApiException("Empty payload for @{$username} — handle may be private.");
        }

        $data = $items[0];

        return new ProfileData(
            username:          $data['username'] ?? $username,
            fullName:          $data['fullName'] ?? null,
            followersCount:    $data['followersCount'] ?? null,
            followingCount:    $data['followingsCount'] ?? null,
            postsCount:        $data['postsCount'] ?? null,
            bio:               $data['biography'] ?? null,
            profilePictureUrl: $data['profilePicUrl'] ?? null,
        );
    }
}
