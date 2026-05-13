<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. questions хүснэгтэд source баган нэмэх
        //    'eyesh_archive' = өмнөх жилийн ЭЕШ-ийн бодлого
        //    'practice'      = энгийн дасгал асуулт
        Schema::table('questions', function (Blueprint $table) {
            if (!Schema::hasColumn('questions', 'source')) {
                $table->enum('source', ['eyesh_archive', 'practice'])
                      ->default('practice')
                      ->after('year')
                      ->comment('eyesh_archive=өмнөх ЭЕШ, practice=энгийн дасгал');
            }
        });

        // 2. exams хүснэгтэд mock-д зориулсан баганууд нэмэх
        Schema::table('exams', function (Blueprint $table) {
            // Mock шалгалтын жил (2018, 2019 ... 2024)
            if (!Schema::hasColumn('exams', 'eyesh_year')) {
                $table->smallInteger('eyesh_year')->nullable()->after('type')
                      ->comment('Mock шалгалтын ЭЕШ-ийн жил');
            }
            // Mock шалгалтыг тодорхой асуулт дээр байгуулах эсэх
            // true  = exam_questions хүснэгтийн тодорхой асуулт ашиглана
            // false = subject+year-ээр random
            if (!Schema::hasColumn('exams', 'use_fixed_questions')) {
                $table->boolean('use_fixed_questions')->default(false)->after('eyesh_year');
            }
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('source');
        });
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['eyesh_year', 'use_fixed_questions']);
        });
    }
};
