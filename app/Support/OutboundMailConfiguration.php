<?php

namespace App\Support;

class OutboundMailConfiguration
{
    public static function isReady(): bool
    {
        return !in_array(config('mail.default'), ['log', 'array', 'failover'], true);
    }
}
