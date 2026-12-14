<?php

namespace Database\Seeders;

use Modules\Billing\Models\RetributionTariff;
use Illuminate\Database\Seeder;

/** CONTOH tarif (bukan angka resmi). Ganti sesuai Perda setempat lewat menu Super Admin > Tarif. */
class TariffSeeder extends Seeder
{
    public function run(): void
    {
        $dasar = "Contoh: Perda Retribusi Pelayanan Pasar (ganti dengan dasar hukum resmi)";
        foreach (['I' => 1.0, 'II' => 0.8, 'III' => 0.6] as $kelas => $f) {
            foreach (['toko' => 10000, 'kios' => 8000, 'los' => 5000, 'pelataran' => 3000] as $jenis => $tarif) {
                RetributionTariff::firstOrCreate(
                    ['kelas_pasar' => $kelas, 'jenis_fasilitas' => $jenis, 'jenis_periode' => 'bulanan', 'berlaku_dari' => '2026-01-01'],
                    ['tarif_per_m2' => $tarif * $f, 'dasar_hukum' => $dasar]
                );
            }
        }
    }
}
