<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $setup = ($user->two_factor_secret && ! $user->hasTwoFactor())
            ? ['secret' => $user->two_factor_secret, 'uri' => Totp::uri($user->two_factor_secret, $user->email)] : null;

        return view('admin.security', ['setup' => $setup, 'enabled' => $user->hasTwoFactor(), 'codesLeft' => count($user->two_factor_recovery_codes ?? [])]);
    }

    public function start(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        if ($request->user()->hasTwoFactor()) {
            return back()->withErrors(['code' => 'Two-step sign-in is already on.']);
        }
        $twoFactor->begin($request->user());

        return redirect()->route('admin.security');
    }

    public function confirm(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $codes = $twoFactor->confirm($request->user(), $data['code']);
        if ($codes === null) {
            return back()->withErrors(['code' => 'That code is not correct. Check the time on your phone and try the next code.']);
        }

        return redirect()->route('admin.security')->with('recovery_codes', $codes)->with('status', 'Two-step sign-in is on.');
    }

    public function regenerate(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        abort_unless($request->user()->hasTwoFactor(), 404);

        return redirect()->route('admin.security')->with('recovery_codes', $twoFactor->regenerate($request->user()))->with('status', 'New recovery codes created. The old ones no longer work.');
    }

    public function disable(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        abort_if($request->user()->isSuperAdmin(), 403, 'Super Admin accounts must keep two-step sign-in on.');
        $request->validate(['current_password' => ['required', 'current_password']]);
        $twoFactor->disable($request->user());

        return redirect()->route('admin.security')->with('status', 'Two-step sign-in is off.');
    }
}
