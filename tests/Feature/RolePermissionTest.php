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
        $company = Company::create(['name' => 'Acme', 'slug' => 'acme']);
        $admin = $this->userInCompany($company, 'Admin');
        $employee = $this->userInCompany($company, 'Employee');
        $this->userInCompany($company, 'Manager', 'manager@example.com');
        $owner = $this->userInCompany($company, 'Owner', 'owner@example.com');

        $this->actingAs($admin, 'sanctum')->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'Employee');
        $this->actingAs($owner, 'sanctum')->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonMissing(['role' => 'Owner']);
        $this->actingAs($employee, 'sanctum')->getJson('/api/users')->assertForbidden();
    }

    public function test_employee_only_sees_assigned_tasks(): void
    {
        $company = Company::create(['name' => 'Acme', 'slug' => 'acme']);
        $employee = $this->userInCompany($company, 'Employee');
        $other = $this->userInCompany($company, 'Employee', 'other@example.com');
        $project = Project::create(['company_id' => $company->id, 'name' => 'Internal', 'created_by' => $employee->id]);
        Task::create(['company_id' => $company->id, 'project_id' => $project->id, 'title' => 'Assigned', 'assigned_to' => $employee->id, 'created_by' => $employee->id]);
        Task::create(['company_id' => $company->id, 'project_id' => $project->id, 'title' => 'Other', 'assigned_to' => $other->id, 'created_by' => $employee->id]);

        $this->actingAs($employee, 'sanctum')->getJson('/api/tasks')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Assigned');
    }

    public function test_only_owner_can_update_company_settings(): void
    {
        $company = Company::create(['name' => 'Acme', 'slug' => 'acme']);
        $owner = $this->userInCompany($company, 'Owner', 'owner@acme.test');
        $employee = $this->userInCompany($company, 'Employee', 'employee@acme.test');

        $this->actingAs($employee, 'sanctum')->putJson('/api/company', ['name' => 'Blocked'])->assertForbidden();
        $this->actingAs($owner, 'sanctum')->putJson('/api/company', ['name' => 'Updated'])->assertOk()->assertJsonPath('name', 'Updated');
    }

    private function userInCompany(Company $company, string $roleName, string $email = null): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create(['email' => $email ?: strtolower($roleName).'@example.com']);
        $company->users()->attach($user, ['role_id' => $role->id]);
        return $user;
    }
}
