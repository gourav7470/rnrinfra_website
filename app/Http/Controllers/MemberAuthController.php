<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class MemberAuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect($this->safeNextUrl($request->input('next'), '/my-properties'));
        }

        return view('member.auth', [
            'mode' => $request->query('tab') === 'join' ? 'register' : 'login',
            'nextUrl' => $this->safeNextUrl($request->input('next'), '/my-properties'),
        ]);
    }

    public function showRegister(Request $request)
    {
        if (Auth::check()) {
            return redirect($this->safeNextUrl($request->input('next'), '/my-properties'));
        }

        return view('member.auth', [
            'mode' => 'register',
            'nextUrl' => $this->safeNextUrl($request->input('next'), '/my-properties'),
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim((string) $request->input('login'));
        $user = str_contains($identifier, '@')
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->orWhere('email', $identifier)->first();

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            return back()
                ->withErrors(['login' => 'Invalid email/mobile or password.'])
                ->withInput($request->only('login', 'next'));
        }

        if ($user->is_active === false) {
            return back()
                ->withErrors(['login' => 'This account is currently inactive. Please contact support.'])
                ->withInput($request->only('login', 'next'));
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect($this->safeNextUrl($request->input('next'), '/my-properties'))
            ->with('member_success', 'Welcome back, '.$user->name.'!');
    }

    public function register(Request $request)
    {
        if (SpamGuard::hasHoneypotTriggered($request)) {
            return back()->withErrors(['email' => 'Submission could not be processed.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'account_type' => ['nullable', 'in:Owner,Buyer / Tenant,Agent / Builder'],
        ]);

        if (SpamGuard::containsHtmlOrUrl($validated['name'])) {
            return back()->withErrors(['name' => 'Please enter a valid full name without links.'])->withInput($request->except('password'));
        }
        if (! SpamGuard::hasValidPhoneDigits($validated['phone'])) {
            return back()->withErrors(['phone' => 'Please enter a valid 8-15 digit mobile number.'])->withInput($request->except('password'));
        }

        $user = User::create([
            'name' => SpamGuard::sanitizePlainText($validated['name']) ?? trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'designation' => $validated['account_type'] ?? 'Owner',
            'role' => User::ROLE_USER,
            'is_admin' => false,
            'is_active' => true,
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect($this->safeNextUrl($request->input('next'), '/my-properties'))
            ->with('member_success', 'Free account created! Welcome, '.$user->name.'.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('member_success', 'You have been signed out.');
    }

    private function safeNextUrl(mixed $next, string $default): string
    {
        $raw = is_string($next) ? trim($next) : '';
        if ($raw === '' || ! str_starts_with($raw, '/') || str_starts_with($raw, '//') || str_starts_with($raw, '/admin')) {
            return $default;
        }

        return $raw;
    }
}
