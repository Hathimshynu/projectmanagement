<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $employee;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $this->company = Company::create(['name' => 'Report Co', 'slug' => "report-co-{$suffix}"]);

        $roles = [];
        foreach (['Owner', 'Employee'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['email' => "owner-report-{$suffix}@test.com"]);
        $this->employee = User::factory()->create(['email' => "emp-report-{$suffix}@test.com"]);

        $this->company->users()->attach($this->owner->id, ['role_id' => $roles['Owner']->id]);
        $this->company->users()->attach($this->employee->id, ['role_id' => $roles['Employee']->id]);

        $this->project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'Report Project',
            'created_by' => $this->owner->id,
            'status' => 'active',
        ]);

        $this->task = Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Report Task',
            'status' => 'done',
            'created_by' => $this->owner->id,
        ]);
    }

    public function test_project_report(): void
    {
        TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'started_at' => now()->subHours(2),
            'ended_at' => now()->subHour(),
            'duration_minutes' => 60,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/reports/project/{$this->project->id}")
            ->assertOk()
            ->assertJsonStructure([
                'project' => ['id', 'name', 'status'],
                'tasks' => ['total', 'completed', 'completion_rate'],
                'time' => ['total_minutes', 'total_entries', 'contributors'],
            ]);
    }

    public function test_time_summary_report(): void
    {
        TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'started_at' => now()->subDays(5),
            'ended_at' => now()->subDays(5)->addHours(1),
            'duration_minutes' => 60,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/reports/time-summary?from='.now()->subDays(10)->toDateString())
            ->assertOk()
            ->assertJsonStructure([
                'period' => ['from', 'to'],
                'summary' => ['total_minutes', 'total_entries', 'active_users'],
                'by_user',
                'by_project',
                'daily_breakdown',
            ]);
    }

    public function test_user_workload_report(): void
    {
        Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'My Task',
            'assigned_to' => $this->employee->id,
            'status' => 'todo',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->getJson('/api/reports/user-workload')
            ->assertOk()
            ->assertJsonStructure([
                'tasks' => ['total', 'todo', 'in_progress', 'completed'],
                'time' => ['total_minutes', 'this_week_minutes', 'today_minutes'],
                'priority_breakdown',
                'upcoming_deadlines',
            ]);
    }

    public function test_user_workload_for_other_user(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/reports/user-workload/{$this->employee->id}")
            ->assertOk()
            ->assertJsonPath('user_id', $this->employee->id);
    }
}
