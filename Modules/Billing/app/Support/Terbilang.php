<?php

namespace Modules\Billing\Support;

/** Angka -> kalimat bahasa Indonesia, mis. 1.250.000 => "satu juta dua ratus lima puluh ribu rupiah". */
class Terbilang
{
    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function rupiah(int|float|string $angka): string
    {
        $bulat = (int) floor((float) $angka);
        $kata = $bulat === 0 ? 'nol' : trim(preg_replace('/\s+/', ' ', self::angka($bulat)));

        return ucfirst($kata).' rupiah';
    }

    public static function angka(int $n): string
    {
        return match (true) {
            $n < 12 => self::SATUAN[$n],
            $n < 20 => self::SATUAN[$n - 10].' belas',
            $n < 100 => self::SATUAN[intdiv($n, 10)].' puluh '.self::angka($n % 10),
            $n < 200 => 'seratus '.self::angka($n - 100),
            $n < 1000 => self::SATUAN[intdiv($n, 100)].' ratus '.self::angka($n % 100),
            $n < 2000 => 'seribu '.self::angka($n - 1000),
            $n < 1_000_000 => self::angka(intdiv($n, 1000)).' ribu '.self::angka($n % 1000),
            $n < 1_000_000_000 => self::angka(intdiv($n, 1_000_000)).' juta '.self::angka($n % 1_000_000),
            $n < 1_000_000_000_000 => self::angka(intdiv($n, 1_000_000_000)).' miliar '.self::angka($n % 1_000_000_000),
            default => self::angka(intdiv($n, 1_000_000_000_000)).' triliun '.self::angka($n % 1_000_000_000_000),
        };
    }
}
