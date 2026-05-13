<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminPermission;
use App\Models\User;
use App\Models\UserWeakTopic;
use App\Models\XpTransaction;
use App\Services\Admin\AdminStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Админы хэрэглэгчийн удирдлага.
 *
 * Хариуцах хэсэг:
 *   • Хэрэглэгчийн жагсаалт + сонгомол шүүлт
 *   • Үүсгэх / засах / устгах / нууц үг шинэчлэх
 *   • Bulk үйлдлүүд (идэвхжүүлэх / role өөрчлөх / устгах)
 *   • Тодорхой хэрэглэгчийн дэлгэрэнгүй (статистик, weak topics, xp түүх)
 *   • Impersonation — админ хэрэглэгчээр нэвтэрч (debug/support зориулалт)
 *   • Permission удирдлага (super admin → нарийн эрхүүд тогтоох)
 *   • CSV экспорт
 */
class UserController extends BaseAdminController
{
    // ════════════════════════════════════════════════════════
    //  ЖАГСААЛТ + ШҮҮЛТ
    // ════════════════════════════════════════════════════════

    public function index(Request $request)
    {
        $this->requirePermission('manage_users');

        $users = User::query()
            ->when($request->search, fn ($q) =>
                $q->where(fn ($x) => $x->where('name', 'like', "%{$request->search}%")
                                       ->orWhere('email', 'like', "%{$request->search}%")))
            ->when($request->role,   fn ($q) => $q->where('role', $request->role))
            ->when($request->status === 'active',   fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->withCount('examSessions')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total'    => User::count(),
            'students' => User::where('role', 'student')->count(),
            'teachers' => User::where('role', 'teacher')->count(),
            'admins'   => User::where('role', 'admin')->count(),
            'inactive' => User::where('is_active', false)->count(),
        ];

        return view('admin.users.index', compact('users', 'stats'));
    }

    // ════════════════════════════════════════════════════════
    //  ҮҮСГЭХ / ЗАСАХ
    // ════════════════════════════════════════════════════════

    public function create()
    {
        $this->requirePermission('manage_users');
        return view('admin.users.create');
    }

