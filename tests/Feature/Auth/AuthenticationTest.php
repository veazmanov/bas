<?php

use App\Models\User;
use App\Notifications\LoginLinkNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('login screen can be rendered', function () {
    $this->get('/login')->assertStatus(200);
});

test('the allowed address gets a login link and an account', function () {
    Notification::fake();

    $response = $this->post('/login', ['email' => 'Admin@Example.com']);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('status', 'login-link-sent');

    $user = User::where('email', 'admin@example.com')->first();
    expect($user)->not->toBeNull();
    Notification::assertSentTo($user, LoginLinkNotification::class);
});

test('anyone can sign up while there is room', function () {
    Notification::fake();

    $this->post('/login', ['email' => 'reader@example.com'])->assertSessionHas('status', 'login-link-sent');

    Notification::assertSentTo(User::where('email', 'reader@example.com')->sole(), LoginLinkNotification::class);
});

test('once 50 readers have confirmed, new addresses are turned away but existing readers and admins are not', function () {
    Notification::fake();
    config(['bas.max_users' => 2]);
    $existing = User::factory()->create(['email' => 'one@example.com']);
    User::factory()->create(['email' => 'two@example.com']);

    $this->post('/login', ['email' => 'three@example.com'])->assertSessionHasErrors('email');
    expect(User::where('email', 'three@example.com')->exists())->toBeFalse();

    $this->post('/login', ['email' => 'one@example.com'])->assertSessionHas('status', 'login-link-sent');
    Notification::assertSentTo($existing, LoginLinkNotification::class);

    $this->post('/login', ['email' => 'admin@example.com'])->assertSessionHas('status', 'login-link-sent');
});

test('an unconfirmed account cannot log in once the cap is reached', function () {
    config(['bas.max_users' => 1]);
    User::factory()->create();
    $late = User::factory()->create(['email' => 'late@example.com', 'email_verified_at' => null]);

    $url = URL::temporarySignedRoute('login.verify', now()->addMinutes(15), ['user' => $late->id]);
    $this->get($url)->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('a new address gets at most one link per five minutes', function () {
    Notification::fake();

    $this->post('/login', ['email' => 'new@example.com']);
    $this->post('/login', ['email' => 'new@example.com']);

    Notification::assertSentTimes(LoginLinkNotification::class, 1);
});

test('a valid signed login link logs the allowed user in', function () {
    $user = User::factory()->create(['email' => 'admin@example.com']);

    $url = URL::temporarySignedRoute('login.verify', now()->addMinutes(15), ['user' => $user->id]);
    $response = $this->get($url);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('home'));
});

test('an unsigned login link is rejected', function () {
    $user = User::factory()->create(['email' => 'admin@example.com']);

    $this->get("/login/{$user->id}")->assertForbidden();
    $this->assertGuest();
});

test('guests are sent to the login page', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('users can logout', function () {
    $user = User::factory()->create(['email' => 'admin@example.com']);

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
