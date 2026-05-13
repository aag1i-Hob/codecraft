<?php

namespace App\Http\Controllers\Admin;

use App\Models\ExamSession;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Админы тайлан, аналитик, санхүүгийн тайлангийн нэгдсэн controller.
 *
 * Хариуцах хэсэг:
 *   • Аналитик хуудас (хичээлээр зөвшил, mock vs practice, бүртгэл, шилдгүүд)
 *   • Санхүүгийн тайлан (захиалга, орлого, plan breakdown)
 *   • CSV экспортууд (sessions, users, subjects)
 */
class ReportController extends BaseAdminController
{
    // ════════════════════════════════════════════════════════
    //  АНАЛИТИК
    // ════════════════════════════════════════════════════════

    public function analytics()
    {
        $this->requirePermission('view_reports');

        $subjectAccuracy = DB::table('exam_responses')
            ->join('questions', 'exam_responses.question_id', '=', 'questions.id')
            ->join('subjects',  'questions.subject_id',       '=', 'subjects.id')
            ->select(
                'subjects.id',
                DB::raw('subjects.name_mn as name'),
                'subjects.color',
                DB::raw('AVG(exam_responses.is_correct)*100 as avg_accuracy'),
                DB::raw('COUNT(*) as total_responses')
            )
            ->groupBy('subjects.id', 'subjects.name_mn', 'subjects.color')
            ->get();

        $mockStats = ExamSession::whereHas('exam', fn ($q) => $q->where('type', 'mock'))
            ->where('status', 'completed')
            ->selectRaw('AVG(percentage) as avg, COUNT(*) as total, MAX(percentage) as best')
            ->first();

        $practiceStats = ExamSession::whereHas('exam', fn ($q) => $q->where('type', '!=', 'mock'))
            ->where('status', 'completed')
            ->selectRaw('AVG(percentage) as avg, COUNT(*) as total')
            ->first();

        $dailyRegistrations = User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')->orderBy('date')->get();

        $topStudents = User::where('role', 'student')->orderByDesc('xp_points')->take(10)->get();

        // Сар бүрийн идэвх
        $monthlyActivity = ExamSession::selectRaw(
                'DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count'
            )
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')->orderBy('month')->get();

        return view('admin.reports.analytics', compact(
            'subjectAccuracy', 'mockStats', 'practiceStats',
            'dailyRegistrations', 'topStudents', 'monthlyActivity'
        ));
    }

    // ════════════════════════════════════════════════════════
    //  САНХҮҮГИЙН ТАЙЛАН
    // ════════════════════════════════════════════════════════

    public function financial(Request $request)
    {
        $this->requirePermission('view_reports');

        $period = $request->period ?? 'month';
        $from = match ($period) {
            'week'  => now()->subWeek(),
            'month' => now()->subMonth(),
            'year'  => now()->subYear(),
            default => now()->subMonth(),
        };

        $revenue = DB::table('subscriptions')
            ->where('status', 'active')
            ->where('created_at', '>=', $from)
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('month')->orderBy('month')->get();

        // Өмнөх period-той харьцуулах
        $previousFrom = match ($period) {
            'week'  => now()->subWeeks(2),
            'month' => now()->subMonths(2),
            'year'  => now()->subYears(2),
            default => now()->subMonths(2),
        };
        $currentRevenue  = (float) DB::table('subscriptions')->where('status', 'active')
                            ->where('created_at', '>=', $from)->sum('amount');
        $previousRevenue = (float) DB::table('subscriptions')->where('status', 'active')
                            ->whereBetween('created_at', [$previousFrom, $from])->sum('amount');
        $growth = $previousRevenue > 0
            ? round(($currentRevenue - $previousRevenue) / $previousRevenue * 100, 1)
            : null;

        $summary = [
            'total_active'      => Subscription::where('status', 'active')
                                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                                    ->count(),
            'total_revenue'     => DB::table('subscriptions')->where('status', 'active')->sum('amount'),
            'this_month'        => DB::table('subscriptions')->where('status', 'active')
                                    ->whereMonth('created_at', now()->month)->sum('amount'),
            'pending_count'     => Subscription::where('status', 'pending')->count(),
            'expired_count'     => Subscription::where('status', 'active')
                                    ->where('expires_at', '<', now())->count(),
            'period_revenue'    => $currentRevenue,
            'previous_revenue'  => $previousRevenue,
            'growth_percent'    => $growth,
        ];

        $planBreakdown = DB::table('subscriptions')
            ->where('status', 'active')
            ->select('plan', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('plan')->get();

        $recentSubs = Subscription::with('user')->latest()->take(20)->get();

        return view('admin.reports.financial', compact(
            'revenue', 'summary', 'planBreakdown', 'recentSubs', 'period'
        ));
    }

    // ════════════════════════════════════════════════════════
    //  CSV ЭКСПОРТ
    // ════════════════════════════════════════════════════════

    public function export(Request $request)
    {
        $this->requirePermission('view_reports');
        $request->validate(['type' => 'required|in:sessions,users,subjects']);

        $type    = $request->type;
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"report_{$type}_" . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($type) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));

