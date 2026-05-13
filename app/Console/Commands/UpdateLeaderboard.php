<?php

namespace App\Console\Commands;

use App\Models\ExamSession;
use App\Models\LeaderboardSnapshot;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateLeaderboard extends Command
{
    protected $signature   = 'eyesh:update-leaderboard {--period=weekly}';
    protected $description = 'Recalculate and cache leaderboard snapshots';

    public function handle(): int
    {
        $period    = $this->option('period');
        $periodKey = match ($period) {
            'monthly' => now()->format('Y-m'),
            'alltime' => 'all',
            default   => now()->format('Y-W'),
        };

        $dateFrom = match ($period) {
            'monthly' => now()->startOfMonth(),
            'alltime' => null,
            default   => now()->startOfWeek(),
        };

        $this->info("Updating {$period} leaderboard (key: {$periodKey})...");

        // Calculate scores
        $query = ExamSession::select(
            'user_id',
            DB::raw('SUM(score) as total_score'),
            DB::raw('COUNT(*) as exams_completed'),
            DB::raw('SUM(score) as correct_answers')
        )
        ->where('status', 'completed')
        ->groupBy('user_id')
        ->orderByDesc('total_score');

        if ($dateFrom) {
            $query->where('created_at', '>=', $dateFrom);
        }

        $results = $query->get();

        // Delete old snapshots for this period
        LeaderboardSnapshot::where('period', $period)
            ->where('period_key', $periodKey)
            ->delete();

        // Insert new snapshots
        foreach ($results as $rank => $row) {
            LeaderboardSnapshot::create([
                'user_id'         => $row->user_id,
                'period'          => $period,
                'period_key'      => $periodKey,
                'rank'            => $rank + 1,
                'total_score'     => $row->total_score,
                'exams_completed' => $row->exams_completed,
                'correct_answers' => $row->correct_answers,
                'snapshot_at'     => now(),
            ]);
        }

        $this->info("✅ Updated {$results->count()} entries for {$period} leaderboard");
        return self::SUCCESS;
    }
}
