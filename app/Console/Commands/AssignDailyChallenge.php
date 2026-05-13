<?php

namespace App\Console\Commands;

use App\Models\DailyChallenge;
use App\Models\Question;
use Illuminate\Console\Command;

class AssignDailyChallenge extends Command
{
    protected $signature   = 'eyesh:assign-daily-challenge';
    protected $description = 'Assign a random question as today\'s daily challenge';

    public function handle(): int
    {
        // Skip if already assigned today
        if (DailyChallenge::where('challenge_date', today())->exists()) {
            $this->info('Daily challenge already assigned for today.');
            return self::SUCCESS;
        }

        // Pick a medium or hard question not used in last 30 days
        $recentIds = DailyChallenge::where('challenge_date', '>=', now()->subDays(30))
            ->pluck('question_id');

        $question = Question::where('is_active', true)
            ->whereIn('difficulty', ['medium', 'hard'])
            ->whereNotIn('id', $recentIds)
            ->inRandomOrder()
            ->first();

        if (!$question) {
            // Fallback to any question
            $question = Question::where('is_active', true)->inRandomOrder()->first();
        }

        if (!$question) {
            $this->error('No questions found in the database.');
            return self::FAILURE;
        }

        DailyChallenge::create([
            'question_id'    => $question->id,
            'challenge_date' => today(),
        ]);

        $this->info("✅ Daily challenge assigned: [{$question->id}] " . substr($question->body, 0, 60));
        return self::SUCCESS;
    }
}
