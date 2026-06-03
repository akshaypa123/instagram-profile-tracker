<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profile extends Model
{
     protected $fillable = [
        'username',
        'platform',
        'status',
        'error_message',
        'followers_count',
        'following_count',
        'posts_count',
        'bio',
        'profile_picture_url',
        'full_name',
        'last_refreshed_at',
    ];

    protected $casts = [
        'last_refreshed_at' => 'datetime',
        'followers_count'   => 'integer',
        'following_count'   => 'integer',
        'posts_count'       => 'integer',
    ];

    public function snapshots(): HasMany
    {
        return $this->hasMany(ProfileSnapshot::class)->orderByDesc('fetched_at');
    }

    public function latestSnapshot(): HasMany
    {
        return $this->hasMany(ProfileSnapshot::class)->latest('fetched_at')->limit(1);
    }
}
