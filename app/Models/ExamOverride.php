<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Багшийн гар үнэлгээ.
 *
 * Auto-grading нь % болон оноог автоматаар тооцоолно. Гэвч багш
 * нөхцөл байдлыг харгалзан өөрчилж, тайлбар нэмэх боломжтой.
 * Эх оноо нь хадгалагдана (original_*).
 */
class ExamOverride extends Model
{
    protected $fillable = [
        'exam_session_id', 'teacher_id',
        'original_score', 'adjusted_score',
        'original_percentage', 'adjusted_percentage',
        'teacher_comment', 'reason',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
