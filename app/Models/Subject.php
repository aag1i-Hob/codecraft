<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Subject extends Model
{
    protected $fillable = [
        'name', 'name_mn', 'slug', 'icon', 'color', 'description',
        'sort_order', 'blueprint_weight', 'answer_count', 'is_active',
    ];

    protected $casts = [
        'is_active'        => 'boolean',
        'blueprint_weight' => 'float',
        'answer_count'     => 'integer',
    ];

    // ── Auto-slug ─────────────────────────────────────────────
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Subject $subject) {
            if (empty($subject->slug)) {
                $subject->slug = static::uniqueSlug($subject->name ?? $subject->name_mn ?? 'subject');
            }
        });

        static::updating(function (Subject $subject) {
            if (empty($subject->slug)) {
                $subject->slug = static::uniqueSlug($subject->name ?? $subject->name_mn ?? 'subject', $subject->id);
            }
        });
    }

    private static function uniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base = Str::slug($name);
        if (empty($base)) $base = 'subject-' . Str::lower(Str::random(6));

        $slug  = $base;
        $count = 1;
        while (
            static::where('slug', $slug)
                  ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                  ->exists()
        ) {
            $slug = $base . '-' . $count++;
        }
        return $slug;
    }

    // ── Relationships ─────────────────────────────────────────
    public function topics(): HasMany    { return $this->hasMany(Topic::class); }
    public function questions(): HasMany { return $this->hasMany(Question::class); }
    public function exams(): HasMany     { return $this->hasMany(Exam::class); }
    public function lessons(): HasMany   { return $this->hasMany(Lesson::class); }

    // ── 800 оноо тооцоолох ───────────────────────────────────
    /**
     * Тодорхой оноо (0–total) -оос 800-ын системд хэдэн оноо авах вэ.
     *
     * Томъёо: eyesh_score = (correct / total) * blueprint_weight
     * Дэлгэрэнгүй:
     *   - Бүх хичээлийн blueprint_weight нийлбэр нь 800-тай тэнцүү тохиолдолд
     *     шууд утгыг ашиглана.
     *   - Нэг хичээлийн хувьд: max оноо = blueprint_weight.
     */
    public function calcEyeshScore(int $correct, int $total): float
    {
        if ($total === 0) return 0;
        $weight = $this->blueprint_weight ?? 100;
        return round(($correct / $total) * $weight, 2);
    }

    /**
     * Статик: 800 оноогийн системийн нийт хуваарилалт
     * (бүх идэвхтэй хичээлийн blueprint_weight нийлбэр)
     */
    public static function totalBlueprintWeight(): float
    {
        return (float) static::where('is_active', true)->sum('blueprint_weight') ?: 800;
    }
}
