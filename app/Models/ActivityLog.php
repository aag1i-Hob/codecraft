<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id',
        'level', 'description', 'properties', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Үйлдлийн төрлөөс уншихад тохиромжтой эх Монгол текст. */
    public function getActionLabelAttribute(): string
    {
        return match (true) {
            str_starts_with($this->action, 'question.')     => 'Асуулт',
            str_starts_with($this->action, 'exam.')         => 'Шалгалт',
            str_starts_with($this->action, 'lesson.')       => 'Хичээл',
            str_starts_with($this->action, 'user.')         => 'Хэрэглэгч',
            str_starts_with($this->action, 'subscription.') => 'Захиалга',
            str_starts_with($this->action, 'notification.') => 'Мэдэгдэл',
            str_starts_with($this->action, 'settings.')     => 'Тохиргоо',
            str_starts_with($this->action, 'auth.')         => 'Нэвтрэлт',
            default                                         => 'Бусад',
        };
    }

    public function getLevelColorAttribute(): string
    {
        return match ($this->level) {
            'critical' => '#ef4444',
            'warning'  => '#f59e0b',
            default    => '#6366f1',
        };
    }
}
