<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'username';

        if (!Auth::attempt([
            $field => $credentials['login'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors(['login' => 'Username/email atau password salah.'])
                ->onlyInput('login');
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $role = $user->role;

        if (!$role) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'login' => 'Akun belum memiliki role. Hubungi administrator.',
            ]);
        }

        return match ($role->slug) {
            'admin' => redirect()->route('dashboard'),
            'staf-gudang' => redirect()->route('dashboard'),
            'pimpinan' => redirect()->route('dashboard'),
            default => redirect()->route('login')->withErrors([
                'login' => 'Role akun tidak dikenali.',
            ]),
        };
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda berhasil logout.');
    }
}
