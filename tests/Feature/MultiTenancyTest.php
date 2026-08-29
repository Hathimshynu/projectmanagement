<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_roles_excludes_owner(): void
    {
        Role::firstOrCreate(['name' => 'Owner'], ['description' => 'Full access']);
        Role::firstOrCreate(['name' => 'Admin'], ['description' => 'Manage users']);
        Role::firstOrCreate(['name' => 'Manager'], ['description' => 'Manage projects']);
        Role::firstOrCreate(['name' => 'Employee'], ['description' => 'View tasks']);

        $response = $this->getJson('/api/roles');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonMissing(['name' => 'Owner']);
    }

    public function test_list_all_companies(): void
    {
        $suffix = uniqid();
        Company::create(['name' => "Alpha Co {$suffix}", 'slug' => "alpha-co-{$suffix}", 'is_active' => true]);
        Company::create(['name' => "Beta Co {$suffix}", 'slug' => "beta-co-{$suffix}", 'is_active' => true]);
        Company::create(['name' => "Inactive Co {$suffix}", 'slug' => "inactive-co-{$suffix}", 'is_active' => false]);

        $response = $this->getJson('/api/companies/all');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertNotEmpty($data);
        $this->assertContains('Alpha Co '.$suffix, array_column($data, 'name'));
        $this->assertContains('Beta Co '.$suffix, array_column($data, 'name'));
        $this->assertNotContains('Inactive Co '.$suffix, array_column($data, 'name'));
    }

    public function test_owner_can_create_company(): void
    {
        $suffix = uniqid();
        $company = Company::create(['name' => 'Owner Co', 'slug' => "owner-co-{$suffix}"]);
        $role = Role::firstOrCreate(['name' => 'Owner']);
        $owner = User::factory()->create(['email' => "owner-create-{$suffix}@test.com"]);
        $company->users()->attach($owner->id, ['role_id' => $role->id]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/companies', [
                'name' => 'Second Company',
            ])
            ->assertCreated()
            ->assertJsonPath('company.name', 'Second Company')
            ->assertJsonPath('company.role', 'Owner');
    }

    public function test_non_owner_cannot_create_company(): void
    {
        $suffix = uniqid();
        $company = Company::create(['name' => 'Manager Co', 'slug' => "manager-co-{$suffix}"]);
        $role = Role::firstOrCreate(['name' => 'Manager']);
        $manager = User::factory()->create(['email' => "manager-create-{$suffix}@test.com"]);
        $company->users()->attach($manager->id, ['role_id' => $role->id]);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/companies', [
                'name' => 'Should Not Work',
            ])
            ->assertForbidden();
    }

    public function test_new_user_cannot_create_company(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/companies', [
                'name' => 'No Company',
            ])
            ->assertForbidden();
    }

    public function test_company_creation_auto_assigns_owner(): void
    {
        $suffix = uniqid();
        $company = Company::create(['name' => 'Owner Co', 'slug' => "owner-auto-{$suffix}"]);
        $role = Role::firstOrCreate(['name' => 'Owner']);
        $owner = User::factory()->create(['email' => "owner-auto-{$suffix}@test.com"]);
        $company->users()->attach($owner->id, ['role_id' => $role->id]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/companies', [
                'name' => 'Auto Owner Company',
            ])
            ->assertCreated();

        $newCompany = Company::where('name', 'Auto Owner Company')->first();
        $this->assertNotNull($newCompany);
        $this->assertTrue($owner->hasRole('Owner', $newCompany->id));
    }

    public function test_owner_sees_all_own_companies(): void
    {
        $suffix = uniqid();
        $company1 = Company::create(['name' => 'Company 1', 'slug' => "co1-{$suffix}"]);
        $company2 = Company::create(['name' => 'Company 2', 'slug' => "co2-{$suffix}"]);
        $role = Role::firstOrCreate(['name' => 'Owner']);
        $owner = User::factory()->create(['email' => "owner-multi-{$suffix}@test.com"]);

        $company1->users()->attach($owner->id, ['role_id' => $role->id]);
        $company2->users()->attach($owner->id, ['role_id' => $role->id]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonCount(2, 'user.companies');
    }
}
