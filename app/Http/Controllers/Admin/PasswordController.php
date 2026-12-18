<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('admin.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers(), 'different:current_password'],
        ]);

        $request->user()->update(['password' => $data['password']]);
        AuditLogger::log('auth.password_changed', $request->user(), null, null, $request->user()->branch_id);

        return back()->with('status', 'Your password has been changed.');
    }
}
