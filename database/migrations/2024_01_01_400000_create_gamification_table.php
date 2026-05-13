<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // XP and badge system
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_mn');
            $table->string('icon');
            $table->string('color', 7)->default('#f59e0b');
            $table->text('description');
            $table->enum('type', ['exam', 'streak', 'score', 'subject', 'special'])->default('exam');
            $table->integer('requirement_value')->default(1); // e.g., complete 10 exams
            $table->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->timestamp('earned_at');
            $table->unique(['user_id', 'badge_id']);
        });

        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');
            $table->string('reason'); // e.g., 'correct_answer', 'exam_complete', 'daily_challenge'
            $table->morphs('source'); // polymorphic: exam_session, question, etc.
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        // AI Study Plans
        Schema::create('study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('ai_analysis')->nullable();
            $table->json('plan_data');      // array of daily tasks
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // AI Weak Topic Tracking
        Schema::create('user_weak_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->integer('total_attempts')->default(0);
            $table->integer('correct_attempts')->default(0);
            $table->decimal('accuracy_rate', 5, 2)->default(0);
            $table->timestamp('last_analyzed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'topic_id']);
            $table->index(['user_id', 'accuracy_rate']);
        });

        // Discussion Forum
        Schema::create('forum_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->integer('upvotes')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_solved')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('forum_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->integer('upvotes')->default(0);
            $table->boolean('is_accepted')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        // Daily Challenges
        Schema::create('daily_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->date('challenge_date')->unique();
            $table->timestamps();
        });

        Schema::create('daily_challenge_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_challenge_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->timestamp('completed_at');
            $table->unique(['user_id', 'daily_challenge_id']);
        });

        // Leaderboard cache
        Schema::create('leaderboard_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('period', ['weekly', 'monthly', 'alltime'])->default('weekly');
            $table->integer('rank');
            $table->integer('total_score');
            $table->integer('exams_completed');
            $table->integer('correct_answers');
            $table->string('period_key'); // e.g., "2024-W01" or "2024-01"
            $table->timestamp('snapshot_at');
            $table->timestamps();

            $table->index(['period', 'period_key', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_snapshots');
        Schema::dropIfExists('daily_challenge_completions');
        Schema::dropIfExists('daily_challenges');
        Schema::dropIfExists('forum_replies');
        Schema::dropIfExists('forum_posts');
        Schema::dropIfExists('user_weak_topics');
        Schema::dropIfExists('study_plans');
        Schema::dropIfExists('xp_transactions');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
    }
};
