<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassroomAttendance extends Model
{
    protected $table = 'classroom_attendance';

    protected $fillable = [
        'classroom_id', 'user_id', 'date', 'status', 'note', 'marked_by',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    /** Mongolian label for status. */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'present'  => 'Ирсэн',
            'absent'   => 'Тасалсан',
            'late'     => 'Хоцорсон',
            'excused'  => 'Чөлөөтэй',
            default    => '—',
        };
    }
}
