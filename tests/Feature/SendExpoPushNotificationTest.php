<?php

namespace Tests\Feature;

use App\Jobs\SendExpoPushNotification;
use App\Models\DeviceToken;
use App\Models\HubNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SendExpoPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('notificationData')]
    public function test_expo_receives_a_json_object_with_the_recipient_id(?array $data): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::response([
                'data' => [['status' => 'ok', 'id' => 'test-ticket']],
            ]),
        ]);

        $user = User::create([
            'email' => 'push@example.test',
            'password' => 'test-password',
            'role' => 'student',
            'is_active' => true,
        ]);
        $device = DeviceToken::create([
            'user_id' => $user->id,
            'expo_push_token' => 'ExponentPushToken[test-device]',
            'platform' => 'android',
            'is_active' => true,
        ]);
        $notification = HubNotification::create([
            'title' => 'Test push',
            'body' => 'Test de réception sur Android',
            'category' => 'general',
            'audience_type' => 'individual',
            'data' => $data,
        ]);
        $recipient = $notification->recipients()->create([
            'user_id' => $user->id,
            'push_status' => 'queued',
        ]);

        $job = new SendExpoPushNotification($recipient->id);
        $job->handle();
        $job->handle();

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($device, $notification, $recipient, $data): bool {
            $messages = json_decode($request->body(), flags: JSON_THROW_ON_ERROR);
            $this->assertIsArray($messages);
            $this->assertCount(1, $messages);
            $message = $messages[0];

            $this->assertSame($device->expo_push_token, $message->to);
            $this->assertSame($notification->title, $message->title);
            $this->assertSame($notification->body, $message->body);
            $this->assertSame('default', $message->channelId);
            $this->assertIsObject($message->data);
            $this->assertSame([
                ...($data ?? []),
                'recipient_id' => $recipient->id,
            ], (array) $message->data);

            return true;
        });

        $this->assertSame('sent', $recipient->refresh()->push_status);
        $this->assertNotNull($recipient->push_sent_at);
    }

    public function test_retry_resumes_after_a_partially_accepted_batch(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::sequence()
                ->push(['data' => array_fill(0, 100, ['status' => 'ok'])])
                ->pushStatus(503)
                ->push(['data' => [['status' => 'ok']]]),
        ]);

        $user = User::factory()->create();
        DeviceToken::insert(array_map(fn (int $number) => [
            'user_id' => $user->id,
            'expo_push_token' => "ExponentPushToken[test-device-{$number}]",
            'platform' => 'android',
            'is_active' => true,
        ], range(1, 101)));
        $notification = HubNotification::create([
            'title' => 'Test de reprise',
            'body' => 'Contenu de test',
            'category' => 'general',
            'audience_type' => 'individual',
        ]);
        $recipient = $notification->recipients()->create(['user_id' => $user->id, 'push_status' => 'queued']);
        $job = new SendExpoPushNotification($recipient->id);

        try {
            $job->handle();
            $this->fail('L’erreur temporaire Expo doit déclencher un retry.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('503', $exception->getMessage());
        }

        $this->assertCount(100, $recipient->refresh()->push_accepted_device_ids);
        $job->handle();

        Http::assertSentCount(3);
        [$failedRequest] = Http::recorded()->get(1);
        [$retriedRequest] = Http::recorded()->get(2);
        $this->assertCount(1, $retriedRequest->data());
        $this->assertSame($failedRequest->body(), $retriedRequest->body());
        $this->assertSame('sent', $recipient->refresh()->push_status);
    }

    public static function notificationData(): array
    {
        return [
            'absent' => [null],
            'vide' => [[]],
            'avec métadonnées' => [['screen' => 'news', 'recipient_id' => 999]],
        ];
    }
}
