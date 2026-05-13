<?php

namespace App\Notifications;

use App\Models\Badge;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class BadgeEarnedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Badge $badge) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $meta = is_string($this->badge->reward_meta)
            ? json_decode($this->badge->reward_meta, true)
            : ($this->badge->reward_meta ?? []);

        $rewardText = match ($this->badge->reward_type) {
            'coupon'         => ($meta['discount'] ?? 20) . '% хөнгөлөлтийн купон',
            'free_trial'     => ($meta['days'] ?? 7) . ' өдрийн үнэгүй Premium',
            'xp_multiplier'  => 'XP x' . ($meta['multiplier'] ?? 1.5) . ' — ' . ($meta['duration_days'] ?? 7) . ' хоног',
            'premium_unlock' => ($meta['days'] ?? 30) . ' хоногийн Premium',
            'free_exam'      => ($meta['attempts'] ?? 3) . ' үнэгүй шалгалт',
            'cosmetic'       => 'Profile frame',
            default          => null,
        };

        return [
            'type'        => 'badge_earned',
            'badge_id'    => $this->badge->id,
            'badge_name'  => $this->badge->name_mn,
            'badge_icon'  => $this->badge->icon,
            'badge_color' => $this->badge->color,
            'xp_reward'   => $this->badge->xp_reward,
            'reward_type' => $this->badge->reward_type,
            'reward_text' => $rewardText,
            'title'       => '🏆 Achievement нээгдлээ!',
            'message'     => "\"{$this->badge->name_mn}\" badge авлаа!"
                . ($rewardText ? " Reward: {$rewardText}" : ''),
        ];
    }
}
