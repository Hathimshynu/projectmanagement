<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Company;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['Owner', 'Admin', 'Manager', 'Employee'] as $name) Role::firstOrCreate(['name' => $name]);
        $company = Company::firstOrCreate(['slug' => 'acme-demo'], ['name' => 'Acme Studio']);

        $users = [
            ['name' => 'Project Owner', 'email' => 'owner@example.com', 'role' => 'Owner'],
            ['name' => 'Project Admin', 'email' => 'admin@example.com', 'role' => 'Admin'],
            ['name' => 'Project Manager', 'email' => 'manager@example.com', 'role' => 'Manager'],
            ['name' => 'Project Employee', 'email' => 'employee@example.com', 'role' => 'Employee'],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                ['name' => $userData['name'], 'password' => 'password']
            );

            $company->users()->syncWithoutDetaching([
                $user->id => ['role_id' => Role::where('name', $userData['role'])->value('id')],
            ]);
        }
    }
}
