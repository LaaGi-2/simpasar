<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class AuthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $telepon = $this->input('telepon');
        $whatsapp = $this->input('whatsapp');

        $this->merge([
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
            'telepon' => is_string($telepon) ? $this->normalisasiNomor($telepon) : $telepon,
            'whatsapp' => is_string($whatsapp) ? $this->normalisasiNomor($whatsapp) : $whatsapp,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'telepon' => ['nullable', 'string', 'regex:/^[0-9]{8,20}$/', 'unique:users,telepon'],
            'password' => 'required|string|min:8|max:255|confirmed',
            'nik' => 'required|digits:16|unique:merchants,nik',
            'alamat' => 'required|string|max:500',
            'whatsapp' => ['nullable', 'string', 'regex:/^[0-9]{8,20}$/'],
            'komoditas' => 'nullable|string|max:100',
            'foto_ktp' => 'required|image|mimes:jpg,jpeg,png|max:4096',
            'device_name' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama sesuai KTP wajib diisi.',
            'nama.max' => 'Nama sesuai KTP maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'telepon.regex' => 'No. telepon harus terdiri dari 8–20 angka.',
            'telepon.unique' => 'No. telepon ini sudah terdaftar.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus tepat 16 angka.',
            'nik.unique' => 'NIK ini sudah terdaftar.',
            'alamat.required' => 'Alamat wajib diisi.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'whatsapp.regex' => 'Nomor WhatsApp harus terdiri dari 8–20 angka.',
            'komoditas.max' => 'Komoditas maksimal 100 karakter.',
            'foto_ktp.required' => 'Foto KTP wajib diunggah.',
            'foto_ktp.image' => 'Foto KTP harus berupa gambar.',
            'foto_ktp.mimes' => 'Foto KTP harus berformat JPG atau PNG.',
            'foto_ktp.max' => 'Ukuran Foto KTP maksimal 4 MB.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Ulangi kata sandi harus sama dengan kata sandi.',
        ];
    }

    private function normalisasiNomor(string $nomor): string
    {
        return (string) preg_replace('/[\s\-\.\(\)]/', '', trim($nomor));
    }
}
