<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdatePasswordRequest;
use App\Http\Requests\Student\UpdateProfileRequest;
use App\Services\Student\StudentProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Сурагчийн профайл — Tabs-аар тус тус хуваагдсан.
 *
 *   • /profile             — overview (статистик)
 *   • /profile/history     — тестийн түүх
 *   • /profile/wrong       — буруу хийсэн асуултууд
 *   • /profile/edit        — хувийн мэдээлэл засах
 *   • /profile/security    — нууц үг солих, dangerous actions
 *   • /profile/preferences — мэдэгдэл, theme, language
 *
 * Өмнө 745-мөр нэг view дотор бүгд байсныг хуваасан.
 */
class ProfileController extends Controller
{
    public function __construct(private readonly StudentProfileService $service) {}

    /** Overview tab (default). */
    public function show()
    {
        $user = Auth::user();

        // Багш бол teacher profile руу redirect
        if ($user->isTeacher()) {
            return redirect()->route('teacher.profile.show');
        }

        $stats           = $this->service->overviewStats($user);
        $subjectStats    = $this->service->subjectBreakdown($user);
        $activityDays    = $this->service->activityCalendar($user, 14);
        $topSessions     = $this->service->topSessions($user, 5);

        return view('student.profile.show', compact(
            'user', 'stats', 'subjectStats', 'activityDays', 'topSessions'
        ));
    }

    /** Тестийн түүхэн жагсаалт (тусдаа хуудас). */
    public function history()
    {
        $user     = Auth::user();
        $sessions = $this->service->recentSessions($user, 100);
        $stats    = $this->service->overviewStats($user);
        return view('student.profile.history', compact('user', 'sessions', 'stats'));
    }

    /** Буруу хийсэн асуултууд. */
    public function wrongQuestions()
    {
        $user           = Auth::user();
        $wrongQuestions = $this->service->wrongQuestions($user, 30);
        return view('student.profile.wrong-questions', compact('user', 'wrongQuestions'));
    }

    // ═══════════════════════════════════════════════════════════
    //  ЗАСАХ — хувийн мэдээлэл
    // ═══════════════════════════════════════════════════════════

    public function edit()
    {
        $user = Auth::user();
        return view('student.profile.edit', compact('user'));
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = Auth::user();
        $data = $request->safe()->except(['avatar']);

        if ($request->hasFile('avatar')) {
            if (!empty($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->fill($data);
        if ($user->isDirty('email')) $user->email_verified_at = null;
        $user->save();

        $this->service->flush($user);
        return back()->with('success', 'Профайл шинэчлэгдлээ.');
    }

    // ═══════════════════════════════════════════════════════════
    //  АЮУЛГҮЙ БАЙДАЛ
    // ═══════════════════════════════════════════════════════════

    public function security()
    {
        $user = Auth::user();
        return view('student.profile.security', compact('user'));
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        Auth::user()->update(['password' => Hash::make($request->password)]);
        return back()->with('success', 'Нууц үг амжилттай шинэчлэгдлээ.');
    }

    /** Бүртгэлийг устгах. */
    public function destroy(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = Auth::user();
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/')->with('info', 'Таны бүртгэл устгагдлаа.');
    }

    // ═══════════════════════════════════════════════════════════
    //  PREFERENCES — мэдэгдэл, theme, locale
    // ═══════════════════════════════════════════════════════════

    public function preferences()
    {
        $user  = Auth::user();
        $prefs = $user->notification_preferences ?? [];
        return view('student.profile.preferences', compact('user', 'prefs'));
    }

    public function updatePreferences(Request $request)
    {
        $request->validate([
            'theme_preference'                            => 'nullable|in:dark,light',
            'locale'                                      => 'nullable|in:mn,en',
            'notification_preferences'                    => 'nullable|array',
            'notification_preferences.in_app'             => 'nullable|boolean',
            'notification_preferences.email'              => 'nullable|boolean',
            'notification_preferences.email_invitations'  => 'nullable|boolean',
            'notification_preferences.email_reminders'    => 'nullable|boolean',
            'notification_preferences.email_announcements' => 'nullable|boolean',
            'notification_preferences.email_achievements' => 'nullable|boolean',
            'sound_enabled'                               => 'nullable|boolean',
        ]);

        $user  = Auth::user();
        $prefs = $request->input('notification_preferences', []);

        $bools = ['in_app', 'email', 'email_invitations', 'email_reminders', 'email_announcements', 'email_achievements'];
        $cleaned = [];
        foreach ($bools as $k) {
            $cleaned[$k] = !empty($prefs[$k]);
        }

        $user->update([
            'theme_preference'         => $request->theme_preference ?? $user->theme_preference,
            'locale'                   => $request->locale           ?? $user->locale,
            'notification_preferences' => $cleaned,
            'sound_enabled'            => $request->boolean('sound_enabled'),
        ]);

        return back()->with('success', 'Тохиргоо хадгалагдлаа.');
    }
}
