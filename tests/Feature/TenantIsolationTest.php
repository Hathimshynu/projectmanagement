<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_read_another_company_project_or_task(): void
    {
        $role = Role::firstOrCreate(['name' => 'Owner']);

        $companyA = Company::create(['name' => 'Company A', 'slug' => 'company-a-'.uniqid()]);
        $companyB = Company::create(['name' => 'Company B', 'slug' => 'company-b-'.uniqid()]);

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $companyA->users()->attach($userA, ['role_id' => $role->id]);
        $companyB->users()->attach($userB, ['role_id' => $role->id]);

        $project = Project::create([
            'company_id' => $companyA->id,
            'name' => 'Private project',
            'created_by' => $userA->id,
        ]);

        $task = Task::create([
            'company_id' => $companyA->id,
            'project_id' => $project->id,
            'title' => 'Private task',
            'created_by' => $userA->id,
        ]);

        $this->actingAs($userB, 'sanctum')
            ->getJson('/api/projects/'.$project->id)
            ->assertNotFound();

        $this->actingAs($userB, 'sanctum')
            ->getJson('/api/tasks/'.$task->id)
            ->assertNotFound();

        $this->actingAs($userB, 'sanctum')
            ->getJson('/api/projects')
            ->assertJsonMissing(['name' => 'Private project']);
    }
}
