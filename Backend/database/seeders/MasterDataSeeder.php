<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run()
    {
        $userId = 'e31ad51e-5280-4298-8b4f-067f2df4d50c';

        DB::table('users')->updateOrInsert(['userId' => $userId], [
            'name' => 'Basant Hany',
            'email' => 'hbasant219@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'candidate',
            'created_at' => now()
        ]);

        DB::table('offers')->updateOrInsert(['id' => 1], [
            'candidate_id' => $userId,
            'job_title' => 'Cyber Security Analyst',
            'salary' => '34000000',
            'status' => 'Pending',
            'created_at' => now()
        ]);

        DB::table('interviews')->updateOrInsert(['id' => 1], [
            'candidate_id' => $userId,
            'job_title' => 'Cyber Security',
            'interview_date' => '2026-05-27 15:27:04',
            'status' => 'Scheduled'
        ]);

        DB::table('candidate_reviews')->updateOrInsert(['id' => 1], [
            'candidate_id' => $userId,
            'skill_name' => 'Cybersecurity',
            'score' => 95,
            'is_gap' => 0,
            'interviewer_name' => 'Security Lead',
            'comment' => 'Outstanding knowledge.'
        ]);

        DB::table('onboarding_tasks')->insert([
            ['candidate_id' => $userId, 'task_name' => 'Upload National ID', 'status' => 'Completed'],
            ['candidate_id' => $userId, 'task_name' => 'Sign Contract', 'status' => 'Pending'],
            ['candidate_id' => $userId, 'task_name' => 'IT Setup Request', 'status' => 'Pending'],
            ['candidate_id' => $userId, 'task_name' => 'Bank Account Details', 'status' => 'Pending'],
            ['candidate_id' => $userId, 'task_name' => 'Security Awareness Quiz', 'status' => 'Pending'],
            ['candidate_id' => $userId, 'task_name' => 'Upload Profile Picture', 'status' => 'Pending'],
        ]);

        DB::table('notifications')->insert([
            [
                'notificationId' => 1,
                'userId' => $userId,
                'type' => 'OFFER',
                'message' => 'Congratulations! You received a new job offer...',
                'created_at' => now()
            ],
            [
                'notificationId' => 2,
                'userId' => $userId,
                'type' => 'INTERVIEW',
                'message' => 'Your technical interview...',
                'created_at' => now()->subHours(5)
            ],
            [
                'notificationId' => 3,
                'userId' => $userId,
                'type' => 'SYSTEM',
                'message' => 'Proctoring system initialized...',
                'created_at' => now()->subDays(1)
            ],
        ]);
    }
}