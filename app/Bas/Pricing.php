<?php

namespace App\Bas;

/** Turns an API response's usage into dollars, at the list prices in config('bas.anthropic.models'). */
class Pricing
{
    public static function cost(array $usage, ?string $model = null): float
    {
        $models = config('bas.anthropic.models');
        $p = ($models[$model ?? config('bas.anthropic.model')] ?? $models['claude-opus-5-5'])['prices'];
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
