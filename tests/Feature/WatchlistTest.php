<?php

namespace Tests\Feature;

use App\Jobs\FetchProfileJob;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WatchlistTest extends TestCase
{
    public function test_watchlist_returns_profiles_in_props(): void
    {
        $user    = User::factory()->create();
        $profile = Profile::factory()->create(['username' => 'testuser', 'status' => 'fetched']);

        $this->actingAs($user)
             ->get('/watchlist')
             ->assertInertia(fn ($page) =>
                 $page->component('Watchlist/Index')
                      ->has('profiles.data', 1)
                      ->where('profiles.data.0.username', 'testuser')
             );
    }

    public function test_adding_handle_dispatches_job(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
             ->post('/watchlist', ['username' => '@TestUser'])
             ->assertRedirect();

        Queue::assertPushed(FetchProfileJob::class, fn ($job) =>
            Profile::find($job->profileId)?->username === 'testuser'
        );
    }

    public function test_refetch_button_dispatches_job(): void
    {
        Queue::fake();
        $user    = User::factory()->create();
        $profile = Profile::factory()->create();

        $this->actingAs($user)->post("/watchlist/{$profile->id}/refetch");

        Queue::assertPushed(FetchProfileJob::class, fn ($job) =>
            $job->profileId === $profile->id
        );
    }
}
