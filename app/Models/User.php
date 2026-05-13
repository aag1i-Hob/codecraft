<?php

namespace App\Models;

use App\Mail\MilestoneCouponMail;
use App\Services\AchievementService;
use App\Traits\HasAdminPermissions;
use App\Traits\HasNotificationPreferences;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Mail;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    use HasAdminPermissions, HasNotificationPreferences;

    protected $fillable = [
        'name', 'email', 'password', 'avatar', 'google_id', 'role',
        'school', 'grade', 'exam_date', 'xp_points', 'level',
        'city', 'is_active',
        // Teacher profile fields (migration: add_teacher_profile_and_drafts)
        'bio', 'phone', 'subject_expertise', 'years_experience',
        'linkedin_url', 'website_url',
        // Preferences
        'notification_preferences', 'theme_preference', 'locale',
        'two_factor_enabled',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'exam_date'         => 'date',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'last_login_at'     => 'datetime',
            // NOTE: notification_preferences, subject_expertise, two_factor_enabled
            // нь HasNotificationPreferences trait-аас initializeHasNotificationPreferences()
            // дамжин автоматаар cast хийгдэнэ.
        ];
    }

    // ─── Relations ────────────────────────────────────────────
    public function examSessions(): HasMany   { return $this->hasMany(ExamSession::class); }
    public function weakTopics(): HasMany     { return $this->hasMany(UserWeakTopic::class); }
    public function studyPlans(): HasMany     { return $this->hasMany(StudyPlan::class); }
    public function xpTransactions(): HasMany { return $this->hasMany(XpTransaction::class); }
    public function forumPosts(): HasMany     { return $this->hasMany(ForumPost::class); }
    public function forumReplies(): HasMany   { return $this->hasMany(ForumReply::class); }
    public function subscriptions(): HasMany  { return $this->hasMany(Subscription::class); }
    public function lessonProgress(): HasMany { return $this->hasMany(LessonProgress::class); }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
            ->withPivot('earned_at', 'reward_claimed', 'reward_claimed_at');
    }

    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Classroom::class, 'classroom_students')
            ->withPivot('invited_email', 'joined_at')
            ->withTimestamps();
    }

    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->latest();
    }

    // ─── Helpers ──────────────────────────────────────────────
    public function isAdmin(): bool   { return $this->role === 'admin'; }
    public function isTeacher(): bool { return $this->role === 'teacher'; }

    public function isPremium(): bool
    {
        return $this->isAdmin() || $this->activeSubscription()->exists();
    }

    public function premiumExpiresAt(): ?\Carbon\Carbon
    {
        return $this->activeSubscription()->first()?->expires_at;
    }

    public function canTakeExam(): bool
    {
        if ($this->isPremium()) return true;

        // Free exam attempts from badge rewards
        $freeAttempts = cache()->get("free_exam_attempts_{$this->id}", 0);
        if ($freeAttempts > 0) return true;

        $todayCount = $this->examSessions()
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->count();
        return $todayCount < 3;
    }

    public function todayExamCount(): int
    {
        return $this->examSessions()
            ->whereDate('created_at', today())
            ->count();
    }

    /**
     * Free exam attempt ашигласан үед дуудна
     */
    public function consumeFreeExamAttempt(): void
    {
        $key     = "free_exam_attempts_{$this->id}";
        $current = cache()->get($key, 0);
        if ($current > 0) {
            cache()->forever($key, max(0, $current - 1));
        }
    }

    // ─── XP & Leveling ───────────────────────────────────────
    private static array $couponMilestones = [10, 30, 50, 75, 100];

    /**
     * XP нэмэх — multiplier дэмжиж, badge шалгаж, level check хийнэ.
     * $skipBadgeCheck = true үед recursive loop үүсэхгүй (badge XP reward нэмэхэд)
     */
    public function addXp(int $amount, string $reason, $source = null, bool $skipBadgeCheck = false): void
    {
        // XP multiplier (badge reward-оос)
        if (!$skipBadgeCheck) {
            $multiplier = app(AchievementService::class)->getXpMultiplier($this->id);
            if ($multiplier > 1.0) {
                $amount = (int) round($amount * $multiplier);
            }
        }

        $oldLevel = $this->level;
        $this->increment('xp_points', $amount);

        XpTransaction::create([
            'user_id'     => $this->id,
            'amount'      => $amount,
            'reason'      => $reason,
            'source_type' => $source ? get_class($source) : null,
            'source_id'   => $source?->id,
        ]);

        $newLevel = (int) floor($this->fresh()->xp_points / 500) + 1;
        if ($newLevel > $oldLevel) {
            $this->update(['level' => $newLevel]);
            foreach (self::$couponMilestones as $milestone) {
                if ($oldLevel < $milestone && $newLevel >= $milestone) {
                    $this->generateMilestoneCoupon($milestone);
                }
            }
        }

        // ── Achievement шалгах ──────────────────────────────
        if (!$skipBadgeCheck) {
            $this->checkAchievements();
        }
    }

    /**
     * Badge шалгаж олгоод, шинэ badge cache-д хийнэ (dashboard popup-д ашиглана)
     */
    public function checkAchievements(?ExamSession $session = null): void
    {
        try {
            $newBadges = app(AchievementService::class)->checkAndAwardBadges($this, $session);

            if ($newBadges->isNotEmpty()) {
                // Dashboard modal popup-д харуулах cache
                $existing = cache()->get("new_badges_{$this->id}", []);
                foreach ($newBadges as $badge) {
                    $existing[] = [
                        'id'          => $badge->id,
                        'name_mn'     => $badge->name_mn,
                        'icon'        => $badge->icon,
                        'color'       => $badge->color,
                        'xp_reward'   => $badge->xp_reward,
                        'reward_type' => $badge->reward_type,
                        'reward_meta' => $badge->reward_meta,
                    ];
                }
                cache()->put("new_badges_{$this->id}", $existing, now()->addHours(24));
            }
        } catch (\Exception $e) {
            \Log::warning("Achievement check failed for user {$this->id}: " . $e->getMessage());
        }
    }

    private function generateMilestoneCoupon(int $level): void
    {
        $plan = match (true) {
            $level >= 100 => 'yearly',
            $level >= 75  => 'biannual',
            $level >= 50  => 'quarterly',
            default       => 'monthly',
        };

        $code = 'LEVEL' . $level . '-' . strtoupper(substr(md5($this->id . $level . now()), 0, 6));

        CouponCode::create([
            'code'             => $code,
            'plan'             => $plan,
            'discount_percent' => 100,
            'max_uses'         => 1,
            'expires_at'       => now()->addDays(30),
            'is_active'        => true,
        ]);

        cache()->put('milestone_coupon_' . $this->id, [
            'code'  => $code,
            'plan'  => $plan,
            'level' => $level,
        ], now()->addHours(24));

        try {
            Mail::to($this->email)->send(new MilestoneCouponMail($this, $code, $plan, $level));
        } catch (\Exception $e) {
            \Log::warning("Milestone email failed for user {$this->id}: " . $e->getMessage());
        }
    }

    // ─── Accessors ────────────────────────────────────────────
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) return asset('storage/' . $this->avatar);
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=6366f1&color=fff';
    }

    public function getDaysUntilExamAttribute(): ?int
    {
        if (!$this->exam_date) return null;
        return now()->diffInDays($this->exam_date, false);
    }

    public function getCompletedExamsCountAttribute(): int
    {
        return $this->examSessions()->where('status', 'completed')->count();
    }

    public function getAverageScoreAttribute(): float
    {
        return round($this->examSessions()->where('status', 'completed')->avg('percentage') ?? 0, 1);
    }
}