<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Memproses login pengguna.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => [
                'required',
                'string',
            ],
            'password' => [
                'required',
                'string',
            ],
        ]);

        // Mendukung login menggunakan username atau email.
        $loginField = filter_var(
            $credentials['login'],
            FILTER_VALIDATE_EMAIL
        ) ? 'email' : 'username';

        $attemptCredentials = [
            $loginField => $credentials['login'],
            'password' => $credentials['password'],
        ];

        if (!Auth::attempt($attemptCredentials, $request->boolean('remember'))) {

            // Catat percobaan login yang gagal.
            app(AuditLogService::class)->activity(
                'Autentikasi',
                'Percobaan login gagal menggunakan identitas: '
                    . $credentials['login']
            );

            throw ValidationException::withMessages([
                'login' => 'Username/email atau password yang Anda masukkan salah.',
            ]);
        }

        // Perbarui session setelah login berhasil.
        $request->session()->regenerate();

        $user = Auth::user();

        // Catat aktivitas login berhasil.
        app(AuditLogService::class)->activity(
            'Autentikasi',
            'Pengguna berhasil login: ' . $user->username
        );

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Selamat datang, ' . $user->name . '!');
    }

    /**
     * Memproses logout pengguna.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            // Catat aktivitas sebelum session dihapus.
            app(AuditLogService::class)->activity(
                'Autentikasi',
                'Pengguna logout: ' . $user->username
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda berhasil logout.');
    }
}
