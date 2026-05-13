<?php
namespace App\Http\Controllers;

use App\Models\DailyChallenge;
use App\Models\DailyChallengeCompletion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DailyChallengeController extends Controller
{
    public function submit(Request $request, DailyChallenge $challenge)
    {
        $request->validate(['answer_id' => 'required|integer']);
        $userId = Auth::id();

        if ($challenge->isCompletedByUser($userId)) {
            return response()->json(['error' => 'Already completed'], 400);
        }

        $answer    = \App\Models\Answer::find($request->answer_id);
        $isCorrect = $answer?->is_correct ?? false;
        $correct   = \App\Models\Answer::where('question_id', $challenge->question_id)->where('is_correct', true)->first();

        DailyChallengeCompletion::create([
            'daily_challenge_id' => $challenge->id,
            'user_id'            => $userId,
            'answer_id'          => $request->answer_id,
            'is_correct'         => $isCorrect,
        ]);

        if ($isCorrect) {
            Auth::user()->addXp(config('eyesh.daily_challenge_xp', 50), 'daily_challenge', $challenge);
        }

        return response()->json([
            'correct'    => $isCorrect,
            'correct_id' => $correct?->id,
            'xp_earned'  => $isCorrect ? config('eyesh.daily_challenge_xp', 50) : 0,
        ]);
    }
}
