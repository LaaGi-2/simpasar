<?php

namespace Modules\Auth\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Modules\Auth\Http\Requests\AuthRequest;
use Modules\Auth\Services\MerchantRegistrationService;
use Modules\Auth\Support\LoginNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private MerchantRegistrationService $registration)
    {
    }

    public function showLogin()
    {
        return view('auth::auth.login');
    }

    /** Masuk memakai No. Telp ATAU Email. Dibatasi 5 percobaan gagal / menit per akun+IP. */
    public function login(Request $r)
    {
        $d = $r->validate(['login' => 'required|string|max:150', 'password' => 'required']);
        $login = LoginNormalizer::normalize($d['login']);
        $kolom = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'telepon';
        $kunci = Str::lower($login).'|'.$r->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);

            return back()->withErrors(['login' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik."])->onlyInput('login');
        }
        if (! Auth::attempt([$kolom => $login, 'password' => $d['password'], 'status' => 'aktif'], $r->boolean('ingat'))) {
            RateLimiter::hit($kunci, 60);

            return back()->withErrors(['login' => 'No. Telp/Email atau kata sandi salah, atau akun tidak aktif.'])->onlyInput('login');
        }
        RateLimiter::clear($kunci);
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function showRegister()
    {
        return view('auth::auth.register');
    }

    /** Registrasi pedagang: akun + profil + foto KTP (disimpan di disk PRIVATE). Status verifikasi: tertunda. */
    public function register(AuthRequest $r)
    {
        $user = $this->registration->register($r->validated(), $r->file('foto_ktp'));

        Auth::login($user);

        return redirect('/')->with('ok', 'Registrasi berhasil. Menunggu verifikasi KTP oleh Admin Pasar.');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/masuk');
    }

}
