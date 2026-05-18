<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;

class InstagramProvider implements ChatServiceInterface
{
    public function __construct(protected Tenant $tenant) {}

    public function sendMessage(string $to, string $text, array $buttons = []): mixed
    {
        $config = $this->tenant->api_config;
        $accessToken = $config['access_token'] ?? null;
        if (!$accessToken) return null;

        $url = "https://graph.facebook.com/v21.0/me/messages";

        $payload = [
            'recipient' => ['id' => $to],
            'message' => ['text' => $text]
        ];

        if (!empty($buttons)) {
            $payload['message']['quick_replies'] = array_map(function ($btn) {
                return [
                    'content_type' => 'text',
                    'title' => mb_strimwidth($btn, 0, 20),
                    'payload' => $btn
                ];
            }, array_slice($buttons, 0, 13));
        }

        return Http::withToken($accessToken)->post($url, $payload)->json();
    }

    public function sendImage(string $to, string $url, ?string $caption = null): mixed
    {
        $config = $this->tenant->api_config;
        $accessToken = $config['access_token'] ?? null;
        if (!$accessToken) return null;

        $apiUrl = "https://graph.facebook.com/v21.0/me/messages";

        return Http::withToken($accessToken)->post($apiUrl, [
            'recipient' => ['id' => $to],
            'message' => [
                'attachment' => [
                    'type' => 'image',
                    'payload' => ['url' => $url, 'is_reusable' => true]
                ]
            ]
        ])->json();
    }

    public function sendTemplate(string $to, string $templateId, array $params = [], string $lang = 'en'): mixed
    {
        return $this->sendMessage($to, "Template: $templateId [" . $lang . "] " . implode(', ', $params));
    }
}
