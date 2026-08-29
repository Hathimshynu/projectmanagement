<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $company = Company::create(['name' => 'Profile Co', 'slug' => "profile-co-{$suffix}"]);
        $role = Role::firstOrCreate(['name' => 'Owner']);
        $this->user = User::factory()->create([
            'email' => "profile-{$suffix}@test.com",
            'password' => Hash::make('current-password'),
        ]);
        $company->users()->attach($this->user->id, ['role_id' => $role->id]);
    }

    public function test_can_view_profile(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.email', $this->user->email);
    }

    public function test_can_update_profile(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->putJson('/api/profile', ['name' => 'Updated Name'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Updated Name');
    }

    public function test_can_update_password(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->putJson('/api/profile/password', [
                'current_password' => 'current-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Password updated successfully.');
    }

    public function test_wrong_current_password_returns_error(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->putJson('/api/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertStatus(422);
    }
}
