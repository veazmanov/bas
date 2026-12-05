<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Turn extends Model
{
    public const BAS = 'bas';

    public const STUDENT = 'student';

    protected $fillable = ['role', 'body', 'question', 'citations', 'content_blocks', 'usage', 'key_source', 'cost_usd', 'options', 'choice', 'correct', 'verdict'];

    protected function casts(): array
    {
        return [
            'citations' => 'array',
            'content_blocks' => 'array',
            'usage' => 'array',
            'options' => 'array',
            'choice' => 'integer',
            'correct' => 'boolean',
        ];
    }

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }
}
