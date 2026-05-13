<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Багшид зориулсан шинэ хүснэгтүүд:
 *
 *   classroom_attendance     — ирц бүртгэл (өдөр, сурагч тус бүрээр)
 *   exam_overrides           — багш гар үнэлгээ, comment, оноог өөрчлөх
 *   teacher_announcements    — багш ангид зориулсан мэдэгдэл/зарлал
 *   teacher_announcement_reads — уншсан эсэх (read receipt)
 */
return new class extends Migration {
    public function up(): void
    {
        // ─── 1. Ангийн ирц ────────────────────────────────────
        Schema::create('classroom_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->enum('status', ['present', 'absent', 'late', 'excused'])->default('present');
            $table->string('note', 255)->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'user_id', 'date'], 'attendance_unique');
            $table->index(['classroom_id', 'date']);
            $table->index(['user_id', 'date']);
        });

        // ─── 2. Багшийн гар үнэлгээ ────────────────────────────
        Schema::create('exam_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();

            $table->integer('original_score')->nullable();
            $table->integer('adjusted_score')->nullable();
            $table->integer('original_percentage')->nullable();
            $table->integer('adjusted_percentage')->nullable();

            $table->text('teacher_comment')->nullable();
            $table->string('reason', 255)->nullable();

            $table->timestamps();
            $table->index('exam_session_id');
            $table->index('teacher_id');
        });

        // ─── 3. Ангид зориулсан зарлал ─────────────────────────
        Schema::create('teacher_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->timestamp('expires_at')->nullable();
            $table->boolean('email_sent')->default(false);
            $table->timestamps();

            $table->index(['classroom_id', 'created_at']);
            $table->index('teacher_id');
        });

        // ─── 4. Зарлалын read receipt ─────────────────────────
        Schema::create('teacher_announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('teacher_announcements')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->useCurrent();

            $table->unique(['announcement_id', 'user_id'], 'announcement_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_announcement_reads');
        Schema::dropIfExists('teacher_announcements');
        Schema::dropIfExists('exam_overrides');
        Schema::dropIfExists('classroom_attendance');
    }
};
