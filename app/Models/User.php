<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
    ];

    protected $hidden = [
        'remember_token',
        'anthropic_api_key',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'anthropic_api_key' => 'encrypted',
            'server_spend_usd' => 'float',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array(strtolower($this->email), config('bas.admin_emails'), true);
    }

    /** Dollars of free use left on the server key (null = unlimited). */
    public function freeCreditLeft(): ?float
    {
        if (blank(config('bas.anthropic.server_key'))) {
            return 0.0;
        }
        if ($this->isAdmin()) {
            return null;
        }

        return max(0.0, config('bas.anthropic.free_credit_usd') - $this->server_spend_usd);
    }

    /**
     * The key a request should use: their own if they've added one, else the
     * server key while free credit lasts. Null when they need to add a key.
     *
     * @return array{key: string, source: 'user'|'server'}|null
     */
    public function apiKeyForRequest(): ?array
    {
        if ($this->hasApiKey()) {
            return ['key' => $this->anthropic_api_key, 'source' => 'user'];
        }
        $left = $this->freeCreditLeft();
        if ($left === null || $left > 0) {
            return ['key' => config('bas.anthropic.server_key'), 'source' => 'server'];
        }

        return null;
    }

    public function canDiscuss(): bool
    {
        return $this->apiKeyForRequest() !== null;
    }

    public function hasApiKey(): bool
    {
        return filled($this->anthropic_api_key);
    }

    /** e.g. "sk-ant-…a1B2", safe to show on screen. */
    public function maskedApiKey(): ?string
    {
        if (! $this->hasApiKey()) {
            return null;
        }

        return substr($this->anthropic_api_key, 0, 7).'…'.substr($this->anthropic_api_key, -4);
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }
}
