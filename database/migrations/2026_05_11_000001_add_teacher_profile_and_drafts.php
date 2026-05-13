<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Багшийн профайлд илүү дэлгэрэнгүй мэдээлэл хадгалах, мөн
 * асуултанд "draft" статус нэмэх.
 *
 * Нэмэгдэх багана:
 *   users.bio                — багшийн товч намтар
 *   users.phone              — холбоо барих утас
 *   users.subject_expertise  — JSON: ['Математик', 'Физик']
 *   users.years_experience   — багшилсан жил
 *   users.linkedin_url       — мэргэжлийн профайл
 *   users.website_url        — хувийн вэбсайт
 *   users.notification_preferences — JSON: {email: true, in_app: true}
 *   users.theme_preference   — light/dark
 *   users.locale             — mn/en (хэлний сонголт)
 *   questions.status         — draft/published/archived
 *   questions.published_at   — хэзээ нийтэлсэн
 *   exams.is_draft           — draft төлөв
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'bio'))                     $table->text('bio')->nullable();
            if (!Schema::hasColumn('users', 'phone'))                   $table->string('phone', 30)->nullable();
            if (!Schema::hasColumn('users', 'subject_expertise'))       $table->json('subject_expertise')->nullable();
            if (!Schema::hasColumn('users', 'years_experience'))        $table->unsignedTinyInteger('years_experience')->nullable();
            if (!Schema::hasColumn('users', 'linkedin_url'))            $table->string('linkedin_url')->nullable();
            if (!Schema::hasColumn('users', 'website_url'))             $table->string('website_url')->nullable();
            if (!Schema::hasColumn('users', 'notification_preferences')) $table->json('notification_preferences')->nullable();
            if (!Schema::hasColumn('users', 'theme_preference'))        $table->string('theme_preference', 10)->default('dark');
            if (!Schema::hasColumn('users', 'locale'))                  $table->string('locale', 5)->default('mn');
            if (!Schema::hasColumn('users', 'two_factor_enabled'))      $table->boolean('two_factor_enabled')->default(false);
        });

        Schema::table('questions', function (Blueprint $table) {
            if (!Schema::hasColumn('questions', 'status')) {
                $table->enum('status', ['draft', 'published', 'archived'])->default('published')->after('is_active');
                $table->index(['created_by', 'status']);
            }
            if (!Schema::hasColumn('questions', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('status');
            }
        });

        Schema::table('exams', function (Blueprint $table) {
            if (!Schema::hasColumn('exams', 'is_draft')) {
                $table->boolean('is_draft')->default(false)->after('is_active');
                $table->index(['created_by', 'is_draft']);
            }
            if (!Schema::hasColumn('exams', 'available_from')) {
                $table->timestamp('available_from')->nullable();
            }
            if (!Schema::hasColumn('exams', 'available_until')) {
                $table->timestamp('available_until')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = ['bio', 'phone', 'subject_expertise', 'years_experience',
                     'linkedin_url', 'website_url', 'notification_preferences',
                     'theme_preference', 'locale', 'two_factor_enabled'];
            foreach ($cols as $c) if (Schema::hasColumn('users', $c)) $table->dropColumn($c);
        });
        Schema::table('questions', function (Blueprint $table) {
            if (Schema::hasColumn('questions', 'status'))       $table->dropColumn('status');
            if (Schema::hasColumn('questions', 'published_at')) $table->dropColumn('published_at');
        });
        Schema::table('exams', function (Blueprint $table) {
            if (Schema::hasColumn('exams', 'is_draft'))         $table->dropColumn('is_draft');
            if (Schema::hasColumn('exams', 'available_from'))   $table->dropColumn('available_from');
            if (Schema::hasColumn('exams', 'available_until'))  $table->dropColumn('available_until');
        });
    }
};
