<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $cols = DB::select("SHOW COLUMNS FROM exam_sessions");
        $existing = array_column($cols, 'Field');

        Schema::table('exam_sessions', function (Blueprint $table) use ($existing) {
            if (!in_array('expires_at', $existing)) {
                $table->timestamp('expires_at')->nullable()->after('started_at');
            }
            if (!in_array('completed_at', $existing)) {
                $table->timestamp('completed_at')->nullable();
            }
            if (!in_array('time_taken', $existing)) {
                $table->integer('time_taken')->nullable();
            }
            if (!in_array('total_questions', $existing)) {
                $table->integer('total_questions')->default(0);
            }
        });
    }
    public function down(): void {}
};
