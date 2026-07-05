<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $employer = User::where('email', 'employer@demo.com')->first();

        Company::create([
            'user_id' => $employer->id,
            'name' => 'Tech Startup Indonesia',
            'website' => 'https://techstartup.id',
            'description' => 'We build innovative digital products for Southeast Asia.',
            'location' => 'Jakarta',
        ]);
    }
}
