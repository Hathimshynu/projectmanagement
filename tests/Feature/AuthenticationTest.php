<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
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
}