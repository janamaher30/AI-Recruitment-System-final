<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Assessment;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobPost;
use App\Models\JobPosting;
use App\Models\Notification;
use App\Models\Question;
use App\Models\User;
use App\Models\JobRequisition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Controllers\AssessmentController;
use App\Models\Offer;
use App\Models\Assessment as AssessmentModel;
class FrontendApiController extends Controller
{

    public function getInterviews(Request $request)
    {
        $interviews = Interview::all();

        return response()->json([
            'status' => 'success',
            'interviews' => $interviews
        ]);
    }
    public function getUserTokens(Request $request)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $tokens = $user->tokens;

        return response()->json([
            'status' => 'success',
            'tokens' => $tokens
        ]);
    }



    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string',
        ]);

        $user = User::create([
            'userId' => (string) Str::uuid(),
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        return response()->json([
            'message' => 'Account created successfully',
            'user' => [
                'id' => $user->id,
                'userId' => $user->userId,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 201);
    }

    public function jobs()
    {
        $jobs = collect();

        $jobPosts = JobPosting::all()->map(function ($j) {
            return [
                'id' => $j->id,
                'job_title' => $j->title,
                'company' => $j->company ?? 'Recruit AI',
                'source' => 'job_posts',
            ];
        });
        $jobs = $jobs->merge($jobPosts);

        if ($jobs->isEmpty()) {
            $reqs = jobRequisition::all()->map(function ($j) {
                return [
                    'id' => $j->id,
                    'job_title' => $j->title,
                    'company' => 'Recruit AI',
                    'source' => 'job_requisitions',
                ];
            });
            $jobs = $jobs->merge($reqs);
        }

        return response()->json(['jobs' => $jobs->values()]);
    }
    public function interviews(Request $request)
    {
        $data = \DB::table('interviews')->limit(10)->get();

        return response()->json([
            'status' => 'success',
            'interviews' => $data
        ]);
    }
    public function rescheduleInterview(Request $request)
    {
        $request->validate([
            'interviewId' => 'required|string',
            'date' => 'required|date',
            'time' => 'required|string',
        ]);

        $interview = Interview::where('interviewId', $request->interviewId)->first();
        if (!$interview) {
            return response()->json(['message' => 'Interview not found'], 404);
        }

        if (Schema::hasColumn('interviews', 'scheduled_at')) {
            $interview->scheduled_at = $request->date . ' ' . $request->time;
        }
        if (Schema::hasColumn('interviews', 'date')) {
            $interview->date = $request->date;
        }
        if (Schema::hasColumn('interviews', 'time')) {
            $interview->time = $request->time;
        }

        $interview->save();

        return response()->json([
            'message' => 'Interview rescheduled successfully',
            'interview' => $interview,
        ]);
    }

    public function candidateDashboard(Request $request)
    {
        $candidateId = $request->query('candidateId');

        $notifications = collect();
        if ($request->filled('userId')) {
            $notifications = Notification::where('userId', $request->query('userId'))
                ->latest()
                ->get();
        }
        $applications = $candidateId ? Application::where('user_id', $candidateId)->latest()->get() : collect();


        try {
            $assessments = $candidateId ? AssessmentModel::where('user_id', $candidateId)->latest()->get() : collect();
        } catch (\Exception $e) {
            $assessments = collect();
        }
        return response()->json([
            'applications' => $applications,
            'assessments' => $assessments,
            'notifications' => $notifications,
            'stats' => [
                'applied' => $applications->count(),
                'interviews' => Interview::query()->count(),
                'assessments' => $assessments->count(),


            ],
        ]);


    }
    public function getTotalOffers(Request $request)
    {
        $id = $request->query('candidateId');

        $count = \DB::table('offers')
            ->where('candidate_id', $id)
            ->count();

        return response()->json(['total' => $count]);
    }


    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'role' => 'nullable|string',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if ($request->filled('role') && strtolower((string) $user->role) !== strtolower((string) $request->role)) {
            return response()->json(['message' => 'Role mismatch for this account'], 403);
        }

        return response()->json([
            'message' => 'Login successful',
            'user' => [
                'id' => $user->id,
                'userId' => $user->userId,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $user->createToken('frontend-session')->plainTextToken,
        ]);
    }

    public function candidatesPipeline()
    {
        $candidates = User::whereRaw('LOWER(role) = ?', ['candidate'])->latest()->get();

        return response()->json([
            'candidates' => $candidates,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function applyForJob(Request $request)
    {
        $request->validate([
            'cv' => 'required|file|mimes:pdf|max:2048',
            'job_post_id' => 'required',
        ]);

        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized. Please check your token.'], 401);
        }

        $userUuid = $user->userId;

        $alreadyApplied = Application::where('user_id', $userUuid)
            ->where('job_requisition_id', $request->job_post_id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json(['message' => 'You have already applied for this job.'], 409);
        }

        $path = $request->file('cv')->store('cvs', 'public');

        $application = Application::create([
            'user_id' => $userUuid,
            'job_requisition_id' => $request->job_post_id,
            'cv_path' => $path,
            'status' => 'Pending',
        ]);

        return response()->json([
            'message' => 'Application submitted successfully.',
            'application' => $application,
        ], 201);
    }
    public function getMyApplications()
    {
        try {
            $user = auth('sanctum')->user();

            if (!$user) {
                return response()->json(['message' => 'User not found'], 401);
            }

            $applications = Application::where('user_id', $user->userId)->get();

            return response()->json([
                'applications' => $applications
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function submitAssessment(Request $request)
    {
        $user = auth('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $score = $this->calculateScore($request->answers);

        Assessment::create([
            'candidate_id' => $user->id,
            'total_score' => $score,
            'status' => 'COMPLETED',
            'started_at' => now(),
        ]);

        Application::where('candidate_id', $user->id)
            ->where('job_id', $request->job_id)
            ->update(['status' => 'Assessment Completed']);

        return response()->json([
            'message' => 'Assessment submitted successfully!',
            'score' => $score
        ]);
    }
    public function getQuestions(Request $request)
    {
        $user = auth('sanctum')->user();
        $assessment = Assessment::create([
            'user_id' => $user->userId,
            'job_id' => $request->job_id,
            'status' => 'In Progress'
        ]);

        $questions = Question::where('difficulty', $request->difficulty)->limit(5)->get();

        return response()->json([
            'assessment_id' => $assessment->id,
            'questions' => $questions
        ]);
    }
    public function offers(Request $request)
    {

        $data = \DB::table('offers')->get();

        return response()->json([
            'status' => 'success',
            'offers' => $data
        ]);
    }
    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getNotifications(Request $request)
    {
        $id = $request->query('candidateId');

        $notifications = \DB::table('notifications')
            ->where('userId', $id)
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'notifications' => $notifications
        ]);
    }
    public function getFeedback(Request $request)
    {
        $id = $request->query('candidateId');

        $reviews = \DB::table('candidate_reviews')->where('candidate_id', $id)->get();

        return response()->json([
            'scores' => $reviews->where('is_gap', 0)->values(),
            'gaps' => $reviews->where('is_gap', 1)->values(),
            'comments' => $reviews->whereNotNull('comment')->values()
        ]);
    }
    public function getOnboardingTasks(Request $request)
    {
        $id = $request->query('candidateId');

        $tasks = \DB::table('onboarding_tasks')->where('candidate_id', $id)->get();

        return response()->json(['tasks' => $tasks]);
    }
    public function updateTaskStatus(Request $request)
    {
        $taskId = $request->input('id');
        $newStatus = $request->input('status');

        \DB::table('onboarding_tasks')
            ->where('id', $taskId)
            ->update(['status' => $newStatus]);

        return response()->json(['message' => 'Updated!']);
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
    public function deleteJob($id, Request $request)
    {
        if ($request->source == 'job_posts') {
            JobPosting::destroy($id);
        } else {
            JobRequisition::destroy($id);
        }

        return response()->json(['message' => 'Job deleted successfully']);
    }


    public function getJobDetails($id, Request $request)
    {
        $job = ($request->source == 'job_posts')
            ? JobPosting::find($id)
            : JobRequisition::find($id);

        if (!$job)
            return response()->json(['message' => 'Job not found'], 404);

        return response()->json(['job' => $job]);
    }

    public function interviewerDashboard(Request $request)
    {
        try {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'today_interviews' => 0,
                    'pending_evaluations' => 0,
                    'completed_this_week' => 0,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getUnreadNotifications(Request $request)
    {
        $userId = $request->query('userId') ?? $request->query('candidateId') ?? $request->query('interviewerId');

        if (!$userId) {
            return response()->json(['unread_count' => 0, 'notifications' => []], 200);
        }

        $notifications = Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'unread_count' => $notifications->count(),
            'notifications' => $notifications
        ], 200);
    }
}
