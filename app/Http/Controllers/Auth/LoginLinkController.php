<?php

namespace App\Http\Controllers\Auth;

use App\Actions\SendLoginLink;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginLinkController extends Controller
{
    public function store(Request $request, SendLoginLink $sendLoginLink): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:255']]);

        $sent = redirect()->route('login')->with('status', 'login-link-sent');

        if ($request->filled('website')) {
            return $sent;
        }

        $email = Str::lower($validated['email']);

        $throttleKey = $email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            throw ValidationException::withMessages([
                'email' => __('Please wait a moment before requesting another link.'),
            ]);
        }
        RateLimiter::hit($throttleKey, 60);

        $user = User::where('email', $email)->first();

        if (! $this->mayLogIn($user, $email)) {
            throw ValidationException::withMessages([
                'email' => __('Ibid is full for now: sign-ups are limited to :n readers.', ['n' => config('bas.max_users')]),
            ]);
        }

        // New or never-confirmed addresses: at most one link per five minutes,
        // so the form can't be used to flood someone's inbox.
        if ($user === null || $user->email_verified_at === null) {
            $emailThrottleKey = 'unverified-login-link:'.$email;
            if (RateLimiter::tooManyAttempts($emailThrottleKey, 1)) {
                return $sent;
            }
            RateLimiter::hit($emailThrottleKey, 300);
        }

        $user ??= User::create(['email' => $email]);

        $sendLoginLink($user);

        return $sent;
    }

    public function authenticate(Request $request, User $user): RedirectResponse
    {
        if (! $this->mayLogIn($user, $user->email)) {
            return redirect()->route('login')->withErrors([
                'email' => __('Ibid is full for now: sign-ups are limited to :n readers.', ['n' => config('bas.max_users')]),
            ]);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false));
    }

    /** Readers who have confirmed an address keep access; new ones only while there's room. */
    private function mayLogIn(?User $user, string $email): bool
    {
        if ($user?->email_verified_at !== null) {
            return true;
        }
        if (in_array(Str::lower($email), config('bas.admin_emails'), true)) {
            return true;
        }

        return User::whereNotNull('email_verified_at')->count() < config('bas.max_users');
    }
}
