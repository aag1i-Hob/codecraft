<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    protected $fillable = [
        'user_id','exam_id','status','question_order',
        'score','percentage','started_at','expires_at','completed_at',
        'time_taken','total_questions','variant','draft_answers',
    ];

    protected $casts = [
        'question_order' => 'array',
        'draft_answers'  => 'array',   // { "question_id": answer_id, ... }
        'started_at'     => 'datetime',
        'expires_at'     => 'datetime',
        'completed_at'   => 'datetime',
    ];

    public function user(): BelongsTo    { return $this->belongsTo(User::class); }
    public function exam(): BelongsTo    { return $this->belongsTo(Exam::class); }
    public function responses(): HasMany { return $this->hasMany(ExamResponse::class); }

    public function getGradeAttribute(): string
    {
        $p = $this->percentage ?? 0;
        return match(true) {
            $p >= 90 => 'A',
            $p >= 80 => 'B',
            $p >= 70 => 'C',
            $p >= 60 => 'D',
            default  => 'F',
        };
    }

    public function getPassedAttribute(): bool
    {
        return ($this->percentage ?? 0) >= ($this->exam?->passing_score ?? 60);
    }

    public function getTimeTakenFormattedAttribute(): string
    {
        $t = $this->time_taken ?? 0;
        return gmdate('i:s', $t);
    }
}
