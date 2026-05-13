<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Handle renames FIRST, before adding new columns
        if (Schema::hasColumn('exam_sessions', 'finished_at') && !Schema::hasColumn('exam_sessions', 'completed_at')) {
            Schema::table('exam_sessions', function (Blueprint $table) {
                $table->renameColumn('finished_at', 'completed_at');
            });
        }

        if (Schema::hasColumn('exam_sessions', 'time_taken_seconds') && !Schema::hasColumn('exam_sessions', 'time_taken')) {
            Schema::table('exam_sessions', function (Blueprint $table) {
                $table->renameColumn('time_taken_seconds', 'time_taken');
            });
        }

        // Then add any missing columns
        Schema::table('exam_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_sessions', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('started_at');
            }
            if (!Schema::hasColumn('exam_sessions', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('expires_at');
            }
            if (!Schema::hasColumn('exam_sessions', 'time_taken')) {
                $table->integer('time_taken')->nullable()->after('completed_at');
            }
            if (!Schema::hasColumn('exam_sessions', 'total_questions')) {
                $table->integer('total_questions')->default(0)->after('time_taken');
            }
        });
    }

    public function down(): void {}
};