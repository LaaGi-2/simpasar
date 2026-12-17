<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aturan bisnis yang tidak bisa dijamin oleh ERD saja (khusus MariaDB 10.6+).
 *  - CHECK constraint pada nominal/tanggal.
 *  - 1 pedagang hanya boleh punya 1 SIPT berstatus 'aktif' (kolom virtual + UNIQUE).
 *  - 1 pedagang hanya boleh punya 1 permohonan 'tertunda' pada satu waktu.
 *  - 1 lapak hanya boleh punya 1 permohonan 'tertunda' pada satu waktu.
 *  - 1 SKRD hanya boleh punya 1 pembayaran 'berhasil'.
 * UNIQUE pada kolom virtual mengabaikan NULL, sehingga berfungsi sebagai "unique bersyarat".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $statements = [
                // Partial unique indexes (SQLite treats NULLs as distinct in unique indexes,
                // so filtering with WHERE enforces uniqueness only when the condition holds)
                "CREATE UNIQUE INDEX uq_permit_satu_aktif_per_pedagang ON permits (id_pedagang) WHERE status = 'aktif'",
                "CREATE UNIQUE INDEX uq_request_satu_tertunda_per_pengguna ON rental_requests (id_pengguna) WHERE status = 'tertunda'",
                "CREATE UNIQUE INDEX uq_request_satu_tertunda_per_slot ON rental_requests (id_slot) WHERE status = 'tertunda'",
                "CREATE UNIQUE INDEX uq_payment_satu_berhasil_per_skrd ON retribution_payments (id_skrd) WHERE status = 'berhasil'",
            ];

            foreach ($statements as $sql) {
                DB::statement($sql);
            }

            return;
        }

        // MySQL / MariaDB
        $statements = [
            "ALTER TABLE retribution_tariffs ADD CONSTRAINT chk_tariff_rate_positive CHECK (tarif_per_m2 >= 0)",
            "ALTER TABLE retribution_tariffs ADD CONSTRAINT chk_tariff_dates CHECK (berlaku_sampai IS NULL OR berlaku_sampai >= berlaku_dari)",
            "ALTER TABLE skrd_documents ADD CONSTRAINT chk_skrd_period CHECK (akhir_periode >= awal_periode)",
            "ALTER TABLE skrd_documents ADD CONSTRAINT chk_skrd_amount CHECK (jumlah_total >= 0)",
            "ALTER TABLE skrd_documents ADD CONSTRAINT chk_skrd_area CHECK (luas_m2 > 0)",
            "ALTER TABLE retribution_payments ADD CONSTRAINT chk_payment_amount CHECK (jumlah >= 0)",
            "ALTER TABLE permits ADD CONSTRAINT chk_permit_dates CHECK (berlaku_sampai >= berlaku_dari)",
            "ALTER TABLE ledger_entries ADD CONSTRAINT chk_ledger_amount CHECK (jumlah >= 0)",

            "ALTER TABLE permits ADD COLUMN kunci_pedagang_aktif BIGINT UNSIGNED AS (IF(status = 'aktif', id_pedagang, NULL)) VIRTUAL",
            "ALTER TABLE permits ADD UNIQUE KEY uq_permit_satu_aktif_per_pedagang (kunci_pedagang_aktif)",

            "ALTER TABLE rental_requests ADD COLUMN kunci_pengguna_tertunda BIGINT UNSIGNED AS (IF(status = 'tertunda', id_pengguna, NULL)) VIRTUAL",
            "ALTER TABLE rental_requests ADD UNIQUE KEY uq_request_satu_tertunda_per_pengguna (kunci_pengguna_tertunda)",
            "ALTER TABLE rental_requests ADD COLUMN kunci_slot_tertunda BIGINT UNSIGNED AS (IF(status = 'tertunda', id_slot, NULL)) VIRTUAL",
            "ALTER TABLE rental_requests ADD UNIQUE KEY uq_request_satu_tertunda_per_slot (kunci_slot_tertunda)",

            "ALTER TABLE retribution_payments ADD COLUMN kunci_skrd_berhasil BIGINT UNSIGNED AS (IF(status = 'berhasil', id_skrd, NULL)) VIRTUAL",
            "ALTER TABLE retribution_payments ADD UNIQUE KEY uq_payment_satu_berhasil_per_skrd (kunci_skrd_berhasil)",
        ];

        foreach ($statements as $sql) {
            DB::statement($sql);
        }
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE retribution_payments DROP INDEX uq_payment_satu_berhasil_per_skrd, DROP COLUMN kunci_skrd_berhasil');
        DB::statement('ALTER TABLE rental_requests DROP INDEX uq_request_satu_tertunda_per_slot, DROP INDEX uq_request_satu_tertunda_per_pengguna, DROP COLUMN kunci_slot_tertunda, DROP COLUMN kunci_pengguna_tertunda');
        DB::statement('ALTER TABLE permits DROP INDEX uq_permit_satu_aktif_per_pedagang, DROP COLUMN kunci_pedagang_aktif');
    }
};
