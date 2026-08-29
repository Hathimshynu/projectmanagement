<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_users_but_employee_cannot(): void
    {
        $company = Company::create([
            'name' => 'Test Co A',
            'slug' => 'test-co-a-'.uniqid(),
        ]);
        $admin = $this->userInCompany($company, 'Admin', 'admin-perm-a@example.com');
        $employee = $this->userInCompany($company, 'Employee', 'emp-perm-a@example.com');
        $this->userInCompany($company, 'Manager', 'mgr-perm-a@example.com');
        $owner = $this->userInCompany($company, 'Owner', 'owner-perm-a@example.com');

        $this->actingAs($admin, 'sanctum')->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'Employee');

        $this->actingAs($owner, 'sanctum')->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->actingAs($employee, 'sanctum')->getJson('/api/users')->assertForbidden();
    }

    public function test_employee_only_sees_assigned_tasks(): void
    {
        $company = Company::create([
            'name' => 'Test Co B',
            'slug' => 'test-co-b-'.uniqid(),
        ]);
        $employee = $this->userInCompany($company, 'Employee', 'emp-perm-b@example.com');
        $other = $this->userInCompany($company, 'Employee', 'other-perm-b@example.com');
        $project = Project::create([
            'company_id' => $company->id,
            'name' => 'Internal',
            'created_by' => $employee->id,
        ]);
        Task::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'title' => 'Assigned',
            'assigned_to' => $employee->id,
            'created_by' => $employee->id,
        ]);
        Task::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'title' => 'Other',
            'assigned_to' => $other->id,
            'created_by' => $employee->id,
        ]);

        $this->actingAs($employee, 'sanctum')->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Assigned');
    }

    public function test_only_owner_can_update_company_settings(): void
    {
        $company = Company::create([
            'name' => 'Test Co C',
            'slug' => 'test-co-c-'.uniqid(),
        ]);
        $owner = $this->userInCompany($company, 'Owner', 'owner-perm-c@example.com');
        $employee = $this->userInCompany($company, 'Employee', 'emp-perm-c@example.com');

        $this->actingAs($employee, 'sanctum')
            ->putJson('/api/company', ['name' => 'Blocked'])
            ->assertForbidden();

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/company', ['name' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('company.name', 'Updated');
    }

    private function userInCompany(Company $company, string $roleName, string $email): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create(['email' => $email]);
        $company->users()->attach($user, ['role_id' => $role->id]);

        return $user;
    }
}
