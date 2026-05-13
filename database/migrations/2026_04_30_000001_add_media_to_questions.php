<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // Аудио файл (сонсголын дасгал зэрэгт)
            if (!Schema::hasColumn('questions', 'audio_path')) {
                $table->string('audio_path')->nullable()->after('image_path')
                      ->comment('MP3/WAV аудио файлын зам');
            }
            // Видео файл эсвэл YouTube/Vimeo URL
            if (!Schema::hasColumn('questions', 'video_path')) {
                $table->string('video_path')->nullable()->after('audio_path')
                      ->comment('MP4 файл эсвэл YouTube URL');
            }
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['audio_path', 'video_path']);
        });
    }
};
