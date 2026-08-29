<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCommentTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $this->company = Company::create(['name' => 'Comment Co', 'slug' => "comment-co-{$suffix}"]);
        $role = Role::firstOrCreate(['name' => 'Owner']);
        $this->owner = User::factory()->create(['email' => "owner-comment-{$suffix}@test.com"]);
        $this->company->users()->attach($this->owner->id, ['role_id' => $role->id]);

        $project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'Project',
            'created_by' => $this->owner->id,
        ]);

        $this->task = Task::create([
            'company_id' => $this->company->id,
            'project_id' => $project->id,
            'title' => 'Task',
            'created_by' => $this->owner->id,
        ]);
    }

    public function test_can_list_comments(): void
    {
        TaskComment::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'body' => 'Test comment',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/tasks/{$this->task->id}/comments")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_can_create_comment(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/tasks/{$this->task->id}/comments", [
                'body' => 'New comment',
            ])
            ->assertCreated()
            ->assertJsonPath('body', 'New comment');
    }

    public function test_can_delete_own_comment(): void
    {
        $comment = TaskComment::create([
            'company_id' => $this->company->id,
            'task_id' => $this->task->id,
            'user_id' => $this->owner->id,
            'body' => 'Delete me',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/tasks/{$this->task->id}/comments/{$comment->id}")
            ->assertOk();

        $this->assertDatabaseMissing('task_comments', ['id' => $comment->id]);
    }
}
