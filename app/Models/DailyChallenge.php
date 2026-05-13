<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DailyChallenge extends Model
{
    protected $fillable = ['question_id','challenge_date','xp_reward','is_active'];
    protected $casts = ['challenge_date'=>'date','is_active'=>'boolean'];
    public function question() { return $this->belongsTo(Question::class); }
    public function completions() { return $this->hasMany(DailyChallengeCompletion::class); }
    public static function today(): ?self {
        return static::where('challenge_date', today())->where('is_active',true)->with('question.answers')->first();
    }
    public function isCompletedByUser(int $userId): bool {
        return $this->completions()->where('user_id', $userId)->exists();
    }
}
