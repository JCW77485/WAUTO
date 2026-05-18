<?php

namespace Tests\Feature;

use App\Models\BotFlow;
use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'plan_level' => 'Basic',
            'api_config' => [
                'webhook_url' => 'https://example.com/callback'
            ]
        ]);
    }

    public function test_language_lock_initial_message()
    {
        // Any message when preferred_lang is null should trigger language selection
        $response = $this->postJson("/api/webhooks/WA/test-tenant", [
            'from' => '123456789',
            'text' => 'Hello'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('lang_lock', $response->json('status'));

        $customer = Customer::where('sender_id', '123456789')->first();
        $this->assertNull($customer->preferred_lang);
    }

    public function test_language_selection()
    {
        // User selects English
        $response = $this->postJson("/api/webhooks/WA/test-tenant", [
            'from' => '123456789',
            'text' => 'English'
        ]);

        $customer = Customer::where('sender_id', '123456789')->first();
        $this->assertEquals('en', $customer->preferred_lang);
    }

    public function test_flow_matching()
    {
        // Setup flow
        BotFlow::create([
            'tenant_id' => $this->tenant->id,
            'trigger_key' => 'price',
            'content' => [
                'en' => ['text' => 'Price is $10', 'fallback' => 'Try again'],
                'ms' => ['text' => 'Harga RM40', 'fallback' => 'Cuba lagi'],
                'zh' => ['text' => '价格是 60元', 'fallback' => '再试一次']
            ],
            'options' => [
                'en' => ['Buy Now but this is very long'],
                'ms' => ['Beli'],
                'zh' => ['现在购买']
            ]
        ]);

        // Customer already has lang
        Customer::create([
            'tenant_id' => $this->tenant->id,
            'sender_id' => '123456789',
            'platform' => 'WA',
            'preferred_lang' => 'en'
        ]);

        // Match by trigger_key
        $response = $this->postJson("/api/webhooks/WA/test-tenant", [
            'from' => '123456789',
            'text' => 'price'
        ]);
        $response->assertStatus(200);
        $this->assertEquals('sent', $response->json('status'));

        // Match by trimmed button label (WhatsApp 20-char limit simulation)
        $trimmedLabel = mb_strimwidth('Buy Now but this is very long', 0, 20);
        $response = $this->postJson("/api/webhooks/WA/test-tenant", [
            'from' => '123456789',
            'text' => $trimmedLabel
        ]);
        $response->assertStatus(200);
        $this->assertEquals('sent', $response->json('status'));

        $customer = Customer::where('sender_id', '123456789')->first();
        $this->assertEquals('price', $customer->last_trigger_key);
    }

    public function test_messenger_platform()
    {
        $this->tenant->update([
            'api_config' => ['access_token' => 'test-token']
        ]);

        Customer::create([
            'tenant_id' => $this->tenant->id,
            'sender_id' => 'fb-user-123',
            'platform' => 'FB',
            'preferred_lang' => 'en'
        ]);

        BotFlow::create([
            'tenant_id' => $this->tenant->id,
            'trigger_key' => 'hello',
            'content' => ['en' => ['text' => 'Hi from FB']]
        ]);

        $response = $this->postJson("/api/webhooks/FB/test-tenant", [
            'entry' => [[
                'messaging' => [[
                    'sender' => ['id' => 'fb-user-123'],
                    'message' => ['text' => 'hello']
                ]]
            ]]
        ]);

        $response->assertStatus(200);
        $this->assertEquals('sent', $response->json('status'));
    }

    public function test_fallback_logic()
    {
        // Customer already has lang
        Customer::create([
            'tenant_id' => $this->tenant->id,
            'sender_id' => '123456789',
            'platform' => 'WA',
            'preferred_lang' => 'ms',
            'last_trigger_key' => 'welcome'
        ]);

        BotFlow::create([
            'tenant_id' => $this->tenant->id,
            'trigger_key' => 'welcome',
            'content' => [
                'ms' => ['text' => 'Selamat datang', 'fallback' => 'Sila pilih menu yang sah']
            ],
            'is_root_menu' => true
        ]);

        $response = $this->postJson("/api/webhooks/WA/test-tenant", [
            'from' => '123456789',
            'text' => 'invalid-keyword'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('fallback', $response->json('status'));
    }
}
