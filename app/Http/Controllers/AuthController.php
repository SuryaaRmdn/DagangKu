<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'business_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // di-hash otomatis oleh cast 'hashed'
            ]);
            // Pendaftar pertama pada instalasi baru menjadi administrator.
            $user->role = User::where('role', 'admin')->exists() ? 'user' : 'admin';
            $user->save();

            $profile = new BusinessProfile([
                'business_name' => $data['business_name'] ?: 'Usaha ' . $data['name'],
                'owner_name' => $data['name'],
            ]);
            $profile->user_id = $user->id;
            $profile->save();

            foreach (['Transportasi', 'Listrik', 'Air', 'Sewa', 'Kemasan', 'Internet', 'Upah', 'Lainnya'] as $name) {
                $c = new ExpenseCategory(['name' => $name]);
                $c->user_id = $user->id;
                $c->save();
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('success', 'Akun dibuat. Lengkapi profil usaha Anda, lalu catat modal awal.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])->onlyInput('email');
        }

        if (! Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return back()->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi administrator.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
