<?php

use App\Http\Controllers\WebhookController;
use App\Models\BotFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/{platform}/{tenant_slug}', [WebhookController::class, 'handleInbound']);

Route::post('/bot-flows/update-or-create', function (Request $request) {
    $data = $request->validate([
        'tenant_id' => 'required|exists:tenants,id',
        'trigger_key' => 'required|string',
        'content' => 'required|array',
        'options' => 'nullable|array',
        'is_root_menu' => 'boolean',
    ]);

    $flow = BotFlow::updateOrCreate(
        ['tenant_id' => $data['tenant_id'], 'trigger_key' => $data['trigger_key']],
        $data
    );

    return response()->json($flow);
});
