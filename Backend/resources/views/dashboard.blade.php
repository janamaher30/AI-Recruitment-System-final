<h2>Available Job Listings</h2>
<table border="1" style="width:100%; border-collapse: collapse; text-align: center;">
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th>Job Title</th>
            <th>Description</th>
            <th>Location</th>
            <th>Salary</th>
            <th>Apply</th>
        </tr>
    </thead>
    <tbody>
        @foreach($jobs as $job)
            <tr>
                <td>{{ $job->job_title }}</td>
                <td>{{ $job->job_description }}</td>
                <td>{{ $job->location ?? 'Not specified' }}</td>
                <td>{{ number_format($job->salary, 2) }}</td>
                <td>
                    <a href="{{ route('apply.page', $job->id) }}" style="color: blue; text-decoration: underline;">
                        Apply Now
                    </a>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>