<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class PremiumMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) return redirect()->route('login');
        if (!auth()->user()->isPremium()) {
            if ($request->expectsJson()) {
                return response()->json(['error'=>'premium_required','message'=>'Энэ функц Premium эрх шаардана.','upgrade_url'=>route('premium.index')], 403);
            }
            return redirect()->route('premium.index')->with('error','Энэ хуудсыг үзэхийн тулд Premium эрх шаардана.');
        }
        return $next($request);
    }
}
