<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subject_id', 'topic_id', 'body', 'difficulty',
        'explanation', 'ai_explanation', 'image_path', 'audio_path', 'video_path',
        'year', 'source', 'is_active', 'created_by',
    ];

    protected $casts = ['is_active' => 'boolean'];

    // ─── Relations ────────────────────────────────────────────
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function topic(): BelongsTo   { return $this->belongsTo(Topic::class); }
    public function answers(): HasMany   { return $this->hasMany(Answer::class); }

    // ─── Scopes ───────────────────────────────────────────────
    public function scopeEyeshArchive($query) { return $query->where('source', 'eyesh_archive'); }
    public function scopePractice($query)     { return $query->where('source', 'practice'); }
    public function scopeByYear($query, int $year) { return $query->where('year', $year); }

    // ─── Accessors ────────────────────────────────────────────
    public function getSourceLabelAttribute(): string
    {
        return match($this->source ?? 'practice') {
            'eyesh_archive' => 'ЭЕШ архив',
            default         => 'Дасгал',
        };
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function getAudioUrlAttribute(): ?string
    {
        return $this->audio_path ? asset('storage/' . $this->audio_path) : null;
    }

    public function getVideoUrlAttribute(): ?string
    {
        if (!$this->video_path) return null;
        if (str_starts_with($this->video_path, 'http')) return $this->video_path;
        return asset('storage/' . $this->video_path);
    }

    public function getYoutubeEmbedAttribute(): ?string
    {
        if (!$this->video_path) return null;
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/watch\?v=)([A-Za-z0-9_\-]{11})/', $this->video_path, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
        return null;
    }

    public function getHasMediaAttribute(): bool
    {
        return (bool)($this->image_path || $this->audio_path || $this->video_path);
    }
}
