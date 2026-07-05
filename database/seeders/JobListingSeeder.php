<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\JobListing;
use Illuminate\Database\Seeder;

class JobListingSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();

        $jobs = [
            [
                'title' => 'Backend Developer (Laravel)',
                'description' => 'We are looking for an experienced Laravel developer to build and maintain our API services.',
                'location' => 'Jakarta',
                'type' => 'full-time',
                'category' => 'Engineering',
                'salary_min' => 8000000,
                'salary_max' => 15000000,
                'status' => 'published',
                'deadline' => now()->addDays(30),
            ],
            [
                'title' => 'Frontend Developer (React)',
                'description' => 'Join our team to build beautiful and responsive web interfaces using React and Next.js.',
                'location' => 'Remote',
                'type' => 'remote',
                'category' => 'Engineering',
                'salary_min' => 7000000,
                'salary_max' => 12000000,
                'status' => 'published',
                'deadline' => now()->addDays(21),
            ],
            [
                'title' => 'UI/UX Designer',
                'description' => 'Design intuitive user interfaces and experiences for our web and mobile products.',
                'location' => 'Bandung',
                'type' => 'full-time',
                'category' => 'Design',
                'salary_min' => 6000000,
                'salary_max' => 10000000,
                'status' => 'published',
                'deadline' => now()->addDays(14),
            ],
            [
                'title' => 'DevOps Engineer',
                'description' => 'Manage our cloud infrastructure and CI/CD pipelines on AWS.',
                'location' => 'Jakarta',
                'type' => 'full-time',
                'category' => 'Engineering',
                'salary_min' => 12000000,
                'salary_max' => 20000000,
                'status' => 'published',
                'deadline' => now()->addDays(45),
            ],
            [
                'title' => 'Product Manager',
                'description' => 'Lead product strategy and roadmap for our B2B SaaS platform.',
                'location' => 'Jakarta',
                'type' => 'full-time',
                'category' => 'Product',
                'salary_min' => 15000000,
                'salary_max' => 25000000,
                'status' => 'draft',
                'deadline' => now()->addDays(60),
            ],
        ];

        foreach ($jobs as $job) {
            $company->jobListings()->create($job);
        }
    }
}
