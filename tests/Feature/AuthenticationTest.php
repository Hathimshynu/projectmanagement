<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_and_company_role_identity(): void
    {
        $role = Role::create(['name' => 'Manager']);
        $company = Company::create(['name' => 'Acme Studio', 'slug' => 'acme-studio']);
        $user = User::factory()->create(['email' => 'manager@example.com', 'password' => Hash::make('secret123')]);
        $company->users()->attach($user, ['role_id' => $role->id]);

        $response = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret123']);

        $response->assertOk()->assertJsonPath('user.companies.0.id', $company->id)->assertJsonPath('user.companies.0.role', 'Manager');
        $token = $response->json('token');
        $client = $this->withHeader('Authorization', 'Bearer '.$token);
        $client->getJson('/api/user')->assertOk()->assertJsonPath('user.email', $user->email)->assertJsonPath('user.companies.0.role', 'Manager');
        $client->postJson('/api/logout')->assertOk()->assertJson(['message' => 'Logged out']);
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        $this->app['auth']->forgetGuards();
        $client->getJson('/api/user')->assertUnauthorized();
    }

    public function test_owner_registration_creates_company(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Owner',
            'email' => 'new-owner-'.uniqid().'@test.com',
            'password' => 'password123',
            'company_name' => 'My New Company',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.companies.0.role', 'Owner')
            ->assertJsonPath('user.companies.0.name', 'My New Company');

        $user = User::where('email', $response->json('user.email'))->first();
        $this->assertTrue($user->hasRole('Owner', $user->companies()->first()->id));
    }

    public function test_non_owner_registration_joins_existing_company(): void
    {
        $company = Company::create(['name' => 'Existing Co', 'slug' => 'existing-co-'.uniqid()]);
        $role = Role::firstOrCreate(['name' => 'Manager']);

        $response = $this->postJson('/api/register', [
            'name' => 'New Manager',
            'email' => 'new-manager-'.uniqid().'@test.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'Manager',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.companies.0.role', 'Manager')
            ->assertJsonPath('user.companies.0.name', 'Existing Co');
    }

    public function test_registration_requires_company_name_or_company_id(): void
    {
        $this->postJson('/api/register', [
            'name' => 'No Company User',
            'email' => 'no-company-'.uniqid().'@test.com',
            'password' => 'password123',
        ])
            ->assertUnprocessable();
    }

    public function test_non_owner_registration_rejects_owner_role(): void
    {
        $company = Company::create(['name' => 'Reject Owner', 'slug' => 'reject-owner-'.uniqid()]);

        $this->postJson('/api/register', [
            'name' => 'Bad Actor',
            'email' => 'bad-actor-'.uniqid().'@test.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'Owner',
        ])
            ->assertUnprocessable();
    }
}
