<?php

namespace Database\Seeders;

use App\Models\DailyChallenge;
use App\Models\Question;
use Illuminate\Database\Seeder;

class DailyChallengeSeeder extends Seeder
{
    public function run(): void
    {
        // Skip if already exists for today
        if (DailyChallenge::where('challenge_date', today())->exists()) {
            return;
        }

        $question = Question::where('is_active', true)
            ->inRandomOrder()
            ->first();

        if ($question) {
            DailyChallenge::create([
                'question_id'    => $question->id,
                'challenge_date' => today(),
            ]);
        }
    }
}
