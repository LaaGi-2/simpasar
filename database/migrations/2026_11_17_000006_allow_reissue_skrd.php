<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agar SKRD yang dibatalkan bisa DITERBITKAN ULANG untuk permohonan yang sama:
 * UNIQUE(id_pengajuan_sewa) diganti "satu SKRD NON-dibatalkan per permohonan" (kolom virtual + UNIQUE, khusus MariaDB).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS uq_skrd_satu_aktif_per_pengajuan ON skrd_documents (id_pengajuan_sewa) WHERE status <> 'dibatalkan'");
            DB::statement('CREATE INDEX IF NOT EXISTS idx_skrd_request ON skrd_documents (id_pengajuan_sewa)');

            return;
        }

        Schema::table('skrd_documents', function (Blueprint $t) {
            $t->dropForeign(['id_pengajuan_sewa']);
            $t->dropUnique(['id_pengajuan_sewa']);
        });

        Schema::table('skrd_documents', function (Blueprint $t) {
            $t->index('id_pengajuan_sewa', 'idx_skrd_request');
            $t->foreign('id_pengajuan_sewa')->references('id')->on('rental_requests')->cascadeOnUpdate()->restrictOnDelete();
        });

        DB::statement("ALTER TABLE skrd_documents ADD COLUMN kunci_pengajuan_aktif BIGINT UNSIGNED AS (IF(status <> 'dibatalkan', id_pengajuan_sewa, NULL)) VIRTUAL");
        DB::statement('ALTER TABLE skrd_documents ADD UNIQUE KEY uq_skrd_satu_aktif_per_pengajuan (kunci_pengajuan_aktif)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE skrd_documents DROP INDEX uq_skrd_satu_aktif_per_pengajuan, DROP COLUMN kunci_pengajuan_aktif');
        Schema::table('skrd_documents', function (Blueprint $t) {
            $t->dropForeign(['id_pengajuan_sewa']);
            $t->dropIndex('idx_skrd_request');
        });
        Schema::table('skrd_documents', function (Blueprint $t) {
            $t->unique('id_pengajuan_sewa');
            $t->foreign('id_pengajuan_sewa')->references('id')->on('rental_requests')->cascadeOnUpdate()->restrictOnDelete();
        });
    }
};
