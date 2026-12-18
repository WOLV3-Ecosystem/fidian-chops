<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Please wait '.RateLimiter::availableIn($key).' seconds.']);
        }

        // is_active in the credentials: a deactivated account cannot sign in at all.
        $credentials = ['email' => $data['email'], 'password' => $data['password'], 'is_active' => true];
        if (! Auth::validate($credentials)) {
            RateLimiter::hit($key, 60);
            AuditLogger::log('auth.failed', null, null, ['email' => $data['email']]);

            throw ValidationException::withMessages(['email' => 'Those details do not match an active account.']);
        }

        RateLimiter::clear($key);
        /** @var User $user */
        $user = User::where('email', $data['email'])->firstOrFail();

        if ($user->hasTwoFactor()) {
            // Password is right but the person is NOT signed in yet: they must pass the second step.
            $request->session()->put('login.pending', ['id' => $user->id, 'at' => now()->timestamp]);

            return redirect()->route('admin.two-factor.challenge');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        AuditLogger::log('auth.login', $user, null, null, $user->branch_id, $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
