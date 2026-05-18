<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'plan_level',
        'api_config',
    ];

    protected $casts = [
        'api_config' => 'json',
    ];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function botFlows(): HasMany
    {
        return $this->hasMany(BotFlow::class);
    }
}
