<?php

namespace Tests\Feature;

use App\Models\HubNotification;
use App\Models\HubNotificationRecipient;
use App\Models\User;
use App\Services\EnqueueHubNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class HubNotificationDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatch_is_atomic_and_leaves_undue_notifications_pending(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $due = $this->notification($user);
        $future = $this->notification($user, ['scheduled_at' => now()->addHour()]);
        $expired = $this->notification($user, ['expires_at' => now()]);

        DB::beginTransaction();
        $this->assertSame(1, app(EnqueueHubNotifications::class)->dispatch());
        $this->assertDatabaseCount('jobs', 1);
        DB::rollBack();

        $this->assertSame('pending', $due->fresh()->push_status);
        $this->assertDatabaseCount('jobs', 0);

        $this->assertSame(1, app(EnqueueHubNotifications::class)->dispatch());
        $this->assertSame(0, app(EnqueueHubNotifications::class)->dispatch());
        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame('queued', $due->fresh()->push_status);
        $this->assertSame('pending', $future->fresh()->push_status);
        $this->assertSame('skipped', $expired->fresh()->push_status);
    }

    public function test_a_queue_write_failure_keeps_the_recipient_pending_for_recovery(): void
    {
        $recipient = $this->notification(User::factory()->create());
        $blockJobs = true;

        DB::connection()->beforeExecuting(function (string $query) use (&$blockJobs) {
            if ($blockJobs && str_starts_with(strtolower($query), 'insert into') && str_contains($query, 'jobs')) {
                throw new RuntimeException('Écriture jobs indisponible');
            }
        });

        try {
            app(EnqueueHubNotifications::class)->dispatch();
            $this->fail('La mise en file doit propager le défaut SQL.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Écriture jobs indisponible', $exception->getMessage());
        } finally {
            $blockJobs = false;
        }

        $this->assertSame('pending', $recipient->fresh()->push_status);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(1, app(EnqueueHubNotifications::class)->dispatch());
        $this->assertSame('queued', $recipient->fresh()->push_status);
    }

    public function test_only_visible_notifications_of_the_current_user_can_be_read(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $visible = $this->notification($user);
        $future = $this->notification($user, ['scheduled_at' => now()->addHour()]);
        $expired = $this->notification($user, ['expires_at' => now()]);
        $other = $this->notification(User::factory()->create());

        Sanctum::actingAs($user);

        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(1, 'data.data');
        $this->getJson('/api/notifications/unread-count')->assertOk()->assertJsonPath('unread_count', 1);
        $this->patchJson("/api/notifications/{$future->id}/read")->assertNotFound();
        $this->getJson("/api/notifications/{$expired->id}")->assertNotFound();
        $this->getJson("/api/notifications/{$other->id}")->assertNotFound();
        $this->patchJson('/api/notifications/read-all')->assertOk()->assertJsonPath('updated_count', 1);
        $this->assertNotNull($visible->fresh()->read_at);
        $this->assertNull($future->fresh()->read_at);
        $this->assertNull($expired->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);
    }

    private function notification(User $user, array $attributes = []): HubNotificationRecipient
    {
        return HubNotification::create([
            'title' => 'Notification de test',
            'body' => 'Contenu de test',
            'category' => 'general',
            'audience_type' => 'individual',
            ...$attributes,
        ])->recipients()->create(['user_id' => $user->id, 'push_status' => 'pending']);
    }
}
