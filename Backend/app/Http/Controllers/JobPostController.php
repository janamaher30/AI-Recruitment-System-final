<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Illuminate\Http\Request;

class JobPostController extends Controller
{
    public function index()
    {
        $jobs = JobPosting::all();

        return $jobs->map(function ($job) {
            return [
                'id' => $job->id,
                'job_title' => $job->job_title,
                'title' => $job->job_title,
                'company' => 'Recruit AI',
            ];
        });
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'job_title' => 'required|string|max:255',
            'job_description' => 'required|string',
            'salary' => 'nullable|numeric',
        ]);

        $job = JobPosting::create([
            'job_title' => $validated['job_title'],
            'job_description' => $validated['job_description'],
            'salary' => $validated['salary'],
            'skill_weights' => [],
        ]);

        return response()->json(['message' => 'done sending job', 'data' => $job]);
    }
}