<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Formulir registrasi.
     */
    public function create(): View
    {
        return view('regis');
    }

    /**
     * Buat akun baru lalu masuk.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = $request->createUser();

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Registrasi berhasil.')
            ->with('popup_peringatan', true);
    }

    /**
     * Formulir login.
     */
    public function login(): View
    {
        return view('masuk');
    }

    /**
     * Proses login.
     */
    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials, remember: (bool) $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        // Popup ringkasan prioritas hanya muncul saat baru masuk.
        return redirect()->intended(route('dashboard'))
            ->with('popup_peringatan', true);
    }

    /**
     * Proses logout.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Perbarui kelas/angkatan pengguna saat ini.
     */
    public function perbaruiKelas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas' => ['nullable', 'string', 'max:100'],
        ]);

        $request->user()->update([
            'kelas' => $validated['kelas'] ?? null,
        ]);

        return back()->with('success', 'Kelas berhasil diperbarui.');
    }
}
