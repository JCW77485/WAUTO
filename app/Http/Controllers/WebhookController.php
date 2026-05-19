<?php

namespace App\Http\Controllers;

use App\Models\BotFlow;
use App\Models\Customer;
use App\Models\Tenant;
use App\Services\MessageFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function handleInbound(Request $request, string $platform, string $tenant_slug)
    {
        $tenant = Tenant::where('slug', $tenant_slug)->firstOrFail();
        $payload = $request->all();

        // 1. Normalize Payload
        $normalized = $this->normalizePayload($payload, $platform);
        if (!$normalized) return response()->json(['status' => 'ignored']);

        $senderId = $normalized['sender_id'];
        $messageText = $normalized['text'];

        // 2. Get/Create Customer
        $customer = Customer::firstOrCreate(
            ['tenant_id' => $tenant->id, 'sender_id' => $senderId, 'platform' => $platform]
        );

        $chat = MessageFactory::make($tenant, $platform);

        // 3. Language Lock Check
        if (is_null($customer->preferred_lang)) {
            $langMap = [
                'english' => 'en', 'en' => 'en', '1' => 'en',
                'bahasa melayu' => 'ms', 'bahasa malaysia' => 'ms', 'ms' => 'ms', '2' => 'ms',
                '中文' => 'zh', 'zh' => 'zh', '3' => 'zh'
            ];

            $input = strtolower(trim($messageText));
            if (isset($langMap[$input])) {
                $customer->update(['preferred_lang' => $langMap[$input]]);
                return $this->sendMenu($customer, $tenant, $chat, 'welcome');
            }

            // For buttons/quick replies, we check exact title match too
            foreach (['English' => 'en', 'Bahasa Melayu' => 'ms', '中文' => 'zh'] as $label => $code) {
                if (strtolower($input) === strtolower($label)) {
                    $customer->update(['preferred_lang' => $code]);
                    return $this->sendMenu($customer, $tenant, $chat, 'welcome');
                }
            }

            $chat->sendMessage($senderId, "Please select language / Sila pilih bahasa / 请选择语言:", [
                "English", "Bahasa Melayu", "中文"
            ]);
            return response()->json(['status' => 'lang_lock']);
        }

        // 4. Match Trigger Key
        $lang = $customer->preferred_lang;
        $trigger = trim($messageText);

        // First, exact match on trigger_key
        $flow = BotFlow::where('tenant_id', $tenant->id)
            ->where('trigger_key', $trigger)
            ->first();

        // If not found, check button options (considering the 20-char limit)
        if (!$flow) {
            $flows = BotFlow::where('tenant_id', $tenant->id)->get();
            foreach ($flows as $f) {
                $options = $f->options[$lang] ?? [];
                foreach ($options as $opt) {
                    $trimmedOpt = mb_strimwidth($opt, 0, 20);
                    if (strtolower($trigger) === strtolower(trim($opt)) || strtolower($trigger) === strtolower(trim($trimmedOpt))) {
                        $flow = $f;
                        break 2;
                    }
                }
            }
        }

        if ($flow) {
            $customer->update(['last_trigger_key' => $flow->trigger_key]);
            return $this->sendFlow($customer, $chat, $flow);
        }

        // 5. Fallback Logic
        $lastFlow = BotFlow::where('tenant_id', $tenant->id)
            ->where('trigger_key', $customer->last_trigger_key)
            ->first() ?? BotFlow::where('tenant_id', $tenant->id)->where('is_root_menu', true)->first();

        $fallbackText = "Sorry, I didn't understand.";
        if ($lastFlow && isset($lastFlow->content[$lang]['fallback'])) {
            $fallbackText = $lastFlow->content[$lang]['fallback'];
        }

        $chat->sendMessage($senderId, $fallbackText);
        if ($lastFlow) {
            $this->sendFlow($customer, $chat, $lastFlow);
        }

        return response()->json(['status' => 'fallback']);
    }

    protected function normalizePayload(array $payload, string $platform): ?array
    {
        if ($platform === 'WA') {
            if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0])) {
                $msg = $payload['entry'][0]['changes'][0]['value']['messages'][0];
                $text = $msg['text']['body'] ?? $msg['button']['text'] ?? $msg['interactive']['button_reply']['title'] ?? '';
                return ['sender_id' => $msg['from'], 'text' => $text];
            }
            if (isset($payload['from'], $payload['text'])) {
                return ['sender_id' => $payload['from'], 'text' => $payload['text']];
            }
        }

        if ($platform === 'FB' || $platform === 'IG') {
            if (isset($payload['entry'][0]['messaging'][0])) {
                $messaging = $payload['entry'][0]['messaging'][0];
                $text = $messaging['message']['text'] ?? $messaging['postback']['title'] ?? $messaging['message']['quick_reply']['payload'] ?? '';
                return ['sender_id' => $messaging['sender']['id'], 'text' => $text];
            }
        }

        return null;
    }

    protected function sendMenu($customer, $tenant, $chat, $key)
    {
        $flow = BotFlow::where('tenant_id', $tenant->id)->where('trigger_key', $key)->first();
        if ($flow) {
            return $this->sendFlow($customer, $chat, $flow);
        }
        return response()->json(['status' => 'menu_not_found']);
    }

    protected function sendFlow($customer, $chat, $flow)
    {
        $lang = $customer->preferred_lang;
        $text = $flow->content[$lang]['text'] ?? '';
        $options = $flow->options[$lang] ?? [];

        $chat->sendMessage($customer->sender_id, $text, $options);
        return response()->json(['status' => 'sent']);
    }
}
