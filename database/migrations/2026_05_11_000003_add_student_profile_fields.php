<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Сурагчийн профайлын нэмэлт талбарууд.
 *
 * Note: teacher-refactor дотор `notification_preferences`, `theme_preference`,
 * `locale` гэх мэт талбарууд аль хэдийн нэмэгдсэн байж болзошгүй. Тиймээс
 * `hasColumn` шалгалттай — давхар үүсгэхгүй.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'notification_preferences')) {
                $table->json('notification_preferences')->nullable();
            }
            if (!Schema::hasColumn('users', 'theme_preference')) {
                $table->string('theme_preference', 10)->default('dark');
            }
            if (!Schema::hasColumn('users', 'locale')) {
                $table->string('locale', 5)->default('mn');
            }
            if (!Schema::hasColumn('users', 'sound_enabled')) {
                $table->boolean('sound_enabled')->default(true);
            }
            if (!Schema::hasColumn('users', 'bio')) {
                $table->text('bio')->nullable();
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable();
            }
        });

        // notifications хүснэгтэд index нэмэх (хурдан unread count-д)
        Schema::table('notifications', function (Blueprint $table) {
            try {
                $table->index(['notifiable_id', 'read_at'], 'notif_user_read_idx');
            } catch (\Throwable $e) {
                // Index аль хэдийн байгаа байж болно
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = ['notification_preferences', 'theme_preference', 'locale',
                     'sound_enabled', 'bio', 'phone'];
            foreach ($cols as $c) {
                if (Schema::hasColumn('users', $c)) $table->dropColumn($c);
            }
        });
    }
};
