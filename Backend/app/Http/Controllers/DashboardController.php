<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Models\Interview;
use App\Models\Assessment;
use App\Models\Job;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'total_applications' => Application::count(),
            'total_users'        => User::count(),
            'hired'              => Application::where('status', 'Hired')->count(),
            'rejected'           => Application::where('status', 'Rejected')->count(),
        ];

        $throughput      = $this->calculateThroughput();
        $bottlenecks     = $this->identifyBottlenecks();
        $aiDistribution  = $this->getAIMatchDistribution();
        $sourceAttribution = $this->getSourceAttribution();
        $hiringStats     = $this->getHiringStats();
        $diversityStats  = $this->getDiversityStats();

        return view('admin.dashboard', compact(
            'stats',
            'throughput',
            'bottlenecks',
            'aiDistribution',
            'sourceAttribution',
            'hiringStats',
            'diversityStats'
        ));
    }

    private function calculateThroughput()
    {
        return DB::select("
            SELECT 
                old_state, 
                new_state, 
                AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as avg_hours_spent
            FROM audit_logs 
            WHERE application_id IS NOT NULL 
            GROUP BY old_state, new_state
        ");
    }

    private function identifyBottlenecks()
    {
        $fiveDaysAgo = now()->subDays(5);

        return Application::whereNotIn('status', ['Hired', 'Rejected'])
            ->where('updated_at', '<=', $fiveDaysAgo)
            ->with(['user:id,name,email', 'job:id,title'])
            ->get()
            ->map(function ($app) {
                $app->days_delayed = now()->diffInDays($app->updated_at);
                return $app;
            });
    }

    private function getAIMatchDistribution()
    {
        return Application::select(
            DB::raw("CASE 
                WHEN total_score >= 85 THEN 'Highly Qualified'
                WHEN total_score >= 60 THEN 'Qualified'
                ELSE 'Underqualified' END as talent_pool"),
            DB::raw("count(*) as count")
        )
            ->groupBy('talent_pool')
            ->get();
    }

    private function getSourceAttribution()
    {
        return Application::select(
            'source_token',
            DB::raw('COUNT(*) as total_apps'),
            DB::raw('AVG(total_score) as avg_intelligence_score')
        )
            ->groupBy('source_token')
            ->orderBy('avg_intelligence_score', 'desc')
            ->get();
    }

    private function getHiringStats()
    {
        $total = Application::count();
        if ($total == 0) return ['rejected_pct' => 0, 'hired_pct' => 0];

        return [
            'rejected_pct' => round((Application::where('status', 'Rejected')->count() / $total) * 100, 1),
            'hired_pct'    => round((Application::where('status', 'Hired')->count() / $total) * 100, 1),
        ];
    }

    private function getDiversityStats()
    {
        return User::select('gender', DB::raw('count(*) as count'))
            ->groupBy('gender')
            ->get();
    }
}