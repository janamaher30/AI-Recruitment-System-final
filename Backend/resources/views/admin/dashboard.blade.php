@extends('layouts.app')

@section('content')
<div style="padding: 30px; font-family: Arial, sans-serif;">

    <h1 style="margin-bottom: 30px;">Admin Dashboard</h1>

    {{-- ─── Overview Stats ─────────────────────────────────────── --}}
    <h2>Overview</h2>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: center; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #4CAF50; color: white;">
                <th>Total Applications</th>
                <th>Total Users</th>
                <th>Hired</th>
                <th>Rejected</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $stats['total_applications'] }}</td>
                <td>{{ $stats['total_users'] }}</td>
                <td>{{ $stats['hired'] }}</td>
                <td>{{ $stats['rejected'] }}</td>
            </tr>
        </tbody>
    </table>

    {{-- ─── Hiring Stats ────────────────────────────────────────── --}}
    <h2>Hiring Rate</h2>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: center; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #2196F3; color: white;">
                <th>Hired %</th>
                <th>Rejected %</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $hiringStats['hired_pct'] }}%</td>
                <td>{{ $hiringStats['rejected_pct'] }}%</td>
            </tr>
        </tbody>
    </table>

    {{-- ─── AI Match Distribution ───────────────────────────────── --}}
    <h2>AI Match Score Distribution</h2>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: center; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #9C27B0; color: white;">
                <th>Talent Pool</th>
                <th>Count</th>
            </tr>
        </thead>
        <tbody>
            @forelse($aiDistribution as $row)
                <tr>
                    <td>{{ $row->talent_pool }}</td>
                    <td>{{ $row->count }}</td>
                </tr>
            @empty
                <tr><td colspan="2">No data available</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ─── Source Attribution ──────────────────────────────────── --}}
    <h2>Source Attribution</h2>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: center; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #FF9800; color: white;">
                <th>Source</th>
                <th>Total Applications</th>
                <th>Avg Intelligence Score</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sourceAttribution as $row)
                <tr>
                    <td>{{ $row->source_token ?? 'Unknown' }}</td>
                    <td>{{ $row->total_apps }}</td>
                    <td>{{ round($row->avg_intelligence_score, 1) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No data available</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ─── Bottlenecks ─────────────────────────────────────────── --}}
    <h2>Stalled Applications (5+ Days)</h2>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: center; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #f44336; color: white;">
                <th>Candidate</th>
                <th>Email</th>
                <th>Job</th>
                <th>Status</th>
                <th>Days Delayed</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bottlenecks as $app)
                <tr>
                    <td>{{ $app->user->name ?? 'N/A' }}</td>
                    <td>{{ $app->user->email ?? 'N/A' }}</td>
                    <td>{{ $app->job->title ?? 'N/A' }}</td>
                    <td>{{ $app->status }}</td>
                    <td>{{ $app->days_delayed }} days</td>
                </tr>
            @empty
                <tr><td colspan="5">No stalled applications</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ─── Recruitment Throughput ──────────────────────────────── --}}
    <h2>Recruitment Throughput (Avg Hours per Stage)</h2>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: center; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #607D8B; color: white;">
                <th>From Stage</th>
                <th>To Stage</th>
                <th>Avg Hours Spent</th>
            </tr>
        </thead>
        <tbody>
            @forelse($throughput as $row)
                <tr>
                    <td>{{ $row->old_state }}</td>
                    <td>{{ $row->new_state }}</td>
                    <td>{{ round($row->avg_hours_spent, 1) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No throughput data available</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ─── Diversity Stats ─────────────────────────────────────── --}}
    <h2>User Diversity</h2>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: center; margin-bottom: 30px;">
        <thead>
            <tr style="background-color: #00BCD4; color: white;">
                <th>Gender</th>
                <th>Count</th>
            </tr>
        </thead>
        <tbody>
            @forelse($diversityStats as $row)
                <tr>
                    <td>{{ $row->gender ?? 'Not specified' }}</td>
                    <td>{{ $row->count }}</td>
                </tr>
            @empty
                <tr><td colspan="2">No diversity data available</td></tr>
            @endforelse
        </tbody>
    </table>

</div>
@endsection