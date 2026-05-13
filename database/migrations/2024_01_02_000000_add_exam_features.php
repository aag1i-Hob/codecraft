<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            // Cover image for exam card
            $table->string('cover_image')->nullable()->after('description');
            // Free tier access control
            $table->boolean('is_free')->default(true)->after('is_active');
            // Max attempts for free users (null = unlimited)
            $table->integer('free_attempts')->nullable()->after('is_free');
            // Difficulty label
            $table->enum('difficulty', ['easy','medium','hard','mixed'])->default('mixed')->after('type');
            // Tags for filtering
            $table->string('tags')->nullable()->after('difficulty');
        });
    }
    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['cover_image','is_free','free_attempts','difficulty','tags']);
        });
    }
};
