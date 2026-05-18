<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotFlow extends Model
{
    protected $fillable = [
        'tenant_id',
        'trigger_key',
        'content',
        'options',
        'waba_template_id',
        'is_root_menu',
    ];

    protected $casts = [
        'content' => 'json',
        'options' => 'json',
        'is_root_menu' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
