<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (!Schema::hasColumn('questions', 'review_status')) {
                $table->enum('review_status', ['pending', 'approved', 'rejected'])
                      ->default('approved')
                      ->after('is_active');
            }
            if (!Schema::hasColumn('questions', 'review_notes')) {
                $table->text('review_notes')->nullable()->after('review_status');
            }
            if (!Schema::hasColumn('questions', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()
                      ->constrained('users')->nullOnDelete()
                      ->after('review_notes');
            }
            if (!Schema::hasColumn('questions', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
        });

        // Teacher-created болон AI-generated асуултуудыг pending болгох
        \DB::table('questions')
            ->whereNotNull('created_by')
            ->where('is_ai_generated', false)
            ->whereExists(function ($q) {
                $q->select(\DB::raw(1))
                  ->from('users')
                  ->whereColumn('users.id', 'questions.created_by')
                  ->where('users.role', 'teacher');
            })
            ->update(['review_status' => 'pending']);

        \DB::table('questions')
            ->where('is_ai_generated', true)
            ->update(['review_status' => 'pending']);
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['review_status', 'review_notes', 'reviewed_by', 'reviewed_at']);
        });
    }
};
