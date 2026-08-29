<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create default roles
        $roles = [];
        foreach (Role::defaultRoles() as $roleData) {
            $roles[$roleData['name']] = Role::firstOrCreate(
                ['name' => $roleData['name']],
                $roleData
            );
        }

        // Create demo data
        $this->createDemoData($roles);
    }

    private function createDemoData(array $roles): void
    {
        // Create demo company
        $company = Company::firstOrCreate(
            ['slug' => 'acme-corp'],
            [
                'name' => 'Acme Corporation',
                'description' => 'A leading technology company focused on innovation.',
                'website' => 'https://acme.example.com',
                'email' => 'contact@acme.example.com',
                'is_active' => true,
            ]
        );

        // Create owner
        $owner = User::firstOrCreate(
            ['email' => 'owner@example.com'],
            [
                'name' => 'John Owner',
                'password' => Hash::make('password'),
            ]
        );

        if (! $company->users()->where('user_id', $owner->id)->exists()) {
            $company->users()->attach($owner->id, ['role_id' => $roles['Owner']->id]);
        }

        // Create admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Jane Admin',
                'password' => Hash::make('password'),
            ]
        );

        if (! $company->users()->where('user_id', $admin->id)->exists()) {
            $company->users()->attach($admin->id, ['role_id' => $roles['Admin']->id]);
        }

        // Create manager
        $manager = User::firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Bob Manager',
                'password' => Hash::make('password'),
            ]
        );

        if (! $company->users()->where('user_id', $manager->id)->exists()) {
            $company->users()->attach($manager->id, ['role_id' => $roles['Manager']->id]);
        }

        // Create employees
        $employee1 = User::firstOrCreate(
            ['email' => 'employee1@example.com'],
            [
                'name' => 'Alice Employee',
                'password' => Hash::make('password'),
            ]
        );

        $employee2 = User::firstOrCreate(
            ['email' => 'employee2@example.com'],
            [
                'name' => 'Charlie Employee',
                'password' => Hash::make('password'),
            ]
        );

        if (! $company->users()->where('user_id', $employee1->id)->exists()) {
            $company->users()->attach($employee1->id, ['role_id' => $roles['Employee']->id]);
        }

        if (! $company->users()->where('user_id', $employee2->id)->exists()) {
            $company->users()->attach($employee2->id, ['role_id' => $roles['Employee']->id]);
        }

        // Create demo projects
        $project1 = Project::firstOrCreate(
            ['name' => 'Website Redesign'],
            [
                'company_id' => $company->id,
                'description' => 'Complete redesign of the corporate website with modern UI/UX.',
                'status' => 'active',
                'created_by' => $owner->id,
                'start_date' => now()->subDays(30),
                'end_date' => now()->addDays(60),
                'budget' => 50000,
                'progress' => 35,
            ]
        );

        $project2 = Project::firstOrCreate(
            ['name' => 'Mobile App Development'],
            [
                'company_id' => $company->id,
                'description' => 'Native mobile application for iOS and Android.',
                'status' => 'active',
                'created_by' => $admin->id,
                'start_date' => now()->subDays(15),
                'end_date' => now()->addDays(90),
                'budget' => 80000,
                'progress' => 15,
            ]
        );

        // Create demo tasks
        Task::firstOrCreate(
            ['title' => 'Design homepage mockups'],
            [
                'company_id' => $company->id,
                'project_id' => $project1->id,
                'assigned_to' => $employee1->id,
                'description' => 'Create wireframes and high-fidelity mockups for the new homepage.',
                'priority' => 'high',
                'status' => 'in_progress',
                'due_date' => now()->addDays(7),
                'created_by' => $manager->id,
                'estimated_hours' => 24,
            ]
        );

        Task::firstOrCreate(
            ['title' => 'Implement authentication API'],
            [
                'company_id' => $company->id,
                'project_id' => $project2->id,
                'assigned_to' => $employee2->id,
                'description' => 'Build REST API endpoints for user authentication.',
                'priority' => 'urgent',
                'status' => 'todo',
                'due_date' => now()->addDays(14),
                'created_by' => $admin->id,
                'estimated_hours' => 16,
            ]
        );

        Task::firstOrCreate(
            ['title' => 'Setup CI/CD pipeline'],
            [
                'company_id' => $company->id,
                'project_id' => $project1->id,
                'assigned_to' => null,
                'description' => 'Configure GitHub Actions for automated testing and deployment.',
                'priority' => 'medium',
                'status' => 'todo',
                'due_date' => now()->addDays(21),
                'created_by' => $owner->id,
                'estimated_hours' => 8,
            ]
        );
    }
}
