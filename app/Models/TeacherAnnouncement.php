<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Багшийн зарлал.
 *
 * Багш анги тус бүрд (эсвэл бүх ангид) зарлал/мэдэгдэл нийтэлнэ.
 * Сурагч "уншсан" гэж тэмдэглэнэ — read receipt.
 */
class TeacherAnnouncement extends Model
{
    protected $fillable = [
        'teacher_id', 'classroom_id',
        'title', 'body', 'priority',
        'expires_at', 'email_sent',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'email_sent' => 'boolean',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'teacher_announcement_reads', 'announcement_id', 'user_id')
                    ->withPivot('read_at')
                    ->withTimestamps();
    }

    public function getPriorityLabelAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => '🚨 Яаралтай',
            'high'   => '❗ Чухал',
            'normal' => '📌 Энгийн',
            'low'    => '💬 Мэдээлэл',
            default  => '—',
        };
    }

    public function getPriorityColorAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => '#ef4444',
            'high'   => '#f59e0b',
            'normal' => '#6366f1',
            'low'    => '#94a3b8',
            default  => '#94a3b8',
        };
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
