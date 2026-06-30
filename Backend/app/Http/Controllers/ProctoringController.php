<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\ProctoringViolation;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Application;
class ProctoringController extends Controller
{
    public function startAssessment(Request $request)
    {
        $assessment = Assessment::create([
            'user_id' => Auth::id(),
            'job_id' => $request->job_id,
            'status' => 'ACTIVE',
            'started_at' => Carbon::now(),
            'expires_at' => Carbon::now()->addMinutes($request->duration),
        ]);

        $jobTitle = \DB::table('job_postings')->where('id', $request->job_id)->value('job_title');

        return response()->json([
            'message' => "Starting assessment for $jobTitle",
            'assessmentId' => $assessment->id,
        ], 201);
    }

    public function logViolation(Request $request)
    {
        try {
            $assessmentId = $request->input('assessmentId');
            $rawType = $request->input('type');
            $user = auth()->user();

            if (!$user)
                return response()->json(['error' => 'User not authenticated'], 401);

            $mappedType = 'WINDOW_LEAVE';
            if (str_contains($rawType, 'Tab')) {
                $mappedType = 'TAB_SWITCH';
            } elseif (str_contains($rawType, 'Focus')) {
                $mappedType = 'FOCUS_LOSS';
            }

            \DB::table('proctoring_violations')->insert([
                'violationId' => (string) \Illuminate\Support\Str::uuid(),
                'assessmentId' => $assessmentId,
                'candidateId' => $user->userId,
                'type' => $mappedType,
                'is_flagged' => true,
                'occurred_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \DB::table('assessments')->where('id', $assessmentId)->update(['status' => 'FAILED']);

            \App\Models\Notification::create([
                'userId' => $user->userId,
                'type' => 'RED_FLAG_RAISED',
                'message' => "🚨 CRITICAL: Assessment terminated. Reason: $rawType",
            ]);

            return response()->json(['status' => 'success', 'message' => 'Logged perfectly!']);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    public function submitAssessment(Request $request)
    {
        $userId = auth()->id();
        if (!$userId)
            return response()->json(['message' => 'User not found'], 401);

        $score = $this->calculateScore($request->answers);
        $now = now();

        \DB::beginTransaction();

        try {
            \DB::table('assessments')->insert([
                'candidate_id' => $userId,
                'total_score' => $score,
                'status' => 'under review',
                'started_at' => $now,
                'created_at' => $now,
                'updated_at' => $now
            ]);

            \DB::table('assessment_sessions')->insert([
                'user_id' => $userId,
                'total_score' => $score,
                'status' => 'under review',
                'started_at' => $now,
                'created_at' => $now,
                'updated_at' => $now
            ]);

            \DB::table('applications')
                ->where('user_id', $userId)
                ->update(['status' => 'Under Review']);

            \DB::commit();

            return response()->json(['message' => 'Success! Both tables updated.']);

        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json([
                'error' => 'Database Error!',
                'details' => $e->getMessage()
            ], 500);
        }
    }
    private function calculateScore($answers)
    {
        if (!$answers || !is_array($answers)) {
            return 0;
        }

        $totalScore = 0;
        $pointsPerQuestion = 10;

        foreach ($answers as $questionId => $selectedOptionId) {
            if (!empty($selectedOptionId)) {
                $totalScore += $pointsPerQuestion;
            }
        }

        return $totalScore;
    }
}
