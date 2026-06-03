<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'profile_id', 'followers_count', 'following_count',
        'posts_count', 'bio', 'profile_picture_url', 'follower_delta', 'fetched_at',
    ];

    protected $casts = [
        'fetched_at'      => 'datetime',
        'follower_delta'  => 'integer',
        'followers_count' => 'integer',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
