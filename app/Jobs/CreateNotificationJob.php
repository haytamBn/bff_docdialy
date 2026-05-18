<?php

namespace App\Jobs;

use App\Models\Central\Notification;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CreateNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $notifications_data;

    public function __construct(array $notifications_data)
    {
        $this->notifications_data = $notifications_data;
    }

    public function handle(): void
    {
        foreach ($this->notifications_data as $notification_data) {
            $type = $notification_data['type'] ?? 'appointment';

            if (
                ($type === 'appointment' && empty($notification_data['central_appointment_id'])) ||
                ($type === 'message' && empty($notification_data['central_chat_room_id'])) ||
                ($type === 'push_notification' && (empty($notification_data['push_notifiable_id']) || empty($notification_data['push_notifiable_type'])))
            ) {
                Log::error('Invalid notification data: ', $notification_data);
                return;
            }
            try {
                Notification::create([
                    'central_appointment_id' => $notification_data['central_appointment_id'] ?? null,
                    'central_patient_id' => $notification_data['central_patient_id'] ?? null,
                    'central_chat_room_id' => $notification_data['central_chat_room_id'] ?? null,
                    'tenant_id' => $notification_data['tenant_id'] ?? null,
                    'type' => $type,
                    'title' => $notification_data['title'] ?? strtolower($type),
                    'content' => $notification_data['content'] ?? null,
                    'push_notifiable_id' => $notification_data['push_notifiable_id'] ?? null,
                    'push_notifiable_type' => $notification_data['push_notifiable_type'] ?? null,
                    'batch_uuid' => $notification_data['batch_uuid'] ?? null,
                    'lang' => $notification_data['lang'] ?? 'fr',
                ]);
                if (!empty($notification_data['push_notifiable_id']) && !empty($notification_data['push_notifiable_type']) && !empty($notification_data['fcm_token'])) {
                    $title = $notification_data['push_notification_title'] ?? 'Docdialy';
                    $body = $notification_data['content'] ?? '...';
                    $image = $notification_data['push_notification_image'] ?? null;
                    PushNotificationJob::dispatch(
                        $notification_data['fcm_token'],
                        $title,
                        $body,
                        $image
                    );
                }
            } catch (Exception $e) {
                Log::error('Failed to create notification: ' . $e->getMessage(), [
                    'notification_data' => $notification_data,
                    'error_trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }
}
