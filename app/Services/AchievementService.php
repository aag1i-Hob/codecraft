<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\CouponCode;
use App\Models\ExamSession;
use App\Models\User;
use App\Notifications\BadgeEarnedNotification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AchievementService
{
    /**
     * Шалгалт дуусах үед буюу XP нэмэгдэх үед дуудагдана.
     * Шинэ badge олгогдсон бол Collection буцаана.
     */
    public function checkAndAwardBadges(User $user, ?ExamSession $session = null): Collection
    {
        $user->refresh();
        $earned = collect();

        // Хэрэглэгчийн аль хэдийн авсан badge ID-уудыг нэг удаа авна
        $alreadyEarned = $user->badges()->pluck('badge_id')->flip();

        // Шалгах боломжтой бүх badge-ийг дуусган авна
        $candidates = Badge::whereNotIn('id', $alreadyEarned->keys())->get();

        foreach ($candidates as $badge) {
            if ($this->meetsCondition($user, $badge, $session)) {
                $awarded = $this->awardBadge($user, $badge);
                if ($awarded) {
                    $earned->push($badge);
                }
            }
        }

        return $earned;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Шалгуур шалгах
    // ─────────────────────────────────────────────────────────────────────────

    private function meetsCondition(User $user, Badge $badge, ?ExamSession $session): bool
    {
        $meta = is_string($badge->condition_meta)
            ? json_decode($badge->condition_meta, true)
            : ($badge->condition_meta ?? []);

        return match ($badge->condition_type) {
            'xp'           => $this->checkXp($user, $badge->condition_value),
            'streak'       => $this->checkStreak($user, $badge->condition_value),
            'exam_count'   => $this->checkExamCount($user, $badge->condition_value),
            'high_score'   => $this->checkHighScore($user, $badge->condition_value, $meta),
            'perfect_score'=> $this->checkPerfectScore($user, $badge->condition_value),
            'night_study'  => $this->checkNightStudy($user, $badge->condition_value),
            'fast_exam'    => $this->checkFastExam($user, $badge->condition_value, $meta),
            default        => false,
        };
    }

    private function checkXp(User $user, int $threshold): bool
    {
        return $user->xp_points >= $threshold;
    }

    private function checkStreak(User $user, int $days): int|bool
    {
        $streak = $this->calculateStreak($user->id);
        return $streak >= $days;
    }

    private function checkExamCount(User $user, int $count): bool
    {
        return $user->examSessions()->where('status', 'completed')->count() >= $count;
    }

    private function checkHighScore(User $user, int $minCount, array $meta): bool
    {
        $threshold = $meta['score_threshold'] ?? 80;
        $count = $user->examSessions()
            ->where('status', 'completed')
            ->where('percentage', '>=', $threshold)
            ->count();
        return $count >= $minCount;
    }

    private function checkPerfectScore(User $user, int $minCount): bool
    {
        $count = $user->examSessions()
            ->where('status', 'completed')
            ->where('percentage', 100)
            ->count();
        return $count >= $minCount;
    }

    private function checkNightStudy(User $user, int $minCount): bool
    {
        // 23:00–03:00 цагийн хооронд дуусгасан шалгалт
        $count = $user->examSessions()
            ->where('status', 'completed')
            ->whereRaw("HOUR(completed_at) >= 23 OR HOUR(completed_at) <= 3")
            ->count();
        return $count >= $minCount;
    }

    private function checkFastExam(User $user, int $minCount, array $meta): bool
    {
        $maxMinutes = $meta['minutes'] ?? 10;
        $minScore   = $meta['min_score'] ?? 70;

        $count = $user->examSessions()
            ->where('status', 'completed')
            ->where('percentage', '>=', $minScore)
            ->where('time_taken', '<=', $maxMinutes * 60)
            ->count();
        return $count >= $minCount;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Badge олгох + reward үүсгэх
    // ─────────────────────────────────────────────────────────────────────────

    private function awardBadge(User $user, Badge $badge): bool
    {
        // Давхардалгүйгээр олгоно (unique constraint байна, гэхдээ нэмэлт шалгалт)
        $alreadyHas = DB::table('user_badges')
            ->where('user_id', $user->id)
            ->where('badge_id', $badge->id)
            ->exists();

        if ($alreadyHas) return false;

        DB::transaction(function () use ($user, $badge) {
            // 1. user_badges-д бичнэ
            DB::table('user_badges')->insert([
                'user_id'        => $user->id,
                'badge_id'       => $badge->id,
                'earned_at'      => now(),
                'reward_claimed' => false,
            ]);

            // 2. XP reward нэмэх (шинэ badge check trigger хийхгүйн тулд шууд increment)
            if ($badge->xp_reward > 0) {
                \App\Models\XpTransaction::create([
                    'user_id'     => $user->id,
                    'amount'      => $badge->xp_reward,
                    'reason'      => 'badge_reward',
                    'source_type' => Badge::class,
                    'source_id'   => $badge->id,
                ]);
                $user->increment('xp_points', $badge->xp_reward);
            }

            // 3. Reward үүсгэх
            $this->createReward($user, $badge);

            // 4. Notification явуулах
            try {
                $user->notify(new BadgeEarnedNotification($badge));
            } catch (\Exception $e) {
                Log::warning("Badge notification failed: {$e->getMessage()}");
            }
        });

        return true;
    }

    private function createReward(User $user, Badge $badge): void
    {
        if ($badge->reward_type === 'none' || !$badge->reward_type) return;

        $meta = is_string($badge->reward_meta)
            ? json_decode($badge->reward_meta, true)
            : ($badge->reward_meta ?? []);

        $rewardData = match ($badge->reward_type) {
            'coupon'         => $this->createCouponReward($user, $badge, $meta),
            'free_trial'     => $this->createFreeTrialReward($user, $badge, $meta),
            'xp_multiplier'  => $this->createXpMultiplierReward($user, $badge, $meta),
            'premium_unlock' => $this->createPremiumUnlockReward($user, $badge, $meta),
            'free_exam'      => $this->createFreeExamReward($user, $badge, $meta),
            'cosmetic'       => $this->createCosmeticReward($user, $badge, $meta),
            default          => null,
        };

        if ($rewardData) {
            DB::table('badge_rewards')->insert([
                'user_id'      => $user->id,
                'badge_id'     => $badge->id,
                'reward_type'  => $badge->reward_type,
                'reward_data'  => json_encode($rewardData),
                'is_active'    => true,
                'expires_at'   => $rewardData['expires_at'] ?? null,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            // Dashboard-д харуулах cache
            cache()->put(
                "badge_reward_{$user->id}_{$badge->id}",
                ['badge' => $badge->toArray(), 'reward' => $rewardData],
                now()->addHours(48)
            );
        }
    }

    private function createCouponReward(User $user, Badge $badge, array $meta): array
    {
        $code = 'BADGE-' . strtoupper(substr($badge->name, 0, 4))
               . '-' . strtoupper(substr(md5($user->id . $badge->id . now()), 0, 6));

        CouponCode::create([
            'code'             => $code,
            'plan'             => $meta['plan'] ?? 'monthly',
            'discount_percent' => $meta['discount'] ?? 20,
            'max_uses'         => 1,
            'expires_at'       => now()->addDays($meta['days'] ?? 30),
            'is_active'        => true,
        ]);

        return [
            'code'       => $code,
            'discount'   => $meta['discount'] ?? 20,
            'plan'       => $meta['plan'] ?? 'monthly',
            'expires_at' => now()->addDays($meta['days'] ?? 30)->toDateTimeString(),
        ];
    }

    private function createFreeTrialReward(User $user, Badge $badge, array $meta): array
    {
        // Хэрэглэгч өөрөө идэвхжүүлдэг байхаар хийнэ (activate route дуудна)
        $token = \Illuminate\Support\Str::random(32);
        cache()->put(
            "free_trial_token_{$token}",
            ['user_id' => $user->id, 'days' => $meta['days'] ?? 7, 'badge_id' => $badge->id],
            now()->addDays(60)
        );

        return [
            'days'          => $meta['days'] ?? 7,
            'plan'          => $meta['plan'] ?? 'premium',
            'activate_token'=> $token,
            'expires_at'    => now()->addDays(60)->toDateTimeString(),
            'message'       => "{$meta['days']} өдрийн үнэгүй Premium. Та өөрөө идэвхжүүлнэ.",
        ];
    }

    private function createXpMultiplierReward(User $user, Badge $badge, array $meta): array
    {
        $expiresAt = now()->addDays($meta['duration_days'] ?? 7);
        cache()->put(
            "xp_multiplier_{$user->id}",
            ['multiplier' => $meta['multiplier'] ?? 1.5, 'badge_id' => $badge->id],
            $expiresAt
        );

        return [
            'multiplier'  => $meta['multiplier'] ?? 1.5,
            'duration'    => $meta['duration_days'] ?? 7,
            'expires_at'  => $expiresAt->toDateTimeString(),
            'message'     => "XP x{$meta['multiplier']} — {$meta['duration_days']} хоног",
        ];
    }

    private function createPremiumUnlockReward(User $user, Badge $badge, array $meta): array
    {
        $code = 'UNLOCK-' . strtoupper(substr(md5($user->id . $badge->id . now()), 0, 8));
        CouponCode::create([
            'code'             => $code,
            'plan'             => 'monthly',
            'discount_percent' => 100,
            'max_uses'         => 1,
            'expires_at'       => now()->addDays($meta['days'] ?? 30),
            'is_active'        => true,
        ]);

        return [
            'code'       => $code,
            'days'       => $meta['days'] ?? 30,
            'expires_at' => now()->addDays($meta['days'] ?? 30)->toDateTimeString(),
            'message'    => "{$meta['days']} хоногийн үнэгүй Premium!",
        ];
    }

    private function createFreeExamReward(User $user, Badge $badge, array $meta): array
    {
        $attempts = $meta['attempts'] ?? 3;
        $key      = "free_exam_attempts_{$user->id}";
        $current  = cache()->get($key, 0);
        cache()->forever($key, $current + $attempts);

        return [
            'attempts'   => $attempts,
            'total_now'  => $current + $attempts,
            'message'    => "{$attempts} үнэгүй шалгалт нэмэгдлээ!",
            'expires_at' => null,
        ];
    }

    private function createCosmeticReward(User $user, Badge $badge, array $meta): array
    {
        // Profile frame, avatar border гэх мэт visual reward
        $frame = $meta['frame'] ?? 'default_frame';
        cache()->put("cosmetic_frame_{$user->id}", $frame, now()->addYears(1));

        return [
            'frame'      => $frame,
            'message'    => "Profile frame нэмэгдлээ!",
            'expires_at' => null,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Free trial идэвхжүүлэх
    // ─────────────────────────────────────────────────────────────────────────

    public function activateFreeTrial(User $user, string $token): array
    {
        $data = cache()->get("free_trial_token_{$token}");

        if (!$data || $data['user_id'] !== $user->id) {
            return ['success' => false, 'message' => 'Token хүчингүй эсвэл дууссан байна.'];
        }

        // Аль хэдийн premium бол хугацааг сунгана
        \App\Models\Subscription::create([
            'user_id'    => $user->id,
            'plan'       => $data['plan'] ?? 'monthly',
            'status'     => 'active',
            'expires_at' => now()->addDays($data['days']),
        ]);

        // Badge reward-г claimed болгоно
        DB::table('user_badges')
            ->where('user_id', $user->id)
            ->where('badge_id', $data['badge_id'])
            ->update(['reward_claimed' => true, 'reward_claimed_at' => now()]);

        cache()->forget("free_trial_token_{$token}");

        return [
            'success' => true,
            'days'    => $data['days'],
            'message' => "{$data['days']} хоногийн Premium идэвхжлээ!",
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // XP multiplier авах (addXp дуудах үед ашиглана)
    // ─────────────────────────────────────────────────────────────────────────

    public function getXpMultiplier(int $userId): float
    {
        $data = cache()->get("xp_multiplier_{$userId}");
        return $data ? (float) ($data['multiplier'] ?? 1.0) : 1.0;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Streak тооцоолол (DashboardController-тай нийцэнэ)
    // ─────────────────────────────────────────────────────────────────────────

    public function calculateStreak(int $userId): int
    {
        $dates = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->selectRaw('DATE(created_at) as d')
            ->distinct()
            ->orderByDesc('d')
            ->pluck('d')
            ->map(fn($d) => Carbon::parse($d));

        $streak = 0;
        $check  = now()->startOfDay();

        foreach ($dates as $date) {
            if ($date->eq($check) || $date->eq($check->copy()->subDay())) {
                $streak++;
                $check = $date->copy()->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Achievement хуудсанд харуулах өгөгдөл
    // ─────────────────────────────────────────────────────────────────────────

    public function getAchievementPageData(User $user): array
    {
        $user->refresh();
        $earnedIds = $user->badges()->pluck('badge_id')->toArray();

        $allBadges = Badge::orderBy('sort_order')->get()->map(function ($badge) use ($earnedIds, $user) {
            $isEarned   = in_array($badge->id, $earnedIds);
            $progress   = $isEarned ? 100 : $this->getProgress($user, $badge);
            $isHidden   = $badge->is_hidden && !$isEarned;

            return [
                'id'             => $badge->id,
                'name'           => $isHidden ? '???' : $badge->name,
                'name_mn'        => $isHidden ? 'Нууц achievement' : $badge->name_mn,
                'icon'           => $isHidden ? '🔒' : $badge->icon,
                'color'          => $badge->color,
                'description'    => $isHidden ? '???' : $badge->description,
                'condition_type' => $badge->condition_type,
                'reward_type'    => $badge->reward_type,
                'xp_reward'      => $badge->xp_reward,
                'is_earned'      => $isEarned,
                'is_hidden'      => $isHidden,
                'progress'       => $progress,
                'earned_at'      => $isEarned ? $user->badges()->where('badge_id', $badge->id)->first()?->pivot->earned_at : null,
            ];
        });

        $stats = [
            'total'       => $allBadges->count(),
            'earned'      => $allBadges->where('is_earned', true)->count(),
            'xp_from_badges' => $user->xpTransactions()->where('reason', 'badge_reward')->sum('amount'),
            'streak'      => $this->calculateStreak($user->id),
        ];

        return compact('allBadges', 'stats');
    }

    private function getProgress(User $user, Badge $badge): int
    {
        $meta = is_string($badge->condition_meta)
            ? json_decode($badge->condition_meta, true)
            : ($badge->condition_meta ?? []);

        $current = match ($badge->condition_type) {
            'xp'           => min($user->xp_points, $badge->condition_value),
            'streak'       => min($this->calculateStreak($user->id), $badge->condition_value),
            'exam_count'   => min($user->examSessions()->where('status', 'completed')->count(), $badge->condition_value),
            'high_score'   => min(
                $user->examSessions()->where('status','completed')->where('percentage','>=',$meta['score_threshold'] ?? 80)->count(),
                $badge->condition_value
            ),
            'perfect_score'=> min(
                $user->examSessions()->where('status','completed')->where('percentage',100)->count(),
                $badge->condition_value
            ),
            default        => 0,
        };

        return $badge->condition_value > 0
            ? (int) round(($current / $badge->condition_value) * 100)
            : 0;
    }
}
