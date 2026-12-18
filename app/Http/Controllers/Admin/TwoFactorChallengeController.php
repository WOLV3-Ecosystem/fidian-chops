<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeController extends Controller
{
    private function pending(Request $request): ?User
    {
        $p = $request->session()->get('login.pending');
        if (! $p || now()->timestamp - ($p['at'] ?? 0) > 300) {
            $request->session()->forget('login.pending');

            return null;
        }

        return User::where('id', $p['id'])->where('is_active', true)->first();
    }

    public function show(Request $request)
    {
        return $this->pending($request) ? view('admin.two-factor-challenge') : redirect()->route('admin.login');
    }

    public function store(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Your sign-in expired. Please start again.']);
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:32']]);
        $key = '2fa|'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many attempts. Please wait '.RateLimiter::availableIn($key).' seconds.']);
        }

        if (! $twoFactor->check($user, $data['code'])) {
            RateLimiter::hit($key, 60);
            AuditLogger::log('auth.2fa_failed', $user, null, null, $user->branch_id, $user);

            throw ValidationException::withMessages(['code' => 'That code is not correct.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget('login.pending');
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        AuditLogger::log('auth.login', $user, null, ['two_factor' => true], $user->branch_id, $user);

        return redirect()->intended(route('admin.dashboard'));
    }
}
