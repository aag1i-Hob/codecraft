<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DailyChallengeCompletion extends Model
{
    protected $fillable = ['daily_challenge_id','user_id','answer_id','is_correct'];
    protected $casts = ['is_correct'=>'boolean'];
}
