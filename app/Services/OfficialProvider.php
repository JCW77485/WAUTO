<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;

class OfficialProvider implements ChatServiceInterface
{
    public function __construct(protected Tenant $tenant) {}

    public function sendMessage(string $to, string $text, array $buttons = []): mixed
    {
        $config = $this->tenant->api_config;
        $version = $config['graph_api_version'] ?? 'v21.0';
        $url = "https://graph.facebook.com/{$version}/{$config['phone_number_id']}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
        ];

        if (empty($buttons)) {
            $payload['type'] = 'text';
            $payload['text'] = ['body' => $text];
        } else {
            $payload['type'] = 'interactive';
            $payload['interactive'] = [
                'type' => 'button',
                'body' => ['text' => $text],
                'action' => [
                    'buttons' => array_map(function ($btn) {
                        return [
                            'type' => 'reply',
                            'reply' => [
                                'id' => $btn,
                                'title' => mb_strimwidth($btn, 0, 20),
                            ]
                        ];
                    }, array_slice($buttons, 0, 3))
                ]
            ];
        }

        return Http::withToken($config['access_token'])->post($url, $payload)->json();
    }

    public function sendImage(string $to, string $url, ?string $caption = null): mixed
    {
        $config = $this->tenant->api_config;
        $version = $config['graph_api_version'] ?? 'v21.0';
        $apiUrl = "https://graph.facebook.com/{$version}/{$config['phone_number_id']}/messages";

        return Http::withToken($config['access_token'])->post($apiUrl, [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'image',
            'image' => [
                'link' => $url,
                'caption' => $caption
            ]
        ])->json();
    }

    public function sendTemplate(string $to, string $templateId, array $params = [], string $lang = 'en'): mixed
    {
        $config = $this->tenant->api_config;
        $version = $config['graph_api_version'] ?? 'v21.0';
        $url = "https://graph.facebook.com/{$version}/{$config['phone_number_id']}/messages";

        $langMap = [
            'en' => 'en_US',
            'ms' => 'ms',
            'zh' => 'zh_CN'
        ];

        return Http::withToken($config['access_token'])->post($url, [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $templateId,
                'language' => ['code' => $langMap[$lang] ?? 'en_US'],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => array_map(fn($p) => ['type' => 'text', 'text' => $p], $params)
                    ]
                ]
            ]
        ])->json();
    }
}
