<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BadgeReward extends Model
{
    protected $fillable = [
        'user_id', 'badge_id', 'reward_type', 'reward_data',
        'is_active', 'activated_at', 'expires_at',
    ];

    protected $casts = [
        'reward_data'  => 'array',
        'is_active'    => 'boolean',
        'activated_at' => 'datetime',
        'expires_at'   => 'datetime',
    ];

    public function user()   { return $this->belongsTo(User::class); }
    public function badge()  { return $this->belongsTo(Badge::class); }
}
