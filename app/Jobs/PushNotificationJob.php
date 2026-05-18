<?php

namespace App\Jobs;

use Google\Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class PushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $fcm_token;
    private $title;
    private $body;
    private $image;

    public function __construct(string $fcm_token, string $title, string $body, ?string $image = null)
    {
        $this->fcm_token = $fcm_token;
        $this->title = $title;
        $this->body = $body;
        $this->image = $image;
    }

    public function handle(): void
    {
        $this->sendPushNotification($this->fcm_token, $this->title, $this->body, $this->image);
    }

    /**
     * this function to send push notification to one device (HTTP v1)
     * @throws Exception
     */
    public function sendPushNotification(string $fcm_token, string $title, string $body, ?string $image = null): void
    {
        $FCM_AUTH_URL = config('app.fcm_auth_url');
        $FCM_API_URL = config('app.fcm_api_url');
        if (!$FCM_AUTH_URL || !$FCM_API_URL) {
            \Log::error('FCM_AUTH_URL or FCM_API_URL url_not_found');
        }

        $currentTenant = tenant();
        if ($currentTenant) {
            tenancy()->end();
        }

        if (!Storage::disk('local')->exists('fcm_docdialy.json')) {
            \Log::error('file_not_found fcm_docdialy.json');
        }

        $credentials_file_path = Storage::disk('local')->path('fcm_docdialy.json');

        if ($currentTenant) {
            tenancy()->initialize($currentTenant);
        }

        $client = new \Google_Client();
        $client->setAuthConfig($credentials_file_path);
        $client->addScope($FCM_AUTH_URL);
        // $client->refreshTokenWithAssertion(); this one is deprecated if an error occurred uncomment this and comment the next line
        $client->fetchAccessTokenWithAssertion();
        $token = $client->getAccessToken();
        $access_token = $token['access_token'];

        $headers = [
            'Authorization' => 'Bearer ' . $access_token,
            'Content-Type' => 'application/json',
        ];

        $notification_body = [
            'title' => $title,
            'body' => $body,
        ];

        // if we want push notification with data (problem two push notifications sent one default the phone behavior second custom our behavior)
        // no solution found for the moment 19/12/2024
        $data_body = [
            'extra_data' => $image,
        ];

        $data['notification'] = $notification_body;
        // $data['data'] = $data_body;

        $data['apns'] = [
            // 'headers' => [
            //     'apns-priority' => '10',
            //     'apns-push-type' => 'alert',
            // ],
            'payload' => [
                'aps' => [
                    'content-available' => 1,
                    'mutable-content' => 1,
                ],
            ],
            'fcm_options' => [
                'image' => $image,
            ],
        ];

        $data['android'] = [
            'priority' => 'high',
            'notification' => [
                'image' => $image,
            ],
        ];

        $data['token'] = $fcm_token;

        $payload['message'] = $data;
        $payload = json_encode($payload);

        $http_client = new Client([
            'verify' => false,
        ]);

        try {
            $response = $http_client->post($FCM_API_URL, [
                'headers' => $headers,
                'body' => $payload,
            ]);

            \Log::info('Job completed successfully: ' . $response->getBody()->getContents());
            \Log::info('Job completed successfully (code): ' . $response->getStatusCode());

        } catch (RequestException $e) {
            \Log::error('Job failed: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $response = $e->getResponse();

                \Log::error('Job failed code: ' . $response->getStatusCode());
                \Log::error('Job failed data: ' . $response->getBody()->getContents());
            }
        }
    }
}
