<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        // Jika sudah login, redirect ke dashboard
        if (Auth::check()) {
            return redirect()->route('dashboard'); // DIPERBAIKI: langsung ke dashboard, bukan home
        }
        
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'nip_nim' => 'required|string',
            'password' => 'required',
        ]);

        // Coba login dengan nip_nim
        $credentials = $request->only('nip_nim', 'password');

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            
            $user = Auth::user();
            
            // Redirect berdasarkan role - SEMUA DIPERBAIKI
            switch ($user->role) {
                case 'admin':
                    return redirect()->route('admin.dashboard');
                case 'koordinator_prodi':
                    return redirect()->route('kaprodi.dashboard'); // ✅ BENAR
                case 'ketua_tim_akreditasi':
                    return redirect()->route('ketua.dashboard'); // ✅ BENAR
                case 'anggota_tim_akreditasi':
                    return redirect()->route('anggota.dashboard'); // ✅ BENAR
                default:
                    return redirect()->route('dashboard'); // Fallback ke dashboard dispatcher
            }
        }

        return back()->withErrors([
            'nip_nim' => 'NIP/NIM atau password salah.',
        ])->onlyInput('nip_nim');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}