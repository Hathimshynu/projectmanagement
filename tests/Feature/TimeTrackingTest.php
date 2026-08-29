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

class TimeTrackingTest extends TestCase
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
        $this->company = Company::create(['name' => 'Time Co', 'slug' => "time-co-{$suffix}"]);

        $roles = [];
        foreach (['Owner', 'Employee'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['email' => "owner-time-{$suffix}@test.com"]);
        $this->employee = User::factory()->create(['email' => "emp-time-{$suffix}@test.com"]);

        $this->company->users()->attach($this->owner->id, ['role_id' => $roles['Owner']->id]);
        $this->company->users()->attach($this->employee->id, ['role_id' => $roles['Employee']->id]);

        $this->project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'Time Test Project',
            'created_by' => $this->owner->id,
        ]);

        $this->task = Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Time Test Task',
            'created_by' => $this->owner->id,
            'assigned_to' => $this->employee->id,
        ]);
    }

    public function test_start_timer(): void
    {
        $this->actingAs($this->employee, 'sanctum')
            ->postJson("/api/tasks/{$this->task->id}/time-logs", [
                'description' => 'Working on the feature',
            ])
            ->assertCreated()
            ->assertJsonPath('description', 'Working on the feature')
            ->assertJsonPath('user_id', $this->employee->id);
    }

    public function test_start_timer_auto_stops_previous(): void
    {
        $runningTimer = TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'started_at' => now()->subHour(),
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->postJson("/api/tasks/{$this->task->id}/time-logs", [
                'description' => 'New timer',
            ])
            ->assertCreated();

        $runningTimer->refresh();
        $this->assertNotNull($runningTimer->ended_at);
        $this->assertGreaterThan(0, $runningTimer->duration_minutes);
    }

    public function test_stop_timer(): void
    {
        $timeLog = TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'started_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->putJson("/api/time-logs/{$timeLog->id}/stop")
            ->assertOk()
            ->assertJsonPath('duration_minutes', 30);
    }

    public function test_cannot_stop_others_timer(): void
    {
        $timeLog = TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'started_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->putJson("/api/time-logs/{$timeLog->id}/stop")
            ->assertForbidden();
    }

    public function test_list_time_logs_for_task(): void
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
            ->getJson("/api/tasks/{$this->task->id}/time-logs")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_get_running_timer(): void
    {
        $running = TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'started_at' => now()->subMinutes(15),
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->getJson('/api/time-logs/running')
            ->assertOk()
            ->assertJsonPath('running.id', $running->id);
    }

    public function test_update_time_log(): void
    {
        $timeLog = TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'started_at' => now()->subHours(2),
            'ended_at' => now()->subHour(),
            'duration_minutes' => 60,
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->putJson("/api/time-logs/{$timeLog->id}", [
                'description' => 'Updated description',
            ])
            ->assertOk()
            ->assertJsonPath('description', 'Updated description');
    }

    public function test_delete_stopped_time_log(): void
    {
        $timeLog = TimeLog::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'started_at' => now()->subHours(2),
            'ended_at' => now()->subHour(),
            'duration_minutes' => 60,
        ]);

        $this->actingAs($this->employee, 'sanctum')
            ->deleteJson("/api/time-logs/{$timeLog->id}")
            ->assertOk();

        $this->assertDatabaseMissing('time_logs', ['id' => $timeLog->id]);
    }
}
