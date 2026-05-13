<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // classroom_students-д status, token нэмэх
        Schema::table('classroom_students', function (Blueprint $table) {
            if (!Schema::hasColumn('classroom_students', 'status')) {
                $table->enum('status', ['pending','accepted','declined'])
                      ->default('accepted')->after('invited_email');
            }
            if (!Schema::hasColumn('classroom_students', 'token')) {
                $table->string('token', 64)->nullable()->after('status');
            }
        });

        // notifications table
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        // exams-д classroom_id, created_by нэмэх
        Schema::table('exams', function (Blueprint $table) {
            if (!Schema::hasColumn('exams', 'classroom_id')) {
                $table->unsignedBigInteger('classroom_id')->nullable()->after('subject_id');
            }
            if (!Schema::hasColumn('exams', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('classroom_id');
            }
        });

        // exam_responses-д time_spent_seconds нэмэх
        Schema::table('exam_responses', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_responses', 'time_spent_seconds')) {
                $table->integer('time_spent_seconds')->nullable()->after('is_correct');
            }
            if (Schema::hasColumn('exam_responses', 'time_spent')) {
                $table->dropColumn('time_spent');
            }
        });
    }

    public function down(): void {}
};
