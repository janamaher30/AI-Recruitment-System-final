<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use App\Models\JobRequisition;
use App\Models\JobPost;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JobRequisitionController extends Controller
{
    public function store(Request $request)
    {
        $job = JobRequisition::create([
            'title' => $request->title,
            'description' => $request->description,
            'status' => 'Draft',
            'version_number' => 1,
        ]);

        return redirect()->back()->with('success', 'Job Requisition created as Draft.');
    }

    public function update(Request $request, $id)
    {
        $job = JobRequisition::findOrFail($id);
        $job->update([
            'title' => $request->title,
            'description' => $request->description,
            'version_number' => $job->version_number + 1
        ]);

        return redirect()->back()->with('success', 'Job updated to Version ' . $job->version_number);
    }

    public function approve($id)
    {
        $jobReq = JobRequisition::findOrFail($id);
        $oldStatus = $jobReq->status;

        $jobReq->update(['status' => 'Live']);

        JobPosting::create([
            'title' => $jobReq->title,
            'description' => $jobReq->description,
            'location' => 'Remote',
            'company' => 'AI Recruitment',
            'admin_id' => Auth::id(),
            'requisition_id' => $jobReq->id,
        ]);

        AuditLog::create([
            'job_requisition_id' => $jobReq->id,
            'action_type' => 'Job Approved and Posted',
            'user_id' => Auth::id(),
            'old_state' => $oldStatus,
            'new_state' => 'Live',
        ]);

        return redirect()->back()->with('success', 'Job is now LIVE and Posted for Candidates.');
    }

    public function close($id)
    {
        $jobReq = JobRequisition::findOrFail($id);
        $oldStatus = $jobReq->status;

        $jobReq->update(['status' => 'Closed']);

        AuditLog::create([
            'job_requisition_id' => $jobReq->id,
            'application_id' => null,
            'action_type' => 'Job Closed',
            'user_id' => Auth::id(),
            'old_state' => $oldStatus,
            'new_state' => 'Closed',
        ]);

        return redirect()->back()->with('warning', 'Job Posting has been closed.');
    }
}
