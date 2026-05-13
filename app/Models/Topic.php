<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
 
class Topic extends Model
{
    protected $fillable = [
        'subject_id',
        'name',
        'name_mn',
        'slug',
        'description',
        'sort_order',
        'is_active',
    ];
 
    // ── Slug автоматаар үүсгэх ────────────────────────────────
    protected static function boot(): void
    {
        parent::boot();
 
        static::creating(function (Topic $topic) {
            if (empty($topic->slug)) {
                $topic->slug = static::uniqueSlug(
                    $topic->name_mn ?? $topic->name ?? 'topic',
                    $topic->subject_id
                );
            }
        });
 
        static::updating(function (Topic $topic) {
            if (empty($topic->slug)) {
                $topic->slug = static::uniqueSlug(
                    $topic->name_mn ?? $topic->name ?? 'topic',
                    $topic->subject_id
                );
            }
        });
    }
 
    /**
     * subject_id + slug хосын unique constraint-ийг хүндэтгэн
     * давтагдахгүй slug үүсгэнэ.
     */
    private static function uniqueSlug(string $name, int|null $subjectId): string
    {
        $base = Str::slug($name);
 
        // Монгол үсэг шингэж Str::slug хоосон болвол random ашиглах
        if (empty($base)) {
            $base = 'topic-' . Str::lower(Str::random(6));
        }
 
        $slug  = $base;
        $count = 1;
 
        while (
            static::where('subject_id', $subjectId)
                  ->where('slug', $slug)
                  ->exists()
        ) {
            $slug = $base . '-' . $count++;
        }
 
        return $slug;
    }
 
    // ── Relationships ─────────────────────────────────────────
 
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
 
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
 
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }
 
    // ── Scopes ────────────────────────────────────────────────
 
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
 