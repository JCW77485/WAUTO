<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;

class UnofficialProvider implements ChatServiceInterface
{
    public function __construct(protected Tenant $tenant) {}

    public function sendMessage(string $to, string $text, array $buttons = []): mixed
    {
        $config = $this->tenant->api_config;
        $url = $config['webhook_url'] ?? '';

        if (empty($url)) return null;

        return Http::post($url, [
            'instance_id' => $config['instance_id'] ?? null,
            'to' => $to,
            'message' => $text,
            'buttons' => $buttons,
            'type' => 'text'
        ])->json();
    }

    public function sendImage(string $to, string $url, ?string $caption = null): mixed
    {
        $config = $this->tenant->api_config;
        $apiUrl = $config['webhook_url'] ?? '';

        if (empty($apiUrl)) return null;

        return Http::post($apiUrl, [
            'instance_id' => $config['instance_id'] ?? null,
            'to' => $to,
            'image' => $url,
            'caption' => $caption,
            'type' => 'image'
        ])->json();
    }

    public function sendTemplate(string $to, string $templateId, array $params = [], string $lang = 'en'): mixed
    {
        return $this->sendMessage($to, "Template: $templateId [" . $lang . "] " . implode(', ', $params));
    }
}
