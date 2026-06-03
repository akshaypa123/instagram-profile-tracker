<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\ProfileSnapshot;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            'cristiano',
            'leomessi',
            'kyliejenner',
        ];

        foreach ($samples as $username) {

            $currentFollowers = rand(1000000, 500000000);

            $profile = Profile::factory()->create([
                'username'          => $username,
                'status'            => 'fetched',
                'followers_count'   => $currentFollowers,
                'last_refreshed_at' => now()->subMinutes(rand(5, 200)),
            ]);

            $followers = $currentFollowers - 100000;

            $snapshots = [];

            for ($i = 30; $i >= 0; $i--) {

                $followers += rand(100, 5000);

                $snapshots[] = [
                    'profile_id'      => $profile->id,
                    'followers_count' => $followers,
                    'follower_delta'  => rand(-1000, 5000),
                    'fetched_at'      => now()->subDays($i),
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
            }

            ProfileSnapshot::insert($snapshots);
        }

        // Additional test data
        Profile::factory()
            ->count(1000)
            ->create();

        Profile::factory()
            ->count(100)
            ->has(ProfileSnapshot::factory()->count(100))
            ->create();
    }
}