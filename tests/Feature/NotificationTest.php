<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $this->company = Company::create(['name' => 'Notif Co', 'slug' => "notif-co-{$suffix}"]);

        $roles = [];
        foreach (['Owner'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['email' => "owner-notif-{$suffix}@test.com"]);
        $this->company->users()->attach($this->owner->id, ['role_id' => $roles['Owner']->id]);
    }

    private function createNotification(User $user, bool $read = false): DatabaseNotification
    {
        $notification = $user->notifications()->create([
            'id' => Str::uuid(),
            'type' => 'App\\Notifications\\TaskAssignedNotification',
            'data' => ['message' => 'Test notification'],
        ]);

        if ($read) {
            $notification->markAsRead();
        }

        return $notification;
    }

    public function test_list_notifications(): void
    {
        $this->createNotification($this->owner);
        $this->createNotification($this->owner);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_mark_notification_as_read(): void
    {
        $notification = $this->createNotification($this->owner);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/notifications/{$notification->id}/read")
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'read_at' => now()->toDateTimeString(),
        ]);
    }

    public function test_mark_all_notifications_as_read(): void
    {
        $this->createNotification($this->owner);
        $this->createNotification($this->owner);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson('/api/notifications/mark-all-read')
            ->assertOk();

        $this->assertEquals(0, $this->owner->unreadNotifications()->count());
    }

    public function test_get_unread_count(): void
    {
        $this->createNotification($this->owner, false);
        $this->createNotification($this->owner, false);
        $this->createNotification($this->owner, true);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 2);
    }

    public function test_delete_notification(): void
    {
        $notification = $this->createNotification($this->owner);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/notifications/{$notification->id}")
            ->assertOk();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }
}
