<?php

namespace App\Bas;

/** Turns an API response's usage into dollars, from config('bas.anthropic.prices'). */
class Pricing
{
    public static function cost(array $usage): float
    {
        $p = config('bas.anthropic.prices');
        $creation = $usage['cache_creation'] ?? null;
        $write1h = $creation['ephemeral_1h_input_tokens'] ?? ($usage['cache_creation_input_tokens'] ?? 0);
        $write5m = $creation['ephemeral_5m_input_tokens'] ?? 0;

        return (
            ($usage['input_tokens'] ?? 0) * $p['input']
            + ($usage['output_tokens'] ?? 0) * $p['output']
            + $write1h * $p['cache_write_1h']
            + $write5m * $p['cache_write_5m']
            + ($usage['cache_read_input_tokens'] ?? 0) * $p['cache_read']
        ) / 1_000_000;
    }
}
