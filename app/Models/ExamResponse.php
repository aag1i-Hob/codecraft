<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResponse extends Model
{
    protected $fillable = [
        'exam_session_id',
        'question_id',
        'selected_answer_id',
        'is_correct',
        'is_skipped',
        'time_spent_seconds',
    ];

    protected $casts = ['is_correct' => 'boolean', 'is_skipped' => 'boolean'];

    public function examSession(): BelongsTo { return $this->belongsTo(ExamSession::class); }
    public function question(): BelongsTo    { return $this->belongsTo(Question::class); }
    public function selectedAnswer(): BelongsTo { return $this->belongsTo(Answer::class, 'selected_answer_id'); }
}
