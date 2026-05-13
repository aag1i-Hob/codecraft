<?php

namespace App\Http\Controllers;

use App\Services\AchievementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AchievementController extends Controller
{
    public function __construct(private AchievementService $achievementService) {}

    /**
     * Achievement хуудас — бүх badge (авсан + авах боломжтой)
     */
    public function index()
    {
        $user = Auth::user();
        $data = $this->achievementService->getAchievementPageData($user);

        // Reward бүртгэл
        $rewards = DB::table('badge_rewards')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($r) {
                $r->reward_data = json_decode($r->reward_data, true);
                return $r;
            });

        return view('achievements.index', array_merge($data, compact('rewards')));
    }

    /**
     * Free trial идэвхжүүлэх (хэрэглэгч өөрөө сонгодог)
     */
    public function activateFreeTrial(Request $request)
    {
        $request->validate(['token' => 'required|string']);

        $result = $this->achievementService->activateFreeTrial(Auth::user(), $request->token);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    /**
     * Dashboard popup-д харуулах шинэ badge-уудыг авах (AJAX)
     */
    public function getNewBadges()
    {
        $key     = 'new_badges_' . Auth::id();
        $badges  = cache()->get($key, []);

        // Нэг удаа харуулаад cache-г цэвэрлэнэ
        cache()->forget($key);

        return response()->json(['badges' => $badges]);
    }

    /**
     * Badge reward-г claimed болгох
     */
    public function claimReward(Request $request)
    {
        $request->validate(['badge_id' => 'required|integer']);
        $user = Auth::user();

        DB::table('user_badges')
            ->where('user_id', $user->id)
            ->where('badge_id', $request->badge_id)
            ->update(['reward_claimed' => true, 'reward_claimed_at' => now()]);

        return response()->json(['success' => true]);
    }

    /**
     * XP multiplier идэвхтэй эсэх шалгах (AJAX)
     */
    public function getActiveMultiplier()
    {
        $multiplier = $this->achievementService->getXpMultiplier(Auth::id());
        $data       = cache()->get("xp_multiplier_" . Auth::id());

        return response()->json([
            'active'     => $multiplier > 1.0,
            'multiplier' => $multiplier,
            'expires_at' => $data['expires_at'] ?? null,
        ]);
    }
}
