<?php

namespace App\Contracts;

use App\Data\ProfileData;

interface ProfileProvider
{
    public function fetch(string $username): ProfileData;
}
