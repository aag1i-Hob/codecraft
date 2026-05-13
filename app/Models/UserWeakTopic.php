<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class UserWeakTopic extends Model
{
    protected $fillable = ['user_id','topic_id','accuracy_rate','total_attempts','correct_count'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function topic(): BelongsTo { return $this->belongsTo(Topic::class); }
    public static function recalculate(int $userId, int $topicId): void
    {
        $responses = ExamResponse::whereHas('question', fn($q) => $q->where('topic_id', $topicId))
            ->whereHas('examSession', fn($q) => $q->where('user_id', $userId))->get();
        if ($responses->isEmpty()) return;
        $total   = $responses->count();
        $correct = $responses->where('is_correct', true)->count();
        self::updateOrCreate(
            ['user_id'=>$userId,'topic_id'=>$topicId],
            ['total_attempts'=>$total,'correct_count'=>$correct,'accuracy_rate'=>round($correct/$total*100,1)]
        );
    }
}
