<?php

namespace App\Http\Controllers\Admin;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Админы мэдэгдлийн нэгдсэн систем.
 *
 * Өмнө нь 2 тусдаа хуудас, 2 тусдаа controller method байсан:
 *   • admin.notifications        — энгийн (all/students/teachers)
 *   • admin.targeted-notification — сегментчилсэн (premium, inactive, low_score)
 *
 * Энд нэг хуудас, нэг method-оор бүгдийг удирдана.
 *
 * Сегментүүд:
 *   all          — бүх хэрэглэгч
 *   students     — суралцагчид
 *   teachers     — багш нар
 *   premium      — идэвхтэй захиалгатай хэрэглэгчид
 *   inactive_7d  — 7 хоногт идэвхгүй байсан суралцагчид
 *   low_score    — дундаж < 50% оноотой суралцагчид
 *   by_subject   — тодорхой хичээлд оролцсон хэрэглэгчид
 *   by_grade     — тодорхой ангид суралцагчид (10/11/12)
 */
class NotificationController extends BaseAdminController
{
    public function index()
    {
        $this->requirePermission('send_notifications');

        $stats = [
            'total'         => User::whereIn('role', ['student', 'teacher'])->count(),
            'students'      => User::where('role', 'student')->count(),
            'teachers'      => User::where('role', 'teacher')->count(),
            'premium_users' => DB::table('subscriptions')->where('status', 'active')
                                  ->where(function ($q) {
                                      $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                                  })
                                  ->distinct('user_id')->count('user_id'),
            'inactive_7d'   => User::where('role', 'student')
                                  ->whereDoesntHave('examSessions',
                                      fn ($q) => $q->where('created_at', '>=', now()->subDays(7)))
                                  ->count(),
            'low_score'     => User::where('role', 'student')
                                  ->whereHas('examSessions', fn ($q) => $q->where('status', 'completed'))
                                  ->withAvg(['examSessions as avg_score' =>
                                      fn ($q) => $q->where('status', 'completed')], 'percentage')
                                  ->having('avg_score', '<', 50)->count(),
        ];

        $subjects = Subject::all();

        // Сүүлд илгээсэн мэдэгдлүүд
        $recent = DB::table('notifications')
            ->orderByDesc('created_at')->limit(15)->get()
            ->map(function ($n) {
                $data = json_decode($n->data, true) ?? [];
                return (object) [
                    'id'         => $n->id,
                    'title'      => $data['title']   ?? '',
                    'message'    => $data['message'] ?? '',
                    'segment'    => $data['segment'] ?? 'all',
                    'created_at' => $n->created_at,
                ];
            });

        return view('admin.notifications.index', compact('stats', 'subjects', 'recent'));
    }

    public function send(Request $request)
    {
        $this->requirePermission('send_notifications');

        $request->validate([
            'segment'    => 'required|in:all,students,teachers,premium,inactive_7d,low_score,by_subject,by_grade',
            'title'      => 'required|string|max:100',
            'message'    => 'required|string|max:500',
            'subject_id' => 'required_if:segment,by_subject|nullable|exists:subjects,id',
            'grade'      => 'required_if:segment,by_grade|nullable|integer|min:10|max:12',
        ]);

        $users = $this->resolveSegment($request);
        $count = $users->count();

        if ($count === 0) {
            return back()->with('error', 'Энэ сегментэд хэрэглэгч олдсонгүй.');
        }

        // Bulk insert (memory efficient)
        $now    = now();
        $rows   = [];
        $extra  = ['segment' => $request->segment];
        if ($request->subject_id) $extra['subject_id'] = $request->subject_id;
        if ($request->grade)      $extra['grade']      = $request->grade;

        foreach ($users as $user) {
            $rows[] = [
                'id'              => Str::uuid(),
                'type'            => 'App\Notifications\AdminNotification',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id'   => $user->id,
                'data'            => json_encode([
                    'title'   => $request->title,
                    'message' => $request->message,
                    ...$extra,
                ]),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            // 500-аар bulk insert
            if (count($rows) >= 500) {
                DB::table('notifications')->insert($rows);
                $rows = [];
            }
        }
        if ($rows) DB::table('notifications')->insert($rows);

        $this->audit('notification.sent', null, [
            'segment' => $request->segment,
            'count'   => $count,
            'title'   => $request->title,
        ]);

        return back()->with('success', "{$count} хэрэглэгчид мэдэгдэл илгээгдлээ!");
    }

    /** Сегментийн query үүсгэгч. */
    private function resolveSegment(Request $request)
    {
        $query = User::where('is_active', true);

        match ($request->segment) {
            'all'        => null,
            'students'   => $query->where('role', 'student'),
            'teachers'   => $query->where('role', 'teacher'),
            'premium'    => $query->whereHas('subscriptions',
                                fn ($q) => $q->where('status', 'active')
                                  ->where(fn ($x) => $x->whereNull('expires_at')->orWhere('expires_at', '>', now()))),
            'inactive_7d' => $query->where('role', 'student')
                                ->whereDoesntHave('examSessions',
                                    fn ($q) => $q->where('created_at', '>=', now()->subDays(7))),
            'low_score'  => $query->where('role', 'student')
                                ->whereHas('examSessions', fn ($q) => $q->where('status', 'completed'))
                                ->withAvg(['examSessions as avg_score' =>
                                    fn ($q) => $q->where('status', 'completed')], 'percentage')
                                ->having('avg_score', '<', 50),
            'by_subject' => $query->where('role', 'student')
                                ->whereHas('examSessions.exam',
                                    fn ($q) => $q->where('subject_id', $request->subject_id)),
            'by_grade'   => $query->where('role', 'student')->where('grade', $request->grade),
        };

        return $query->get(['id']);
    }

    /** Илгээсэн мэдэгдлийг устгах. */
    public function destroy(string $id)
    {
        $this->requirePermission('send_notifications');
        $deleted = DB::table('notifications')->where('id', $id)->delete();
        if ($deleted) $this->audit('notification.deleted', null, ['notification_id' => $id]);
        return back()->with('success', 'Мэдэгдэл устгагдлаа.');
    }
}
