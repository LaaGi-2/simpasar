<?php

namespace Database\Seeders;

use Modules\Market\Models\Market;
use Modules\Market\Models\MarketSlot;
use Modules\Market\Models\MarketZone;
use Modules\Auth\Models\User;
use Illuminate\Database\Seeder;

/** Data demo HANYA untuk environment local. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $pasar = Market::firstOrCreate(['kode_pasar' => 'PSR-DEMO'], [
            'nama' => 'Pasar Demo', 'kelas' => 'II', 'alamat' => 'Jl. Contoh No. 1, Semarang', 'luas_m2' => 5000,
            'nama_uptd' => 'UPTD Pasar Demo', 'rekening_pembayaran' => "Bank Contoh\nNo. Rek 0000-000-000\na.n. Kas Daerah",
        ]);
        $admin = User::firstOrCreate(['email' => 'admin@simpasar.test'], [
            'nama' => 'Admin Demo', 'kata_sandi' => env('SEED_PASSWORD', 'password123'), 'id_pasar' => $pasar->id,
        ]);
        $admin->syncRoles('admin');

        $zona = MarketZone::firstOrCreate(['id_pasar' => $pasar->id, 'nama_zona' => 'Blok A'], ['deskripsi' => 'Blok utama']);
        foreach (range(1, 5) as $i) {
            MarketSlot::firstOrCreate(['id_zona' => $zona->id, 'nomor_slot' => (string) $i], [
                'kode_slot' => "A-$i", 'jenis_fasilitas' => $i <= 2 ? 'kios' : 'los', 'luas_m2' => 6 + $i,
            ]);
        }
    }
}
