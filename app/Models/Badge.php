<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Badge extends Model
{
    protected $fillable = [
        'name', 'name_mn', 'description', 'icon', 'color',
        'condition_type', 'condition_value', 'condition_meta',
        'xp_reward', 'reward_type', 'reward_meta',
        'is_hidden', 'sort_order',
    ];

    protected $casts = [
        'condition_meta' => 'array',
        'reward_meta'    => 'array',
        'is_hidden'      => 'boolean',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_badges')
            ->withPivot('earned_at', 'reward_claimed', 'reward_claimed_at');
    }

    public function rewards()
    {
        return $this->hasMany(BadgeReward::class);
    }
}
