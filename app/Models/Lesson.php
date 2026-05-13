<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    protected $fillable = [
        'subject_id','topic_id','title','title_mn','description',
        'type','file_path','video_url','duration_minutes',
        'sort_order','is_premium','is_active','views'
    ];

    protected $casts = ['is_premium'=>'boolean','is_active'=>'boolean'];

    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function topic(): BelongsTo { return $this->belongsTo(Topic::class); }
    public function progress(): HasMany { return $this->hasMany(LessonProgress::class); }

    public function userProgress(?int $userId)
    {
        if (!$userId) return null;
        return $this->progress()->where('user_id', $userId)->first();
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? asset('storage/'.$this->file_path) : null;
    }
}
