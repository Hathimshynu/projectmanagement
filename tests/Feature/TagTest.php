<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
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
        $this->company = Company::create(['name' => 'Tag Co', 'slug' => "tag-co-{$suffix}"]);

        $roles = [];
        foreach (['Owner'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['email' => "owner-tag-{$suffix}@test.com"]);
        $this->company->users()->attach($this->owner->id, ['role_id' => $roles['Owner']->id]);

        $this->project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'Tag Test Project',
            'created_by' => $this->owner->id,
        ]);

        $this->task = Task::create([
            'company_id' => $this->company->id,
            'project_id' => $this->project->id,
            'title' => 'Tag Test Task',
            'created_by' => $this->owner->id,
        ]);
    }

    public function test_create_tag(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/tags', [
                'name' => 'Bug',
                'color' => '#ef4444',
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Bug')
            ->assertJsonPath('color', '#ef4444');
    }

    public function test_list_tags(): void
    {
        Tag::create([
            'company_id' => $this->company->id,
            'name' => 'Bug',
        ]);

        Tag::create([
            'company_id' => $this->company->id,
            'name' => 'Feature',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/tags')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_update_tag(): void
    {
        $tag = Tag::create([
            'company_id' => $this->company->id,
            'name' => 'Old Name',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/tags/{$tag->id}", [
                'name' => 'New Name',
            ])
            ->assertOk()
            ->assertJsonPath('name', 'New Name');
    }

    public function test_delete_tag(): void
    {
        $tag = Tag::create([
            'company_id' => $this->company->id,
            'name' => 'To Delete',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/tags/{$tag->id}")
            ->assertOk();

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }

    public function test_attach_tags_to_task(): void
    {
        $tag = Tag::create([
            'company_id' => $this->company->id,
            'name' => 'Priority',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/tasks/{$this->task->id}/tags", [
                'tag_ids' => [$tag->id],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'tags.tags');
    }

    public function test_detach_tags_from_task(): void
    {
        $tag = Tag::create([
            'company_id' => $this->company->id,
            'name' => 'To Remove',
        ]);

        $this->task->tags()->attach($tag->id);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/tasks/{$this->task->id}/tags", [
                'tag_ids' => [$tag->id],
            ])
            ->assertOk()
            ->assertJsonCount(0, 'tags.tags');
    }

    public function test_search_tags(): void
    {
        Tag::create(['company_id' => $this->company->id, 'name' => 'Bug']);
        Tag::create(['company_id' => $this->company->id, 'name' => 'Feature']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/tags?search=Bug')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bug');
    }
}
