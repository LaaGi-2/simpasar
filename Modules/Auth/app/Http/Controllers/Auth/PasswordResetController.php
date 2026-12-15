<?php

namespace Modules\Auth\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetSandiMail;
use Modules\Auth\Models\User;
use Modules\Core\Services\AuditLogger;
use Modules\Auth\Support\LoginNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Lupa/atur ulang kata sandi lewat email. Token acak dikirim; yang disimpan hanya hash SHA-256-nya.
 * Respons "permintaan" selalu sama (tidak membocorkan apakah akun ada).
 */
class PasswordResetController extends Controller
{
    public function showRequest()
    {
        return view('auth::auth.lupa');
    }

    public function sendLink(Request $r)
    {
        $d = $r->validate(['login' => 'required|string|max:150']);
        $kunci = 'reset|'.$r->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            if ($r->expectsJson()) {
                return response()->json(['message' => 'Terlalu banyak permintaan. Coba lagi beberapa menit lagi.'], 429);
            }

            return back()->withErrors(['login' => 'Terlalu banyak permintaan. Coba lagi beberapa menit lagi.']);
        }
        RateLimiter::hit($kunci, 300);

        $login = LoginNormalizer::normalize($d['login']);
        $user = User::where(filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'telepon', $login)->where('status', 'aktif')->first();
        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->upsert(
                [['email' => $user->email, 'token' => hash('sha256', $token), 'dibuat_pada' => now()]],
                ['email'], ['token', 'dibuat_pada']
            );
            $tautan = route('password.reset', ['token' => $token, 'email' => $user->email]);
            Mail::to($user->email)->send(new ResetSandiMail($user->nama, $tautan, (int) config('simpasar.reset_sandi_menit')));
        }

        $pesan = 'Jika akun ditemukan, tautan atur ulang kata sandi telah dikirim ke email terdaftar.';

        return $r->expectsJson() ? response()->json(['message' => $pesan]) : back()->with('ok', $pesan);
    }

    public function showReset(Request $r, string $token)
    {
        return view('auth::auth.reset', ['token' => $token, 'email' => (string) $r->query('email', '')]);
    }

    public function reset(Request $r)
    {
        $d = $r->validate([
            'token' => 'required|string', 'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $baris = DB::table('password_reset_tokens')->where('email', $d['email'])->first();
        $valid = $baris
            && hash_equals($baris->token, hash('sha256', $d['token']))
            && Carbon::parse($baris->dibuat_pada)->addMinutes((int) config('simpasar.reset_sandi_menit'))->isFuture();
        $user = $valid ? User::where('email', $d['email'])->where('status', 'aktif')->first() : null;
        if (! $user) {
            if ($r->expectsJson()) {
                return response()->json(['message' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.'], 422);
            }

            return back()->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.'])->withInput($r->only('email'));
        }

        DB::transaction(function () use ($user, $d) {
            $user->update(['kata_sandi' => $d['password'], 'remember_token' => Str::random(60)]);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('api_tokens')->where('id_pengguna', $user->id)->delete();
            AuditLogger::catat('akun.reset_sandi', $user);
        });

        if ($r->expectsJson()) {
            return response()->json(['message' => 'Kata sandi berhasil diubah. Silakan masuk.']);
        }

        return redirect()->route('login')->with('ok', 'Kata sandi berhasil diubah. Silakan masuk.');
    }
}
