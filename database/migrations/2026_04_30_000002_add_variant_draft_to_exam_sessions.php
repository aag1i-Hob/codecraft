<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            // ЭЕШ-ийн хувилбар: A, B, C, D
            if (!Schema::hasColumn('exam_sessions', 'variant')) {
                $table->string('variant', 1)->nullable()->after('total_questions')
                      ->comment('ЭЕШ хувилбар: A, B, C, D');
            }
            // Хэрэглэгч хариулт "түр хадгалах" — JSON: { question_id: answer_id, ... }
            if (!Schema::hasColumn('exam_sessions', 'draft_answers')) {
                $table->json('draft_answers')->nullable()->after('variant')
                      ->comment('Submitted болоогүй хариулт — алдагдахаас хамгаалах');
            }
        });
    }

    public function down(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn(['variant', 'draft_answers']);
        });
    }
};
