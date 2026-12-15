<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retribution_payments', function (Blueprint $table) {
            $table->renameColumn('kode_qr', 'url_pembayaran');
            $table->renameColumn('dibuat_pada_qris', 'dimulai_pada');
        });
    }

    public function down(): void
    {
        Schema::table('retribution_payments', function (Blueprint $table) {
            $table->renameColumn('url_pembayaran', 'kode_qr');
            $table->renameColumn('dimulai_pada', 'dibuat_pada_qris');
        });
    }
};
