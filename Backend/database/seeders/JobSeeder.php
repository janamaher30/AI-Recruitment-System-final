<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JobSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \DB::table('job_postings')->insert([
            [
                'job_title' => 'Cybersecurity Analyst',
                'job_description' => 'Monitoring network traffic and responding to incidents.',
                'salary' => '15000',
                'skill_weights' => json_encode(['linux' => 5, 'networks' => 4]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'job_title' => 'Full Stack Developer',
                'job_description' => 'Building awesome web applications with Laravel.',
                'salary' => '12000',
                'skill_weights' => json_encode(['php' => 5, 'js' => 4]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }
}
