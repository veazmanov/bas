<?php

use App\Bas\KeyChecker;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function fakeKeyChecker(?string $problem = null): void
{
    app()->instance(KeyChecker::class, new class($problem) extends KeyChecker
    {
        public array $checked = [];

        public function __construct(private ?string $result) {}

        public function problem(string $key): ?string
        {
            $this->checked[] = $key;

            return $this->result;
        }
    });
}

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'admin@example.com']);
});

test('a working key is checked, saved encrypted, and shown only masked', function () {
    fakeKeyChecker();

    $this->actingAs($this->user)
        ->put('/settings/api-key', ['anthropic_api_key' => ' sk-ant-api03-abcdefghijklmnopWXYZ '])
        ->assertRedirect(route('home'));

    expect(app(KeyChecker::class)->checked)->toBe(['sk-ant-api03-abcdefghijklmnopWXYZ']);
    expect($this->user->fresh()->anthropic_api_key)->toBe('sk-ant-api03-abcdefghijklmnopWXYZ');

    $stored = DB::table('users')->where('id', $this->user->id)->value('anthropic_api_key');
    expect($stored)->not->toContain('sk-ant');

    $this->get('/settings')
        ->assertSee('sk-ant-…WXYZ')
        ->assertDontSee('abcdefghijklmnop');
});

test('a key Anthropic rejects is not saved', function () {
    fakeKeyChecker('Anthropic did not recognise this key.');

    $this->actingAs($this->user)
        ->from('/settings')
        ->put('/settings/api-key', ['anthropic_api_key' => 'sk-ant-wrong'])
        ->assertRedirect('/settings')
        ->assertSessionHasErrors(['anthropic_api_key' => 'Anthropic did not recognise this key.']);

    expect($this->user->fresh()->hasApiKey())->toBeFalse();
});

test('something that is not an Anthropic key is refused before calling Anthropic', function () {
    fakeKeyChecker();

    $this->actingAs($this->user)
        ->put('/settings/api-key', ['anthropic_api_key' => 'sk-openai-123'])
        ->assertSessionHasErrors('anthropic_api_key');

    expect(app(KeyChecker::class)->checked)->toBe([]);
});

test('a saved key can be removed', function () {
    $this->user->forceFill(['anthropic_api_key' => 'sk-ant-api03-xyz1234'])->save();

    $this->actingAs($this->user)->delete('/settings/api-key')->assertRedirect(route('settings'));

    expect($this->user->fresh()->hasApiKey())->toBeFalse();
});

test('settings need a login', function () {
    $this->get('/settings')->assertRedirect(route('login'));
});

test('settings show the email you log in with', function () {
    $this->actingAs($this->user)->get('/settings')->assertSee('Logged in as')->assertSee('admin@example.com');
});
