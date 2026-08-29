<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $employee;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $this->company = Company::create(['name' => 'Task Test Co', 'slug' => "task-test-co-{$suffix}"]);

        $roles = [];
        foreach (['Owner', 'Employee'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['email' => "owner-task-{$suffix}@test.com"]);
        $this->employee = User::factory()->create(['email' => "emp-task-{$suffix}@test.com"]);

        $this->company->users()->attach($this->owner->id, ['role_id' => $roles['Owner']->id]);
        $this->company->users()->attach($this->employee->id, ['role_id' => $roles['Employee']->id]);

        $this->project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'Test Project',
            'created_by' => $this->owner->id,
        ]);
    }

    public function test_owner_can_create_task(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/projects/{$this->project->id}/tasks", [
                'title' => 'New Task',
                'priority' => 'high',
            ])
            ->assertCreated()
            ->assertJsonPath('title', 'New Task');
    }

    public function test_task_cannot_be_created_for_other_company_project(): void
    {
        $otherCompany = Company::create(['name' => 'Other', 'slug' => 'other-'.uniqid()]);

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/projects/{$otherCompany->id}/tasks", [
                'title' => 'Hack',
            ])
            ->assertNotFound();
    }

    public function test_employee_only_sees_assigned_tasks(): void
    {
        Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'My Task',
            'assigned_to' => $this->employee->id,
            'created_by' => $this->owner->id,
        ]);

        Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Not My Task',
            'assigned_to' => $this->owner->id,
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'My Task');
    }

    public function test_task_can_be_updated(): void
    {
        $task = Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Original',
            'assigned_to' => $this->owner->id,
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson('/api/tasks/'.$task->id, ['title' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('title', 'Updated');
    }

    public function test_task_can_be_deleted(): void
    {
        $task = Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'To Delete',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson('/api/tasks/'.$task->id)
            ->assertOk();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_task_filter_by_status(): void
    {
        Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Todo',
            'status' => 'todo',
            'created_by' => $this->owner->id,
        ]);

        Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Done',
            'status' => 'done',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/tasks?status=todo')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Todo');
    }
}
