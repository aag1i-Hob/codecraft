<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumPost extends Model
{
    protected $fillable = ['user_id','title','body','subject_id','views','is_pinned','is_locked'];
    protected $casts = ['is_pinned'=>'boolean','is_locked'=>'boolean'];
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function replies(): HasMany  { return $this->hasMany(ForumReply::class, 'post_id'); }
}
