<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── subjects: blueprint_weight + answer_count ─────────────
        Schema::table('subjects', function (Blueprint $table) {
            if (!Schema::hasColumn('subjects', 'blueprint_weight')) {
                $table->decimal('blueprint_weight', 5, 2)->default(100.00)->after('sort_order')
                      ->comment('800 оноогийн хуваарилалт. Жнь: Монгол хэл=100, Математик=100');
            }
            if (!Schema::hasColumn('subjects', 'answer_count')) {
                $table->tinyInteger('answer_count')->default(5)->after('blueprint_weight')
                      ->comment('Хариултын тоо: ЭЕШ стандарт=5 (A-E), дасгал=4 (A-D)');
            }
        });

        // ── exam_sessions: 800 оноо хадгалах ──────────────────────
        Schema::table('exam_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_sessions', 'eyesh_score')) {
                $table->decimal('eyesh_score', 7, 2)->nullable()->after('percentage')
                      ->comment('800-аас хэдэн оноо авсан: (correct/total)*weight/800_total*800');
            }
        });

        // ── settings: ЭЕШ огноо хадгалах ──────────────────────────
        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        // Default ЭЕШ огноо (жил бүр 5-р сард болдог)
        $currentYear = date('Y');
        $eyeshDate   = $currentYear . '-05-15';
        if (now()->month >= 6) {
            $eyeshDate = ($currentYear + 1) . '-05-15';
        }

        DB::table('app_settings')->updateOrInsert(
            ['key' => 'eyesh_date'],
            ['value' => $eyeshDate, 'updated_at' => now(), 'created_at' => now()]
        );

        // ЭЕШ-ийн хичээлүүдийн blueprint_weight тохируулах
        // 800 оноог хуваарилах: нийт 800 оноо, хичээл тус бүр жигд хуваана
        $subjects = [
            'Монгол хэл'   => ['weight' => 100, 'answers' => 5],
            'Англи хэл'    => ['weight' => 100, 'answers' => 5],
            'Математик'    => ['weight' => 100, 'answers' => 5],
            'Физик'        => ['weight' => 100, 'answers' => 5],
            'Хими'         => ['weight' => 100, 'answers' => 5],
            'Биологи'      => ['weight' => 100, 'answers' => 5],
            'Нийгэм судлал'=> ['weight' => 100, 'answers' => 5],
            'Түүх'         => ['weight' => 100, 'answers' => 5],
            'Газар зүй'    => ['weight' => 100, 'answers' => 5],
            'Газарзүй'     => ['weight' => 100, 'answers' => 5],
            'Орос хэл'     => ['weight' => 100, 'answers' => 5],
        ];

        foreach ($subjects as $nameMn => $cfg) {
            DB::table('subjects')
                ->where('name_mn', $nameMn)
                ->update([
                    'blueprint_weight' => $cfg['weight'],
                    'answer_count'     => $cfg['answers'],
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn(['blueprint_weight', 'answer_count']);
        });
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn('eyesh_score');
        });
    }
};
