<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check() && Auth::user()->canAccessAdminPanel()) {
            $requestedType = $request->query('type');
            $user = Auth::user();
            $switchingRole = ($requestedType === 'admin' && !$user->isSuperAdmin())
                || ($requestedType === 'staff' && $user->isSuperAdmin());

            if (!$switchingRole) {
                return redirect()->route('admin.dashboard');
            }
        }
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if ($user->is_active === false) {
                Auth::logout();
                return back()->withErrors(['email' => 'Your account has been disabled. Contact an administrator.'])->onlyInput('email');
            }
            if (!$user->canAccessAdminPanel()) {
                Auth::logout();
                return back()->withErrors(['email' => 'Admin or Staff access permission required.'])->onlyInput('email');
            }
            $request->session()->regenerate();
            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login')->with('status', 'Signed out cleanly.');
    }
}
