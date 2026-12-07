<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nim_nip' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $ok = Auth::attempt([
            'nim_nip' => $data['nim_nip'],
            'password' => $data['password'],
            'aktif' => true,
        ]);

        if (! $ok) {
            throw ValidationException::withMessages([
                'nim_nip' => 'NIM/NIP atau password salah, atau akun tidak aktif.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->to(
            $this->intendedAman($request) ?? $this->tujuanSetelahLogin()
        );
    }

    /**
     * Halaman tujuan sesuai role.
     */
    private function tujuanSetelahLogin(): string
    {
        return Auth::user()->isPetugas() ? route('petugas.dashboard') : route('beranda');
    }

    /**
     * URL "intended" hanya dipakai bila memang boleh diakses role tersebut.
     * Tanpa ini, petugas yang sempat membuka halaman mahasiswa akan
     * dilempar ke /beranda dan mendapat 403.
     */
    private function intendedAman(Request $request): ?string
    {
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return null;
        }

        $path = '/'.ltrim(parse_url($intended, PHP_URL_PATH) ?? '/', '/');
        $user = Auth::user();

        if ($user->isPetugas()) {
            return str_starts_with($path, '/petugas') ? $intended : null;
        }

        return str_starts_with($path, '/petugas') ? null : $intended;
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
