<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Админы middleware.
 *
 * Сайжруулалт:
 *   • last_login_at + last_login_ip-ийг автоматаар шинэчилнэ (sticky update — 5 минут тутам)
 *   • Хэрэглэгч идэвхгүй болсон бол автоматаар системээс гаргана
 *   • Impersonation төлөвт байгаа бол banner харагдуулах session flag тогтоох
 */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->isAdmin()) {
            abort(403, 'Энэ хэсэгт зөвхөн админ хандах боломжтой.');
        }

        // Идэвхгүй болсон админыг гаргах
        if (isset($user->is_active) && !$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors(['email' => 'Таны эрх хаагдсан байна.']);
        }

        // last_login_at-ийг 5 минут тутам шинэчлэх (DB write бууруулах)
        $shouldUpdate = !$user->last_login_at
            || $user->last_login_at->lt(now()->subMinutes(5));
        if ($shouldUpdate && \Schema::hasColumn('users', 'last_login_at')) {
            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ])->saveQuietly();
        }

        // Impersonation banner-ийг view-д шилжүүлэх
        if (session('impersonator_id')) {
            view()->share('impersonating', true);
        }

        return $next($request);
    }
}
