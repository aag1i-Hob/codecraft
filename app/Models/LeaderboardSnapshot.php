<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class LeaderboardSnapshot extends Model
{
    protected $fillable = ['user_id','period','period_key','rank','xp_points','exams_count'];
}
