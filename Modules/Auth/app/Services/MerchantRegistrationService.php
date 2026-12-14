<?php

namespace Modules\Auth\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Models\User;
use Modules\Core\Services\AuditLogger;

class MerchantRegistrationService
{
    public function register(array $data, UploadedFile $fotoKtp): User
    {
        return DB::transaction(function () use ($data, $fotoKtp) {
            $user = User::create([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'telepon' => $data['telepon'] ?? null,
                'kata_sandi' => $data['password'],
                'status' => 'aktif',
            ]);
            $user->assignRole('pedagang');
            $merchant = $user->merchant()->create([
                'nik' => $data['nik'],
                'nama' => $data['nama'],
                'alamat' => $data['alamat'],
                'whatsapp' => $data['whatsapp'] ?? null,
                'komoditas' => $data['komoditas'] ?? null,
                'foto_ktp' => Storage::disk('local')->putFile('ktp', $fotoKtp),
            ]);
            AuditLogger::catat('pedagang.registrasi', $merchant);

            return $user;
        });
    }
}
