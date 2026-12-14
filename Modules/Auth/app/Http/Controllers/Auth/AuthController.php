<?php

namespace Modules\Auth\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Modules\Merchant\Models\Merchant;
use Modules\Auth\Models\User;
use Modules\Core\Services\AuditLogger;
use Modules\Auth\Http\Requests\AuthRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth::auth.login');
    }

    /** Masuk memakai No. Telp ATAU Email. Dibatasi 5 percobaan gagal / menit per akun+IP. */
    public function login(Request $r)
    {
        $d = $r->validate(['login' => 'required|string|max:150', 'password' => 'required']);
        $login = self::normalisasiLogin($d['login']);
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
        $d = $r->validated();

        $user = DB::transaction(function () use ($d, $r) {
            $user = User::create([
                'nama' => $d['nama'], 'email' => $d['email'], 'telepon' => $d['telepon'] ?? null,
                'kata_sandi' => $d['password'], 'status' => 'aktif',
            ]);
            $user->assignRole('pedagang');
            $m = Merchant::create([
                'id_pengguna' => $user->id, 'nik' => $d['nik'], 'nama' => $d['nama'], 'alamat' => $d['alamat'],
                'whatsapp' => $d['whatsapp'] ?? null, 'komoditas' => $d['komoditas'] ?? null,
                'foto_ktp' => Storage::disk('local')->putFile('ktp', $r->file('foto_ktp')),
            ]);
            AuditLogger::catat('pedagang.registrasi', $m);

            return $user;
        });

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

    /** Email: trim. Telepon: buang spasi, strip, titik, dan kurung. */
    public static function normalisasiLogin(string $v): string
    {
        $v = trim($v);

        return str_contains($v, '@') ? $v : (string) preg_replace('/[\s\-\.\(\)]/', '', $v);
    }
}
