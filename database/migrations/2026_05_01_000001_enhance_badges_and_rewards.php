<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. badges хүснэгт өргөжүүлэх ───────────────────────────────
        Schema::table('badges', function (Blueprint $table) {
            // condition_type, condition_value — шалгуур
            // (migration-д type/requirement_value байгааг нийцүүлнэ)
            if (!Schema::hasColumn('badges', 'condition_type')) {
                $table->string('condition_type')->default('xp')->after('description');
            }
            if (!Schema::hasColumn('badges', 'condition_value')) {
                $table->integer('condition_value')->default(100)->after('condition_type');
            }
            if (!Schema::hasColumn('badges', 'condition_meta')) {
                // JSON: нэмэлт шалгуур (score_threshold, min_exams гэх мэт)
                $table->json('condition_meta')->nullable()->after('condition_value');
            }
            if (!Schema::hasColumn('badges', 'xp_reward')) {
                $table->integer('xp_reward')->default(0)->after('condition_meta');
            }
            if (!Schema::hasColumn('badges', 'reward_type')) {
                // none | coupon | free_trial | xp_multiplier | premium_unlock | free_exam | cosmetic
                $table->string('reward_type')->default('none')->after('xp_reward');
            }
            if (!Schema::hasColumn('badges', 'reward_meta')) {
                // JSON: reward-ийн тохиргоо
                $table->json('reward_meta')->nullable()->after('reward_type');
            }
            if (!Schema::hasColumn('badges', 'is_hidden')) {
                // Surprise/hidden achievement
                $table->boolean('is_hidden')->default(false)->after('reward_meta');
            }
            if (!Schema::hasColumn('badges', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_hidden');
            }
            if (!Schema::hasColumn('badges', 'color')) {
                $table->string('color', 7)->default('#f59e0b')->after('icon');
            }
        });

        // ─── 2. user_badges — reward мэдээлэл нэмэх ─────────────────────
        Schema::table('user_badges', function (Blueprint $table) {
            if (!Schema::hasColumn('user_badges', 'reward_claimed')) {
                $table->boolean('reward_claimed')->default(false)->after('earned_at');
            }
            if (!Schema::hasColumn('user_badges', 'reward_claimed_at')) {
                $table->timestamp('reward_claimed_at')->nullable()->after('reward_claimed');
            }
        });

        // ─── 3. badge_rewards — reward-ийн дэлгэрэнгүй бүртгэл ──────────
        if (!Schema::hasTable('badge_rewards')) {
            Schema::create('badge_rewards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
                $table->string('reward_type');    // coupon | free_trial | xp_multiplier | ...
                $table->json('reward_data');       // { code, expires_at, multiplier, ... }
                $table->boolean('is_active')->default(true);
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'reward_type', 'is_active']);
            });
        }

        // ─── 4. Default badge seed ────────────────────────────────────────
        $this->seedDefaultBadges();
    }

    private function seedDefaultBadges(): void
    {
        $badges = [
            // ── XP milestone ──
            [
                'name' => 'First Steps', 'name_mn' => 'Эхний алхам',
                'icon' => '🌱', 'color' => '#22c55e',
                'description' => '100 XP цуглуул',
                'condition_type' => 'xp', 'condition_value' => 100,
                'xp_reward' => 50,
                'reward_type' => 'none', 'reward_meta' => null,
                'is_hidden' => false, 'sort_order' => 10,
            ],
            [
                'name' => 'Beginner', 'name_mn' => 'Шинэхэн',
                'icon' => '📘', 'color' => '#3b82f6',
                'description' => '500 XP цуглуул',
                'condition_type' => 'xp', 'condition_value' => 500,
                'xp_reward' => 100,
                'reward_type' => 'coupon',
                'reward_meta' => json_encode(['discount' => 20, 'plan' => 'monthly', 'days' => 30]),
                'is_hidden' => false, 'sort_order' => 20,
            ],
            [
                'name' => 'Intermediate', 'name_mn' => 'Дунд түвшин',
                'icon' => '⚡', 'color' => '#f59e0b',
                'description' => '1000 XP цуглуул',
                'condition_type' => 'xp', 'condition_value' => 1000,
                'xp_reward' => 200,
                'reward_type' => 'free_trial',
                'reward_meta' => json_encode(['days' => 7, 'plan' => 'premium']),
                'is_hidden' => false, 'sort_order' => 30,
            ],
            [
                'name' => 'Advanced', 'name_mn' => 'Ахисан түвшин',
                'icon' => '🔥', 'color' => '#ef4444',
                'description' => '2500 XP цуглуул',
                'condition_type' => 'xp', 'condition_value' => 2500,
                'xp_reward' => 300,
                'reward_type' => 'xp_multiplier',
                'reward_meta' => json_encode(['multiplier' => 1.5, 'duration_days' => 7]),
                'is_hidden' => false, 'sort_order' => 40,
            ],
            [
                'name' => 'Pro', 'name_mn' => 'Мэргэжилтэн',
                'icon' => '🏆', 'color' => '#a855f7',
                'description' => '5000 XP цуглуул',
                'condition_type' => 'xp', 'condition_value' => 5000,
                'xp_reward' => 500,
                'reward_type' => 'premium_unlock',
                'reward_meta' => json_encode(['days' => 30]),
                'is_hidden' => false, 'sort_order' => 50,
            ],

            // ── Streak-based ──
            [
                'name' => 'On Fire', 'name_mn' => '3 хоногийн дараалал',
                'icon' => '🔥', 'color' => '#f97316',
                'description' => '3 өдөр дараалж идэвхтэй байх',
                'condition_type' => 'streak', 'condition_value' => 3,
                'xp_reward' => 75,
                'reward_type' => 'none', 'reward_meta' => null,
                'is_hidden' => false, 'sort_order' => 60,
            ],
            [
                'name' => 'Week Warrior', 'name_mn' => '7 хоногийн баатар',
                'icon' => '⚔️', 'color' => '#8b5cf6',
                'description' => '7 өдөр дараалж идэвхтэй байх',
                'condition_type' => 'streak', 'condition_value' => 7,
                'xp_reward' => 150,
                'reward_type' => 'free_exam',
                'reward_meta' => json_encode(['attempts' => 5]),
                'is_hidden' => false, 'sort_order' => 70,
            ],
            [
                'name' => 'Unstoppable', 'name_mn' => 'Зогшоошгүй',
                'icon' => '💎', 'color' => '#06b6d4',
                'description' => '30 өдөр дараалж идэвхтэй байх',
                'condition_type' => 'streak', 'condition_value' => 30,
                'xp_reward' => 1000,
                'reward_type' => 'premium_unlock',
                'reward_meta' => json_encode(['days' => 30]),
                'is_hidden' => false, 'sort_order' => 80,
            ],

            // ── Performance-based ──
            [
                'name' => 'Sharp Mind', 'name_mn' => 'Хурц оюун',
                'icon' => '🧠', 'color' => '#10b981',
                'description' => '80%+ оноотой 3 шалгалт өгөх',
                'condition_type' => 'high_score', 'condition_value' => 3,
                'condition_meta' => json_encode(['score_threshold' => 80]),
                'xp_reward' => 200,
                'reward_type' => 'none', 'reward_meta' => null,
                'is_hidden' => false, 'sort_order' => 90,
            ],
            [
                'name' => 'Perfectionist', 'name_mn' => 'Нямбай',
                'icon' => '💯', 'color' => '#f59e0b',
                'description' => '100% оноотой шалгалт өгөх',
                'condition_type' => 'perfect_score', 'condition_value' => 1,
                'xp_reward' => 500,
                'reward_type' => 'free_exam',
                'reward_meta' => json_encode(['attempts' => 3]),
                'is_hidden' => false, 'sort_order' => 100,
            ],

            // ── Action-based ──
            [
                'name' => 'First Exam', 'name_mn' => 'Анхны шалгалт',
                'icon' => '📝', 'color' => '#6366f1',
                'description' => 'Анхны шалгалтаа өгөх',
                'condition_type' => 'exam_count', 'condition_value' => 1,
                'xp_reward' => 50,
                'reward_type' => 'none', 'reward_meta' => null,
                'is_hidden' => false, 'sort_order' => 110,
            ],
            [
                'name' => 'Exam Taker', 'name_mn' => 'Шалгалт өгөгч',
                'icon' => '📚', 'color' => '#84cc16',
                'description' => '10 шалгалт өгөх',
                'condition_type' => 'exam_count', 'condition_value' => 10,
                'xp_reward' => 100,
                'reward_type' => 'coupon',
                'reward_meta' => json_encode(['discount' => 15, 'plan' => 'monthly', 'days' => 14]),
                'is_hidden' => false, 'sort_order' => 120,
            ],
            [
                'name' => 'Exam Master', 'name_mn' => 'Шалгалтын мастер',
                'icon' => '🎓', 'color' => '#f59e0b',
                'description' => '50 шалгалт өгөх',
                'condition_type' => 'exam_count', 'condition_value' => 50,
                'xp_reward' => 300,
                'reward_type' => 'premium_unlock',
                'reward_meta' => json_encode(['days' => 14]),
                'is_hidden' => false, 'sort_order' => 130,
            ],

            // ── Hidden/Surprise ──
            [
                'name' => 'Night Owl', 'name_mn' => 'Шөнийн шувуу',
                'icon' => '🦉', 'color' => '#1e1b4b',
                'description' => '???',
                'condition_type' => 'night_study', 'condition_value' => 5,
                'xp_reward' => 150,
                'reward_type' => 'cosmetic',
                'reward_meta' => json_encode(['frame' => 'night_owl_frame']),
                'is_hidden' => true, 'sort_order' => 200,
            ],
            [
                'name' => 'Speed Runner', 'name_mn' => 'Хурдан шуурхай',
                'icon' => '⚡', 'color' => '#eab308',
                'description' => '???',
                'condition_type' => 'fast_exam', 'condition_value' => 3,
                'condition_meta' => json_encode(['minutes' => 10, 'min_score' => 70]),
                'xp_reward' => 200,
                'reward_type' => 'cosmetic',
                'reward_meta' => json_encode(['frame' => 'lightning_frame']),
                'is_hidden' => true, 'sort_order' => 210,
            ],
        ];

        foreach ($badges as $badge) {
            DB::table('badges')->updateOrInsert(
                ['name' => $badge['name']],
                array_merge($badge, [
                    'condition_meta' => $badge['condition_meta'] ?? null,
                    'reward_meta'    => $badge['reward_meta'],
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ])
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_rewards');
        Schema::table('user_badges', function (Blueprint $table) {
            $table->dropColumn(['reward_claimed', 'reward_claimed_at']);
        });
        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn(['condition_type', 'condition_value', 'condition_meta',
                'xp_reward', 'reward_type', 'reward_meta', 'is_hidden', 'sort_order']);
        });
    }
};