            match ($type) {
                'sessions' => $this->exportSessions($f),
                'users'    => $this->exportUsers($f),
                'subjects' => $this->exportSubjects($f),
            };
            fclose($f);
        };

        $this->audit('report.exported', null, ['type' => $type]);
        return response()->stream($callback, 200, $headers);
    }

    private function exportSessions($f): void
    {
        fputcsv($f, ['Хэрэглэгч', 'Имэйл', 'Шалгалт', 'Хичээл', 'Оноо%', 'Зөв/Нийт', 'Хугацаа(мин)', 'Огноо']);
        ExamSession::where('status', 'completed')
            ->with('user', 'exam.subject')
            ->chunk(500, function ($sessions) use ($f) {
                foreach ($sessions as $s) {
                    fputcsv($f, [
                        $s->user->name ?? '', $s->user->email ?? '',
                        $s->exam->title_mn ?? '', $s->exam->subject->name_mn ?? '',
                        $s->percentage, "{$s->score}/{$s->total_questions}",
                        round($s->time_taken / 60),
                        $s->completed_at?->format('Y-m-d H:i'),
                    ]);
                }
            });
    }

    private function exportUsers($f): void
    {
        fputcsv($f, ['ID', 'Нэр', 'Имэйл', 'Үүрэг', 'Сургууль', 'Анги', 'XP', 'Түвшин', 'Бүртгүүлсэн']);
        User::orderByDesc('xp_points')
            ->chunk(500, function ($users) use ($f) {
                foreach ($users as $u) {
                    fputcsv($f, [
                        $u->id, $u->name, $u->email,
                        match ($u->role) { 'teacher' => 'Багш', 'admin' => 'Админ', default => 'Суралцагч' },
                        $u->school ?? '', $u->grade ?? '',
                        $u->xp_points, $u->level,
                        $u->created_at->format('Y-m-d'),
                    ]);
                }
            });
    }

    private function exportSubjects($f): void
    {
        fputcsv($f, ['Хичээл', 'Нийт асуулт', 'ЭЕШ архив', 'Дасгал', 'Дундаж зөвшил%', 'Нийт хариулт']);
        $rows = DB::table('subjects')
            ->leftJoin('questions', 'subjects.id', '=', 'questions.subject_id')
            ->leftJoin('exam_responses', 'questions.id', '=', 'exam_responses.question_id')
            ->select('subjects.name_mn',
                DB::raw('COUNT(DISTINCT questions.id) as total_q'),
                DB::raw("SUM(CASE WHEN questions.source='eyesh_archive' THEN 1 ELSE 0 END) as eyesh_q"),
                DB::raw("SUM(CASE WHEN questions.source='practice' THEN 1 ELSE 0 END) as practice_q"),
                DB::raw('AVG(exam_responses.is_correct)*100 as avg_accuracy'),
                DB::raw('COUNT(exam_responses.id) as total_responses'))
            ->groupBy('subjects.id', 'subjects.name_mn')->get();

        foreach ($rows as $r) {
            fputcsv($f, [$r->name_mn, $r->total_q, $r->eyesh_q, $r->practice_q,
                round($r->avg_accuracy, 1), $r->total_responses]);
        }
    }
}
