<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class LessonProgress extends Model
{
    protected $fillable = ['user_id','lesson_id','completed','progress_percent','last_watched_at'];
    protected $casts = ['completed'=>'boolean','last_watched_at'=>'datetime'];
}
