<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Admin\AdminStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Системийн удирдлагын controller.
 *
 * Хариуцах хэсэг:
 *   • Системийн тохиргоо (ЭЕШ огноо, blueprint жин)
 *   • Real-time monitor + monitor API (полинг)
 *   • Activity Log (админы үйлдлийн түүх)
 *   • Гарын авлага
 */
class SystemController extends BaseAdminController
{
    // ════════════════════════════════════════════════════════
    //  ТОХИРГОО
    // ════════════════════════════════════════════════════════

    public function settings()
    {
        $this->requirePermission('manage_settings');
        $eyeshDate = DB::table('app_settings')->where('key', 'eyesh_date')->value('value');
        $subjects  = Subject::orderBy('sort_order')->get();
        return view('admin.system.settings', compact('eyeshDate', 'subjects'));
    }

    public function updateSettings(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_settings');

        $request->validate([
            'eyesh_date'      => 'required|date',
            'blueprints'      => 'nullable|array',
            'blueprints.*'    => 'nullable|numeric|min:0|max:800',
            'answer_counts'   => 'nullable|array',
            'answer_counts.*' => 'nullable|integer|min:2|max:10',
        ]);

        DB::table('app_settings')->updateOrInsert(
            ['key' => 'eyesh_date'],
            ['value' => $request->eyesh_date, 'updated_at' => now(), 'created_at' => now()]
        );

        if ($request->blueprints) {
            foreach ($request->blueprints as $subjectId => $weight) {
                Subject::where('id', $subjectId)->update([
                    'blueprint_weight' => (float) $weight,
                    'answer_count'     => $request->answer_counts[$subjectId] ?? 5,
                ]);
            }
        }

        $this->audit('settings.updated', null, ['eyesh_date' => $request->eyesh_date]);
        $stats->flush();
        return back()->with('success', 'Тохиргоо хадгалагдлаа!');
    }

    // ════════════════════════════════════════════════════════
    //  REAL-TIME MONITOR
    // ════════════════════════════════════════════════════════

    public function monitor()
    {
        $this->requirePermission('view_reports');

        $live = app(AdminStatsService::class)->liveSnapshot();

        $todayStats = [
            'new_users'    => User::whereDate('created_at', today())->count(),
            'sessions'     => ExamSession::whereDate('created_at', today())->count(),
            'completed'    => ExamSession::whereDate('created_at', today())->where('status', 'completed')->count(),
            'avg_today'    => round(ExamSession::whereDate('created_at', today())
                                ->where('status', 'completed')->avg('percentage') ?? 0, 1),
            'xp_today'     => DB::table('xp_transactions')->whereDate('created_at', today())->sum('amount'),
            'active_users' => ExamSession::whereDate('created_at', today())->distinct('user_id')->count('user_id'),
        ];

        $hourlyActivity = ExamSession::where('created_at', '>=', now()->subHours(12))
            ->selectRaw('HOUR(created_at) as hour, COUNT(*) as count, AVG(percentage) as avg')
            ->groupBy('hour')->orderBy('hour')->get();

        $liveSessions = ExamSession::where('status', 'in_progress')
            ->where('created_at', '>=', now()->subHours(3))
            ->with('user', 'exam.subject')
            ->latest()->take(20)->get();

        $recentCompletions = ExamSession::where('status', 'completed')
            ->whereDate('created_at', today())
            ->with('user', 'exam.subject')
            ->latest()->take(15)->get();

        $failedSessions       = ExamSession::where('status', 'abandoned')->whereDate('created_at', today())->count();
        $pendingReviews       = Question::where('review_status', 'pending')->count();
        $pendingSubscriptions = Subscription::where('status', 'pending')->count();

        return view('admin.system.monitor', compact(
            'live', 'todayStats', 'hourlyActivity',
            'liveSessions', 'recentCompletions', 'failedSessions',
            'pendingReviews', 'pendingSubscriptions'
        ));
    }

    /** Polling endpoint — front-end JS-аас 10 секунд тутамд дуудах. */
    public function monitorApi(AdminStatsService $stats)
    {
        $this->requirePermission('view_reports');
        return response()->json($stats->liveSnapshot());
    }

    // ════════════════════════════════════════════════════════
    //  ACTIVITY LOG
    // ════════════════════════════════════════════════════════

    public function activityLog(Request $request)
    {
        $this->requirePermission('view_activity_log');

        $logs = ActivityLog::with('user')
            ->when($request->user_id,    fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->level,      fn ($q) => $q->where('level', $request->level))
            ->when($request->action,     fn ($q) => $q->where('action', 'like', "{$request->action}%"))
            ->when($request->date_from,  fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to,    fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->latest()->paginate(50)->withQueryString();

        // Үйлдлийн ангиллын хураангуй
        $summary = [
            'total'    => ActivityLog::count(),
            'today'    => ActivityLog::whereDate('created_at', today())->count(),
            'critical' => ActivityLog::where('level', 'critical')->whereDate('created_at', '>=', now()->subDays(7))->count(),
            'warning'  => ActivityLog::where('level', 'warning')->whereDate('created_at', '>=', now()->subDays(7))->count(),
        ];

        // Top admins (хамгийн идэвхтэй)
        $topAdmins = ActivityLog::select('user_id', DB::raw('COUNT(*) as actions'))
            ->whereDate('created_at', '>=', now()->subDays(7))
            ->groupBy('user_id')->orderByDesc('actions')->take(5)->with('user')->get();

        $admins = User::whereIn('role', ['admin'])->orderBy('name')->get(['id', 'name']);

        return view('admin.system.activity-log', compact('logs', 'summary', 'topAdmins', 'admins'));
    }

    /** Activity log-ийг CSV болгож татах. */
    public function activityLogExport(Request $request)
    {
        $this->requirePermission('view_activity_log');
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="activity_log_' . now()->format('Ymd_His') . '.csv"',
        ];
        $callback = function () use ($request) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, ['Огноо', 'Админ', 'Үйлдэл', 'Объект', 'Түвшин', 'IP', 'Тайлбар']);

            ActivityLog::with('user')
                ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
                ->when($request->date_to,   fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
                ->latest()
                ->chunk(500, function ($logs) use ($f) {
                    foreach ($logs as $l) {
                        fputcsv($f, [
                            $l->created_at->format('Y-m-d H:i:s'),
                            $l->user->name ?? '—',
                            $l->action,
                            $l->subject_id ? "#{$l->subject_id}" : '',
                            $l->level,
                            $l->ip_address ?? '',
                            $l->description,
                        ]);
                    }
                });
            fclose($f);
        };
        return response()->stream($callback, 200, $headers);
    }

    // ════════════════════════════════════════════════════════
    //  ГАРЫН АВЛАГА
    // ════════════════════════════════════════════════════════

    public function guide()
    {
        return view('admin.system.guide');
    }
}
