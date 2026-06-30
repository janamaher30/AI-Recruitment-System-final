<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Question;
use App\Models\Assessment;
use App\Models\Option;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AssessmentController extends Controller
{
    public function start($job_id)
    {
        $user = Auth::user();

        $session = Assessment::create([
            'user_id' => $user->id,
            'job_id' => $job_id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return view('exam.show', compact('session', 'job_id'));
    }

    public function submitAnswer(Request $request)
    {
        $request->validate([
            'question_id' => 'required',
            'option_id' => 'required',
            'session_id' => 'required',
        ]);

        $session = Assessment::find($request->session_id);

        if (!$session) {
            return response()->json(['message' => 'Session not found'], 404);
        }


        if (Carbon::now()->greaterThan($session->expires_at)) {
            $session->update(['status' => 'expired']);
            return response()->json(['error' => 'Time expired! Auto-submitted.'], 403);
        }

        $isCorrect = Option::where('id', $request->option_id)
            ->where('question_id', $request->question_id)
            ->where('is_correct', true)
            ->exists();

        if ($isCorrect) {
            $question = Question::find($request->question_id);
            $points = $question->points ?? 1;
            $session->increment('total_score', $points);
        }

        if ($request->ajax()) {
            return response()->json([
                'correct' => $isCorrect,
                'current_total_score' => $session->total_score,
                'message' => $isCorrect ? 'Correct!' : 'Incorrect!'
            ]);
        }

        return back();
    }
}