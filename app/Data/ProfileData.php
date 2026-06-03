<?php

namespace App\Data;

readonly class ProfileData
{
    public function __construct(
        public string  $username,
        public ?string $fullName,
        public ?int    $followersCount,
        public ?int    $followingCount,
        public ?int    $postsCount,
        public ?string $bio,
        public ?string $profilePictureUrl,
    ) {}
}
