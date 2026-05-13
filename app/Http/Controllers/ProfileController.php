<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\ExamSession;
use App\Models\ExamResponse;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        if ($user->isTeacher()) {
            return view('teacher.profile', compact('user'));
        }

        // ── Тестийн түүх ──────────────────────────────────────
        $sessions = \App\Models\ExamSession::with(['exam.subject'])
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->get();

        // ── Статистик ──────────────────────────────────────────
        $totalExams    = $sessions->count();
        $totalQuestions= $sessions->sum('total_questions');
        $totalCorrect  = $sessions->sum('score');
        $totalWrong    = $totalQuestions - $totalCorrect;
        $avgPercent    = $totalExams > 0 ? round($sessions->avg('percentage'), 1) : 0;
        $bestSession   = $sessions->sortByDesc('percentage')->first();
        $totalTime     = $sessions->sum('time_taken'); // seconds

        // ── Сэдэвтэй холбоотой статистик ─────────────────────
        $subjectStats = $sessions
            ->filter(fn($s) => $s->exam?->subject)
            ->groupBy(fn($s) => $s->exam->subject->name_mn ?? $s->exam->subject->name)
            ->map(fn($group) => [
                'count'      => $group->count(),
                'avg'        => round($group->avg('percentage'), 1),
                'color'      => $group->first()->exam->subject->color ?? '#6366f1',
                'icon'       => $group->first()->exam->subject->icon ?? '📖',
                'best'       => round($group->max('percentage'), 1),
            ])
            ->sortByDesc(fn($v) => $v['count'])
            ->take(6);

        // ── Сүүлийн 14 өдрийн идэвхи ─────────────────────────
        $activityDays = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $activityDays[$date] = $sessions
                ->filter(fn($s) => $s->completed_at && $s->completed_at->format('Y-m-d') === $date)
                ->count();
        }

        // ── Буруу хийсэн асуултууд (дахин ажиллах) ───────────
        $wrongQuestions = \App\Models\ExamResponse::with(['question.answers', 'question.subject', 'question.topic', 'selectedAnswer'])
            ->whereHas('examSession', fn($q) => $q->where('user_id', $user->id))
            ->where('is_correct', false)
            ->whereNotNull('question_id')
            ->latest()
            ->take(20)
            ->get()
            ->unique('question_id');

        // ── Хамгийн өндөр оноотой Top 5 ──────────────────────
        $topSessions = $sessions->sortByDesc('percentage')->take(5);

        return view('profile.edit', compact(
            'user', 'sessions', 'totalExams', 'totalQuestions',
            'totalCorrect', 'totalWrong', 'avgPercent', 'bestSession',
            'totalTime', 'subjectStats', 'activityDays', 'wrongQuestions', 'topSessions'
        ));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        // Password change flow
        if ($request->filled('change_password') || $request->filled('current_password')) {
            return $this->updatePassword($request);
        }

        $request->validate([
            'name'  => ['required','string','max:255'],
            'email' => ['required','email','max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $data = $request->only('name','email','school','grade','city','exam_date');

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars','public');
        }

        $user->fill($data);
        if ($user->isDirty('email')) $user->email_verified_at = null;
        $user->save();

        return back()->with('status','profile-updated');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required','min:8','confirmed'],
        ]);

        Auth::user()->update(['password' => Hash::make($request->password)]);
        return back()->with('status','password-updated');
    }

    public function destroy(Request $request)
    {
        $request->validate(['password' => ['required','current_password']]);
        $user = Auth::user();
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
