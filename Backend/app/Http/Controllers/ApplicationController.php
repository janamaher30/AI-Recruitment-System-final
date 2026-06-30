<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ApplicationController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cv_path' => 'required|file|mimes:pdf|max:2048',
            'job_requisition_id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $userId = Auth::id() ?? 1;

        if ($request->hasFile('cv_path')) {
            $path = $request->file('cv_path')->store('cvs', 'public');

            $application = Application::create([
                'user_id' => $userId,
                'job_requisition_id' => $request->job_requisition_id,
                'cv_path' => $path,
                'status' => 'Pending',
            ]);

            return response()->json([
                'message' => '🚀d',
                'data' => $application
            ], 200);
        }

        return response()->json(['message' => 'file upload failure'], 400);
    }
}