<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\JobPostController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\JobRequisitionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

Route::get('/', function () {
    return file_get_contents(public_path('Landing/index.html'));
});



Route::get('/jobs', [JobPostController::class, 'index'])->name('jobs.index');

    Route::get('/dashboard', [JobPostController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/apply', [ApplicationController::class, 'store'])
        ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

    Route::get('/my-applications', [ApplicationController::class, 'index'])->name('my.applications');
    Route::get('/start-exam', [AssessmentController::class, 'start'])->name('exam.start');
    
    Route::get('/interviews', function () {
        return file_get_contents(public_path('HR/interviewlist/interviewlist.html'));
    })->name('interviews');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/interviews', function () {
    return file_get_contents(public_path('HR/interviewlist/interviewlist.html'));
})->name('interviews');

        Route::get('/dashboard', function () {
            return file_get_contents(public_path('HR/dashboard/dashboard.html'));
        })->name('dashboard');

        Route::get('/candidates', function () {
            return file_get_contents(public_path('HR/candidatelist/candidatelist.html'));
        })->name('candidates');

        Route::get('/jobs/list', function () {
            return file_get_contents(public_path('HR/joblist/joblist.html'));
        })->name('jobs.list');

        Route::get('/jobs/create', function () {
            $path = public_path('HR/dashboard/post-job.html');
            return file_exists($path) ? file_get_contents($path) : response("File not found", 404);
        });

        Route::get('/feedback', function () {
            return file_get_contents(public_path('HR/feedback/feedback.html'));
        })->name('feedback');

        Route::get('/offer', function () {
            return file_get_contents(public_path('HR/offer/offer.html'));
        })->name('offer');

        Route::prefix('api')->group(function () {
            Route::get('/interviews', function () {
                $interviews = DB::table('applications')
                    ->join('users', 'applications.user_id', '=', 'users.userId')
                    ->select('applications.id as interviewId', 'users.name as candidateName', 'applications.status')
                    ->get();
                return response()->json(['interviews' => $interviews]);
            });

            Route::get('/candidates/pipeline', function () {
                $candidates = DB::table('applications')
                    ->join('users', 'applications.user_id', '=', 'users.userId')
                    ->where('users.role', '=', 'CANDIDATE')
                    ->select('users.userId as id', 'users.name', 'applications.status')
                    ->get();
                return response()->json(['candidates' => $candidates]);
            });
        });

        Route::get('/requisitions/create', function () {
            $path = public_path('HR/dashboard/create-requisition.html');
            return file_exists($path) ? file_get_contents($path) : response("Not Found", 404);
        })->name('requisitions.create');

        Route::post('/requisitions/{id}/approve', [JobRequisitionController::class, 'approve'])->name('requisitions.approve');
    });

require __DIR__ . '/auth.php';