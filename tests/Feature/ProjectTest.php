<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $manager;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $this->company = Company::create(['name' => 'Test Co', 'slug' => "test-co-{$suffix}"]);

        $roles = [];
        foreach (['Owner', 'Manager', 'Employee'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['email' => "owner-proj-{$suffix}@test.com"]);
        $this->manager = User::factory()->create(['email' => "manager-proj-{$suffix}@test.com"]);
        $this->employee = User::factory()->create(['email' => "emp-proj-{$suffix}@test.com"]);

        $this->company->users()->attach($this->owner->id, ['role_id' => $roles['Owner']->id]);
        $this->company->users()->attach($this->manager->id, ['role_id' => $roles['Manager']->id]);
        $this->company->users()->attach($this->employee->id, ['role_id' => $roles['Employee']->id]);
    }

    public function test_owner_can_list_projects(): void
    {
        Project::create([
            'company_id' => $this->company->id,
            'name' => 'Project A',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_manager_can_create_project(): void
    {
        $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/projects', [
                'name' => 'New Project',
                'description' => 'A test project',
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'New Project');
    }

    public function test_employee_cannot_create_project(): void
    {
        $this->actingAs($this->employee, 'sanctum')
            ->postJson('/api/projects', ['name' => 'Blocked'])
            ->assertForbidden();
    }

    public function test_project_can_be_updated(): void
    {
        $project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'Original',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson('/api/projects/'.$project->id, ['name' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('name', 'Updated');
    }

    public function test_project_can_be_deleted(): void
    {
        $project = Project::create([
            'company_id' => $this->company->id,
            'name' => 'To Delete',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson('/api/projects/'.$project->id)
            ->assertOk();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_project_search_works(): void
    {
        Project::create([
            'company_id' => $this->company->id,
            'name' => 'Alpha Project',
            'created_by' => $this->owner->id,
        ]);

        Project::create([
            'company_id' => $this->company->id,
            'name' => 'Beta Project',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/projects?search=alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Alpha Project');
    }
}
