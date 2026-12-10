<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminLoginController extends Controller
{
    /**
     * Menampilkan formulir login admin.
     */
    public function showLogin(): View
    {
        return view('auth.admin-login');
    }

    /**
     * Memverifikasi kredensial khusus akun admin.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Syarat role admin diperiksa bersama kredensial.
        if (Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => 'admin',
        ], $request->boolean('remember'))) {
            // Mengganti session ID untuk mencegah session fixation.
            $request->session()->regenerate();

            return redirect()->intended(route('pemesanan.index'));
        }

        return back()
            ->withErrors([
                'email' => 'Email atau password admin tidak sesuai.',
            ])
            ->onlyInput('email');
    }

    /**
     * Mengakhiri sesi admin dengan aman.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('status', 'Anda berhasil logout.');
    }
}
