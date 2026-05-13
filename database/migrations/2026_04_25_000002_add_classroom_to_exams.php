<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('exams', function (Blueprint $table) {
            if (!Schema::hasColumn('exams', 'classroom_id')) {
                $table->unsignedBigInteger('classroom_id')->nullable()->after('subject_id');
            }
            if (!Schema::hasColumn('exams', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('classroom_id');
            }
        });
    }
    public function down(): void {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['classroom_id','created_by']);
        });
    }
};
