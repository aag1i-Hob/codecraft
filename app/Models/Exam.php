<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'title','title_mn','description','cover_image','subject_id','classroom_id','created_by',
        'type','eyesh_year','use_fixed_questions',
        'difficulty','duration_minutes','total_questions',
        'passing_score','is_random','show_answers_after','is_active',
        'is_free','free_attempts','tags','available_from','available_until',
    ];

    protected $casts = [
        'is_random'           => 'boolean',
        'show_answers_after'  => 'boolean',
        'is_active'           => 'boolean',
        'is_free'             => 'boolean',
        'use_fixed_questions' => 'boolean',
        'available_from'      => 'date',
        'available_until'     => 'date',
    ];

    public function classroom() { return $this->belongsTo(\App\Models\Classroom::class); }
    public function subject(): BelongsTo  { return $this->belongsTo(Subject::class); }
    public function sessions(): HasMany   { return $this->hasMany(ExamSession::class); }
    public function questions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'exam_questions')->withPivot('order');
    }

    // ─── Scopes ───────────────────────────────────────────────
    public function scopeMock($query)     { return $query->where('type', 'mock'); }
    public function scopePractice($query) { return $query->where('type', 'practice'); }

    // ─── Accessors ─────────────────────────────────────────────
    public function getCoverUrlAttribute(): ?string
    {
        if ($this->cover_image) return asset('storage/'.$this->cover_image);
        return null;
    }

    public function getTypeIconAttribute(): string
    {
        return match($this->type) {
            'mock'            => '🎯',
            'practice'        => '📝',
            'daily_challenge' => '⚡',
            'topic'           => '📚',
            default           => '📋',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'mock'            => 'Mock шалгалт',
            'practice'        => 'Дасгал',
            'daily_challenge' => 'Өдрийн',
            'topic'           => 'Сэдвийн',
            default           => 'Шалгалт',
        };
    }

    public function getDifficultyColorAttribute(): string
    {
        return match($this->difficulty) {
            'easy'   => '#10b981',
            'medium' => '#f59e0b',
            'hard'   => '#ef4444',
            default  => '#6366f1',
        };
    }

    public function getDifficultyLabelAttribute(): string
    {
        return match($this->difficulty) {
            'easy'   => 'Хялбар',
            'medium' => 'Дунд',
            'hard'   => 'Хэцүү',
            default  => 'Холимог',
        };
    }

    public function getCardGradientAttribute(): string
    {
        $color = $this->subject?->color ?? '#6366f1';
        return "linear-gradient(135deg, {$color}25, {$color}08)";
    }

    public function getTagsArrayAttribute(): array
    {
        return $this->tags ? array_map('trim', explode(',', $this->tags)) : [];
    }

    /** Mock шалгалтын гарчигт жилийг харуулах */
    public function getDisplayTitleAttribute(): string
    {
        $title = $this->title_mn ?: $this->title;
        if ($this->type === 'mock' && $this->eyesh_year) {
            return $this->eyesh_year . ' оны ЭЕШ · ' . $title;
        }
        return $title;
    }
}
