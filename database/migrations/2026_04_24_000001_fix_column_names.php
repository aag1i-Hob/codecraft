<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. exam_responses — time_spent баган нэмэх (time_spent_seconds нэр нь кодод байгаа)
        if (!Schema::hasColumn('exam_responses', 'time_spent_seconds')) {
            Schema::table('exam_responses', function (Blueprint $table) {
                $table->integer('time_spent_seconds')->nullable()->after('is_correct');
            });
        }
        // Хэрэв time_spent баган байвал устгах
        if (Schema::hasColumn('exam_responses', 'time_spent')) {
            Schema::table('exam_responses', function (Blueprint $table) {
                $table->dropColumn('time_spent');
            });
        }

        // 2. forum_replies — forum_post_id байвал post_id болгон өөрчлөх
        if (Schema::hasColumn('forum_replies', 'forum_post_id') && !Schema::hasColumn('forum_replies', 'post_id')) {
            Schema::table('forum_replies', function (Blueprint $table) {
                $table->renameColumn('forum_post_id', 'post_id');
            });
        }

        // 3. forum_posts — views баган нэмэх
        if (!Schema::hasColumn('forum_posts', 'views')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->unsignedInteger('views')->default(0)->after('body');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exam_responses', 'time_spent_seconds')) {
            Schema::table('exam_responses', function (Blueprint $table) {
                $table->dropColumn('time_spent_seconds');
            });
        }
        if (Schema::hasColumn('forum_posts', 'views')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->dropColumn('views');
            });
        }
    }
};
