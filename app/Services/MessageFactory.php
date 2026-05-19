<?php

namespace App\Services;

use App\Models\Tenant;

class MessageFactory
{
    public static function make(Tenant $tenant, string $platform = 'WA'): ChatServiceInterface
    {
        if ($platform === 'FB') {
            return new MessengerProvider($tenant);
        }

        if ($platform === 'IG') {
            return new InstagramProvider($tenant);
        }

        if ($tenant->plan_level === 'Pro') {
            return new OfficialProvider($tenant);
        }

        return new UnofficialProvider($tenant);
    }
}
