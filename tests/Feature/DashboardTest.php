<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_stats(): void
    {
        $suffix = uniqid();
        $company = Company::create(['name' => 'Dash Co', 'slug' => "dash-co-{$suffix}"]);
        $role = Role::firstOrCreate(['name' => 'Owner']);
        $user = User::factory()->create(['email' => "owner-dash-{$suffix}@test.com"]);
        $company->users()->attach($user->id, ['role_id' => $role->id]);

        $project = Project::create([
            'company_id' => $company->id,
            'name' => 'P1',
            'created_by' => $user->id,
        ]);

        Task::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'title' => 'Task 1',
            'status' => 'todo',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'company' => ['id', 'name'],
                'stats' => [
                    'total_projects',
                    'total_tasks',
                    'todo_tasks',
                    'member_count',
                ],
                'recent_projects',
                'recent_tasks',
            ]);
    }
}
