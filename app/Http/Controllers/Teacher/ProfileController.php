<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Requests\Teacher\UpdatePasswordRequest;
use App\Http\Requests\Teacher\UpdateProfileRequest;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Багшийн профайл — нэгдсэн.
 *
 *   • /profile           — overview (зураг, нэр, статистик)
 *   • /profile/edit      — хувийн мэдээлэл засах
 *   • /profile/security  — нууц үг солих, 2FA
 *   • /profile/preferences — notification preferences, language, theme
 *
 * Өмнө нь зөвхөн "view" профайл байсан, засах/нууц үг солих боломж байхгүй байсан.
 */
class ProfileController extends BaseTeacherController
{
    /** Профайлын тойм. */
    public function show()
    {
        $user = Auth::user();
        $stats = [
            'classrooms' => $this->stats->classroomIds()->count(),
            'students'   => $this->stats->studentIds()->count(),
            'questions'  => \App\Models\Question::where('created_by', $user->id)->count(),
            'exams'      => \App\Models\Exam::where('created_by', $user->id)->count(),
        ];
        return view('teacher.profile.show', compact('user', 'stats'));
    }

    /** Хувийн мэдээлэл засах. */
    public function edit()
    {
        $user     = Auth::user();
        $subjects = Subject::orderBy('name_mn')->get();
        return view('teacher.profile.edit', compact('user', 'subjects'));
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = Auth::user();
        $data = $request->safe()->except(['avatar']);

        // Avatar upload
        if ($request->hasFile('avatar')) {
            if (!empty($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        // subject_expertise нь array → JSON
        if (isset($data['subject_expertise']) && is_array($data['subject_expertise'])) {
            $data['subject_expertise'] = array_values(array_filter($data['subject_expertise']));
        }

        $user->update($data);

        return back()->with('success', 'Профайл шинэчлэгдлээ.');
    }

    // ═══════════════════════════════════════════════════════════
    //  АЮУЛГҮЙ БАЙДАЛ — нууц үг солих, 2FA
    // ═══════════════════════════════════════════════════════════

    public function security()
    {
        $user = Auth::user();

        // Сүүлийн нэвтрэлтүүд (last_login_at-аас)
        $lastLogin = $user->last_login_at ?? null;
        $lastIp    = $user->last_login_ip ?? null;

        return view('teacher.profile.security', compact('user', 'lastLogin', 'lastIp'));
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = Auth::user();
        $user->update(['password' => Hash::make($request->password)]);
        return back()->with('success', 'Нууц үг амжилттай шинэчлэгдлээ.');
    }

    public function toggleTwoFactor(Request $request)
    {
        $user = Auth::user();
        $user->update(['two_factor_enabled' => !($user->two_factor_enabled ?? false)]);

        $msg = $user->two_factor_enabled ? 'Хоёр түвшний баталгаажуулалт идэвхжлээ.' : 'Хоёр түвшний баталгаажуулалт идэвхгүй боллоо.';
        return back()->with('success', $msg);
    }

    // ═══════════════════════════════════════════════════════════
    //  PREFERENCES — notification, language, theme
    // ═══════════════════════════════════════════════════════════

    public function preferences()
    {
        $user  = Auth::user();
        $prefs = $user->notification_preferences ?? [];
        return view('teacher.profile.preferences', compact('user', 'prefs'));
    }

    public function updatePreferences(Request $request)
    {
        $request->validate([
            'theme_preference'                            => 'nullable|in:dark,light',
            'locale'                                      => 'nullable|in:mn,en',
            'notification_preferences'                    => 'nullable|array',
            'notification_preferences.email'              => 'nullable|boolean',
            'notification_preferences.email_reminders'    => 'nullable|boolean',
            'notification_preferences.email_announcements' => 'nullable|boolean',
            'notification_preferences.email_invitations'  => 'nullable|boolean',
            'notification_preferences.in_app'             => 'nullable|boolean',
        ]);

        $user  = Auth::user();
        $prefs = $request->input('notification_preferences', []);

        // Bool casting (checkboxes-ийн default нь "on" = true, оруулагдаагүй = false)
        $boolKeys = ['email', 'email_reminders', 'email_announcements', 'email_invitations', 'in_app'];
        $cleaned  = [];
        foreach ($boolKeys as $k) {
            $cleaned[$k] = !empty($prefs[$k]);
        }

        $user->update([
            'theme_preference'         => $request->theme_preference ?? $user->theme_preference,
            'locale'                   => $request->locale           ?? $user->locale,
            'notification_preferences' => $cleaned,
        ]);

        return back()->with('success', 'Тохиргоо хадгалагдлаа.');
    }
}