    public function store(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_users');
        $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'role'     => 'required|in:student,teacher,admin',
            'school'   => 'nullable|string|max:200',
            'grade'    => 'nullable|integer|min:1|max:12',
        ]);

        // 'admin' role үүсгэх эрхийг зөвхөн manage_admins-тэй хүн хийх боломжтой
        if ($request->role === 'admin') {
            $this->requirePermission('manage_admins');
        }

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'role'      => $request->role,
            'school'    => $request->school,
            'grade'     => $request->grade,
            'is_active' => true,
        ]);

        $this->audit('user.created', $user, ['role' => $user->role]);
        $stats->flush();
        return redirect()->route('admin.users.index')->with('success', 'Хэрэглэгч үүсгэгдлээ!');
    }

    public function edit(User $user)
    {
        $this->requirePermission('manage_users');
        $permissions = AdminPermission::ALL;
        $userPermissions = $user->isAdmin() ? $user->permissions()->pluck('permission')->all() : [];
        return view('admin.users.edit', compact('user', 'permissions', 'userPermissions'));
    }

    public function update(Request $request, User $user, AdminStatsService $stats)
    {
        $this->requirePermission('manage_users');
        $request->validate([
            'name'   => 'required|string|max:100',
            'email'  => "required|email|unique:users,email,{$user->id}",
            'role'   => 'required|in:student,teacher,admin',
            'school' => 'nullable|string|max:200',
            'grade'  => 'nullable|integer|min:1|max:12',
        ]);

        // role-ийг 'admin' болгож байгаа бол manage_admins эрх хэрэгтэй
        if ($request->role === 'admin' && $user->role !== 'admin') {
            $this->requirePermission('manage_admins');
        }

        $data = $request->only('name', 'email', 'role', 'school', 'grade');
        if ($request->filled('password')) {
            $request->validate(['password' => 'min:8|confirmed']);
            $data['password'] = Hash::make($request->password);
        }
        $user->update($data);

        // Permission sync — зөвхөн super admin
        if ($request->has('permissions') && auth()->user()->is_super_admin) {
            if (method_exists($user, 'syncPermissions')) {
                $user->syncPermissions($request->input('permissions', []), auth()->id());
            }
        }

        $this->audit('user.updated', $user, ['role' => $user->role]);
        $stats->flush();
        return redirect()->route('admin.users.index')->with('success', 'Хэрэглэгч шинэчлэгдлээ!');
    }

    public function toggle(User $user, AdminStatsService $stats)
    {
        $this->requirePermission('manage_users');
        abort_if($user->isAdmin() && !auth()->user()->is_super_admin, 403, 'Админыг зөвхөн super admin удирдана.');
        abort_if($user->id === auth()->id(), 403, 'Өөрийгөө удирдах боломжгүй.');

        $user->update(['is_active' => !$user->is_active]);
        $this->audit($user->is_active ? 'user.activated' : 'user.deactivated', $user, [], 'warning');
        $stats->flush();
        return back()->with('success', 'Хэрэглэгчийн статус өөрчлөгдлөө.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->requirePermission('manage_users');
        $request->validate(['password' => 'required|min:8|confirmed']);
        $user->update(['password' => Hash::make($request->password)]);
        $this->audit('user.password_reset', $user, [], 'warning');
        return back()->with('success', 'Нууц үг шинэчлэгдлээ.');
    }

    // ════════════════════════════════════════════════════════
    //  ДЭЛГЭРЭНГҮЙ
    // ════════════════════════════════════════════════════════

    public function show(User $user)
    {
        $this->requirePermission('manage_users');
        $user->load('examSessions.exam.subject');

        $recentSessions = $user->examSessions()
            ->with('exam.subject')->where('status', 'completed')
            ->latest()->take(15)->get();

        $subjectStats = DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->join('questions',     'exam_responses.question_id',    '=', 'questions.id')
            ->join('subjects',      'questions.subject_id',          '=', 'subjects.id')
            ->where('exam_sessions.user_id', $user->id)
            ->where('exam_sessions.status', 'completed')
            ->select('subjects.name_mn', 'subjects.color',
                DB::raw('AVG(exam_responses.is_correct)*100 as accuracy'),
                DB::raw('COUNT(*) as total_responses'))
            ->groupBy('subjects.id', 'subjects.name_mn', 'subjects.color')
            ->get();

        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->with('topic.subject')->orderBy('accuracy_rate')->take(8)->get();

        $xpHistory = XpTransaction::where('user_id', $user->id)->latest()->take(10)->get();

        $scoreTrend = $user->examSessions()
            ->where('status', 'completed')->with('exam.subject')
            ->latest()->take(20)->get()->reverse()->values();

        $activityCalendar = $user->examSessions()
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')->get()->keyBy('date');

        // Энэ хэрэглэгчийн оролцох сүүлийн админ үйлдлүүд
        $recentActivity = \App\Models\ActivityLog::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere(fn ($x) => $x->where('subject_type', User::class)->where('subject_id', $user->id));
            })
            ->latest()->take(15)->get();

        return view('admin.users.show', compact(
            'user', 'recentSessions', 'subjectStats', 'weakTopics',
            'xpHistory', 'scoreTrend', 'activityCalendar', 'recentActivity'
        ));
    }

    // ════════════════════════════════════════════════════════
    //  BULK
    // ════════════════════════════════════════════════════════

    public function bulk(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_users');
        $request->validate([
            'action' => 'required|in:activate,deactivate,delete,make_teacher,make_student',
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer|exists:users,id',
        ]);

        // Өөрийгөө хамгаалах + админуудыг хамгаалах (super admin биш бол)
        $ids = collect($request->ids)
            ->reject(fn ($id) => $id == auth()->id())
            ->when(!auth()->user()->is_super_admin, function ($collection) {
                $adminIds = User::where('role', 'admin')->pluck('id')->all();
                return $collection->reject(fn ($id) => in_array($id, $adminIds));
            })
            ->values()->toArray();

        if (empty($ids)) {
            return back()->with('error', 'Үйлдэл хийх боломжтой хэрэглэгч сонгогдоогүй.');
        }

        match ($request->action) {
            'activate'     => User::whereIn('id', $ids)->update(['is_active' => true]),
            'deactivate'   => User::whereIn('id', $ids)->update(['is_active' => false]),
            'make_teacher' => User::whereIn('id', $ids)->where('role', '!=', 'admin')->update(['role' => 'teacher']),
            'make_student' => User::whereIn('id', $ids)->where('role', '!=', 'admin')->update(['role' => 'student']),
            'delete'       => User::whereIn('id', $ids)->where('role', '!=', 'admin')->delete(),
        };

        $this->audit("user.bulk_{$request->action}", null, ['count' => count($ids), 'ids' => $ids], 'warning');
        $stats->flush();
        return back()->with('success', count($ids) . ' хэрэглэгчид үйлдэл хийгдлээ.');
    }

    // ════════════════════════════════════════════════════════
    //  CSV ЭКСПОРТ
    // ════════════════════════════════════════════════════════

    public function export(Request $request)
    {
        $this->requirePermission('manage_users');
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="users_' . now()->format('Ymd_His') . '.csv"',
        ];
        $callback = function () use ($request) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, ['ID', 'Нэр', 'Имэйл', 'Үүрэг', 'Сургууль', 'Анги', 'XP', 'Түвшин', 'Шалгалт', 'Статус', 'Бүртгүүлсэн']);

            User::when($request->role,   fn ($q) => $q->where('role', $request->role))
                ->when($request->search, fn ($q) =>
                    $q->where(fn ($x) => $x->where('name', 'like', "%{$request->search}%")
                                           ->orWhere('email', 'like', "%{$request->search}%")))
                ->withCount(['examSessions as sessions_count' => fn ($q) => $q->where('status', 'completed')])
                ->orderByDesc('xp_points')
                ->chunk(500, function ($users) use ($f) {
                    foreach ($users as $u) {
                        fputcsv($f, [
                            $u->id, $u->name, $u->email,
                            match ($u->role) { 'teacher' => 'Багш', 'admin' => 'Админ', default => 'Суралцагч' },
                            $u->school ?? '', $u->grade ?? '',
                            $u->xp_points, $u->level, $u->sessions_count,
                            $u->is_active ? 'Идэвхтэй' : 'Хаагдсан',
                            $u->created_at->format('Y-m-d'),
                        ]);
                    }
                });
            fclose($f);
        };
        $this->audit('user.exported');
        return response()->stream($callback, 200, $headers);
    }

    // ════════════════════════════════════════════════════════
    //  IMPERSONATION (login as) — debug, дэмжлэгийн зориулалт
    // ════════════════════════════════════════════════════════

    public function impersonate(User $user)
    {
        $this->requirePermission('manage_users');

        // Хамгаалалт — өөрийгөө, админыг (super биш бол) impersonate хийхгүй
        abort_if($user->id === auth()->id(), 403, 'Өөрийгөө impersonate хийх боломжгүй.');
        abort_if($user->isAdmin() && !auth()->user()->is_super_admin, 403, 'Админыг зөвхөн super admin impersonate хийнэ.');

        // Анхны admin id-г session-д хадгалах
        session(['impersonator_id' => auth()->id()]);

        $this->audit('user.impersonated', $user, [
            'impersonator' => auth()->id(),
            'target'       => $user->id,
        ], 'warning');

        Auth::login($user);
        return redirect('/dashboard')->with('success', "{$user->name} болж нэвтэрлээ.");
    }

    public function leaveImpersonation(Request $request)
    {
        $impersonatorId = session('impersonator_id');
        abort_unless($impersonatorId, 403, 'Та impersonation төлөвт байхгүй.');

        $impersonator = User::find($impersonatorId);
        abort_unless($impersonator, 404);

        session()->forget('impersonator_id');
        Auth::login($impersonator);

        return redirect()->route('admin.dashboard')->with('success', 'Өөрийн админ эрхэнд буцлаа.');
    }
}
