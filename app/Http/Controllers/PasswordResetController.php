<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Reset kata sandi lewat tautan yang dikirim ke email. */
class PasswordResetController extends Controller
{
    public function showRequest()
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Permintaan terlalu sering. Coba lagi beberapa menit lagi.'])->onlyInput('email');
        }

        // Pesan sama untuk email terdaftar maupun tidak, agar daftar akun tidak bisa ditebak.
        return back()->with('success', 'Jika email terdaftar, tautan atur ulang kata sandi sudah dikirim. Periksa kotak masuk dan folder spam.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
        }

        $message = match ($status) {
            Password::INVALID_TOKEN => 'Tautan sudah tidak berlaku atau salah. Minta tautan baru.',
            Password::INVALID_USER => 'Email tidak cocok dengan tautan ini.',
            default => 'Kata sandi belum bisa diubah. Minta tautan baru lalu coba lagi.',
        };
        return back()->withErrors(['email' => $message])->withInput($request->only('email'));
    }
}
