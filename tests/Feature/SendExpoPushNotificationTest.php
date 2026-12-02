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

        (new SendExpoPushNotification($recipient->id))->handle();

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

    public static function notificationData(): array
    {
        return [
            'absent' => [null],
            'vide' => [[]],
            'avec métadonnées' => [['screen' => 'news', 'recipient_id' => 999]],
        ];
    }
}
