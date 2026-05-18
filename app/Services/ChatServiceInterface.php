<?php

namespace App\Services;

interface ChatServiceInterface
{
    public function sendMessage(string $to, string $text, array $buttons = []): mixed;
    public function sendImage(string $to, string $url, ?string $caption = null): mixed;
    public function sendTemplate(string $to, string $templateId, array $params = [], string $lang = 'en'): mixed;
}
