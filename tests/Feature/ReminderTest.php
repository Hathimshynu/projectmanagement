<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Reminder;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $this->company = Company::create(['name' => 'Rem Co', 'slug' => "rem-co-{$suffix}"]);

        $roles = [];
        foreach (['Owner'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['email' => "owner-rem-{$suffix}@test.com"]);
        $this->company->users()->attach($this->owner->id, ['role_id' => $roles['Owner']->id]);

        $this->project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'Reminder Project',
            'created_by' => $this->owner->id,
        ]);

        $this->task = Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Reminder Task',
            'created_by' => $this->owner->id,
            'due_date' => now()->addDays(7),
        ]);
    }

    public function test_create_reminder(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/tasks/{$this->task->id}/reminders", [
                'remind_at' => now()->addDays(1)->toIso8601String(),
                'message' => 'Review this task',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Review this task');
    }

    public function test_list_reminders_for_task(): void
    {
        Reminder::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'remind_at' => now()->addDays(1),
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/tasks/{$this->task->id}/reminders")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_update_reminder(): void
    {
        $reminder = Reminder::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'remind_at' => now()->addDays(1),
            'message' => 'Old message',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/tasks/{$this->task->id}/reminders/{$reminder->id}", [
                'message' => 'Updated message',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Updated message');
    }

    public function test_delete_reminder(): void
    {
        $reminder = Reminder::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'remind_at' => now()->addDays(1),
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/tasks/{$this->task->id}/reminders/{$reminder->id}")
            ->assertOk();

        $this->assertDatabaseMissing('reminders', ['id' => $reminder->id]);
    }

    public function test_list_upcoming_reminders(): void
    {
        Reminder::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'remind_at' => now()->addDays(1),
        ]);

        // Past reminder (already sent)
        Reminder::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'remind_at' => now()->subDay(),
            'is_sent' => true,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/reminders/upcoming')
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_cannot_create_reminder_in_past(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/tasks/{$this->task->id}/reminders", [
                'remind_at' => now()->subDay()->toIso8601String(),
            ])
            ->assertUnprocessable();
    }
}
