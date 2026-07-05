<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Profile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $employer = User::create([
            'name' => 'Employer Demo',
            'email' => 'employer@demo.com',
            'password' => Hash::make('password'),
            'role' => 'employer',
        ]);

        $jobseeker = User::create([
            'name' => 'Jobseeker Demo',
            'email' => 'jobseeker@demo.com',
            'password' => Hash::make('password'),
            'role' => 'jobseeker',
        ]);

        Profile::create([
            'user_id' => $jobseeker->id,
            'bio' => 'Fresh graduate passionate about web development.',
            'location' => 'Jakarta',
            'skills' => ['PHP', 'Laravel', 'JavaScript', 'React'],
        ]);
    }
}
