<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class SocialAuthController extends Controller
{
    /**
     * Google OAuth redirect
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    /**
     * Google OAuth callback
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (\Exception $e) {
            return redirect()->route('login')
                ->with('error', 'Google нэвтрэлт амжилтгүй боллоо. Дахин оролдоно уу.');
        }

        // Email аль хэдийн бүртгэлтэй эсэхийг шалгах
        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Байгаа хэрэглэгч — google_id болон avatar шинэчлэх
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar'    => $user->avatar ?? $googleUser->getAvatar(),
            ]);
        } else {
            // Шинэ хэрэглэгч үүсгэх
            $user = User::create([
                'name'              => $googleUser->getName(),
                'email'             => $googleUser->getEmail(),
                'google_id'         => $googleUser->getId(),
                'avatar'            => $googleUser->getAvatar(),
                'password'          => null,
                'role'              => 'student',
                'email_verified_at' => now(), // Google email баталгаажсан гэж үзнэ
                'xp_points'         => 0,
                'level'             => 1,
            ]);
        }

        Auth::login($user, remember: true);

        // Role-оор redirect хийх
        return match($user->role) {
            'admin'   => redirect()->route('admin.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            default   => redirect()->intended(route('dashboard')),
        };
    }
}
