<?php

namespace Modules\Profile\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Core\Services\AuditLogger;
use Modules\Auth\Support\LoginNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Profil semua peran. Pedagang:
 *  - sudah TERVERIFIKASI : nama/NIK/KTP terkunci (hubungi admin); telepon, WhatsApp, alamat, komoditas boleh diubah.
 *  - TERTUNDA / DITOLAK  : semua data & foto KTP boleh diperbarui; bila ditolak, menyimpan = kirim ulang untuk verifikasi.
 */
class ProfileController extends Controller
{
    public function edit()
    {
        $u = auth()->user();

        // Pedagang: menu profil lebih dulu; formulir data ada di ?bagian=data.
        $view = ! $u->hasRole('pedagang') ? 'profile::profil.edit'
            : (request('bagian') === 'data' ? 'profile::pedagang.data' : 'profile::pedagang.menu');

        return $this->responsView($view, ['user' => $u, 'merchant' => $u->merchant]);
    }

    public function update(Request $r)
    {
        $u = $r->user();
        $m = $u->merchant;
        $r->merge(['telepon' => $r->filled('telepon') ? LoginNormalizer::normalize($r->input('telepon')) : null]);

        $aturan = ['telepon' => ['nullable', 'string', 'max:20', Rule::unique('users', 'telepon')->ignore($u->id)]];
        $identitasBebas = ! $m || ! $m->terverifikasi();
        if ($identitasBebas) {
            $aturan['nama'] = 'required|string|max:100';
        }
        if ($m) {
            $aturan += ['alamat' => 'required|string', 'whatsapp' => 'nullable|string|max:20', 'komoditas' => 'nullable|string|max:100'];
            if ($identitasBebas) {
                $aturan['nik'] = ['required', 'digits:16', Rule::unique('merchants', 'nik')->ignore($m->id)];
                $aturan['foto_ktp'] = 'nullable|image|mimes:jpg,jpeg,png|max:4096';
            }
        }
        $d = $r->validate($aturan);

        $ktpLama = null;
        DB::transaction(function () use ($u, $m, $d, $r, $identitasBebas, &$ktpLama) {
            $u->update(['telepon' => $d['telepon'] ?? null] + ($identitasBebas ? ['nama' => $d['nama']] : []));
            if (! $m) {
                AuditLogger::catat('profil.diperbarui', $u);

                return;
            }
            $lama = $m->only(['nama', 'nik', 'alamat', 'whatsapp', 'komoditas', 'status_verifikasi']);
            $ubah = ['alamat' => $d['alamat'], 'whatsapp' => $d['whatsapp'] ?? null, 'komoditas' => $d['komoditas'] ?? null];
            if ($identitasBebas) {
                $ubah += ['nama' => $d['nama'], 'nik' => $d['nik']];
                if ($r->hasFile('foto_ktp')) {
                    $ktpLama = $m->foto_ktp;
                    $ubah['foto_ktp'] = Storage::disk('local')->putFile('ktp', $r->file('foto_ktp'));
                }
                if ($m->status_verifikasi === 'ditolak') { // kirim ulang untuk diverifikasi
                    $ubah += ['status_verifikasi' => 'tertunda', 'catatan_verifikasi' => null, 'diverifikasi_oleh' => null, 'diverifikasi_pada' => null];
                }
            }
            $m->update($ubah);
            AuditLogger::catat('profil.diperbarui', $m, $lama, $m->only(['nama', 'nik', 'alamat', 'whatsapp', 'komoditas', 'status_verifikasi']));
        });
        if ($ktpLama) {
            Storage::disk('local')->delete($ktpLama);
        }

        $pesan = ($m && $m->fresh()->status_verifikasi === 'tertunda' && $identitasBebas)
            ? 'Profil disimpan. Data Anda menunggu verifikasi Admin Pasar.' : 'Profil disimpan.';

        return $this->responsBerhasil($pesan, ['user' => $u->fresh()->load('merchant', 'market')]);
    }

    public function sandi(Request $r)
    {
        $d = $r->validate([
            'sandi_lama' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:sandi_lama',
        ]);
        $r->user()->update(['kata_sandi' => $d['password']]);
        DB::table('api_tokens')->where('id_pengguna', $r->user()->id)->delete();
        AuditLogger::catat('akun.ganti_sandi', $r->user());

        return $this->responsBerhasil('Kata sandi diganti.');
    }
}
