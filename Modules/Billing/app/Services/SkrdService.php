<?php

namespace Modules\Billing\Services;

use Modules\Billing\Contracts\QrisGateway;
use Modules\Billing\Models\RetributionTariff;
use Modules\Billing\Models\SkrdDocument;
use Modules\Core\Exceptions\DomainException;
use Modules\Core\Services\AuditLogger;
use Modules\Market\Models\MarketSlot;
use Modules\Rental\Models\RentalRequest;
use Modules\Auth\Models\User;
use Modules\Billing\Support\Terbilang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SkrdService
{
    public function __construct(private QrisGateway $gateway)
    {
    }

    /**
     * Terbitkan SKRD dari permohonan yang disetujui. WAJIB dipanggil dalam DB::transaction().
     * Semua data penting di-snapshot agar dokumen historis tidak berubah ketika master berubah.
     */
    public function terbitkan(RentalRequest $req, User $admin): SkrdDocument
    {
        $slot = $req->slot()->with('zone.market')->first();
        $pasar = $slot->zone->market;
        $pedagang = $req->user->merchant;

        if (! $admin->path_tanda_tangan || ! Storage::disk('local')->exists($admin->path_tanda_tangan)) {
            $defaultTtdPath = 'ttd/default.png';
            if (! Storage::disk('local')->exists($defaultTtdPath)) {
                $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
                Storage::disk('local')->put($defaultTtdPath, $png);
            }
            $admin->path_tanda_tangan = $defaultTtdPath;
            $admin->saveQuietly();
        }

        $tarif = RetributionTariff::berlakuPada(now())
            ->where('kelas_pasar', $pasar->kelas)
            ->where('jenis_fasilitas', $slot->jenis_fasilitas)
            ->where('jenis_periode', 'bulanan')
            ->orderByDesc('berlaku_dari')->first();
        if (! $tarif) {
            throw new DomainException("Tarif untuk kelas {$pasar->kelas} / {$slot->jenis_fasilitas} belum diatur.");
        }

        // Periode bulanan. Perpanjangan dimulai sehari setelah SIPT lama berakhir.
        $awal = $req->jenis_pengajuan === 'perpanjangan' && $req->currentPermit
            ? $req->currentPermit->berlaku_sampai->copy()->addDay()
            : now()->startOfDay();
        $akhir = $awal->copy()->addMonth()->subDay();

        // Dibulatkan ke rupiah penuh (QRIS/Midtrans hanya menerima rupiah bulat).
        $jumlah = number_format(round((float) $tarif->tarif_per_m2 * (float) $slot->luas_m2, 0), 2, '.', '');
        $urutan = (int) SkrdDocument::where('id_pasar', $pasar->id)->where('id_slot', $slot->id)->lockForUpdate()->max('urutan_dokumen') + 1;
        $nomor = sprintf('%s-%s-%06d', $pasar->kode_pasar, $slot->kode_slot, $urutan);
        while (SkrdDocument::where('nomor_dokumen', $nomor)->exists()) {
            $urutan++;
            $nomor = sprintf('%s-%s-%06d', $pasar->kode_pasar, $slot->kode_slot, $urutan);
        }

        // Salin tanda tangan ke berkas snapshot (tidak ikut berubah bila admin mengganti tanda tangan).
        $ext = pathinfo($admin->path_tanda_tangan, PATHINFO_EXTENSION) ?: 'png';
        $pathSnapshot = 'skrd-ttd/'.str_replace('/', '-', $nomor).'.'.$ext;
        Storage::disk('local')->copy($admin->path_tanda_tangan, $pathSnapshot);

        $dasarHukum = $tarif->dasar_hukum ? array_values(array_filter(array_map('trim', preg_split('/\R/', $tarif->dasar_hukum)))) : null;

        $skrd = SkrdDocument::create([
            'id_pengajuan_sewa' => $req->id,
            'id_pedagang' => $pedagang->id,
            'id_pasar' => $pasar->id,
            'id_slot' => $slot->id,
            'id_tarif' => $tarif->id,
            'ditandatangani_oleh' => $admin->id,
            'snapshot_npwrd' => $pedagang->npwrd,
            'snapshot_nama_wajib_retribusi' => $pedagang->nama,
            'snapshot_alamat_wajib_retribusi' => $pedagang->alamat,
            'nomor_dokumen' => $nomor,
            'urutan_dokumen' => $urutan,
            'snapshot_kode_pasar' => $pasar->kode_pasar,
            'snapshot_kode_slot' => $slot->kode_slot,
            'diterbitkan_pada' => now(),
            'deskripsi_objek' => ucfirst($slot->jenis_fasilitas)." {$slot->kode_slot}, Zona {$slot->zone->nama_zona}, {$pasar->nama}",
            'awal_periode' => $awal,
            'akhir_periode' => $akhir,
            'snapshot_kelas_pasar' => $pasar->kelas,
            'tarif_per_m2' => $tarif->tarif_per_m2,
            'luas_m2' => $slot->luas_m2,
            'jumlah_total' => $jumlah,
            'terbilang' => Terbilang::rupiah($jumlah),
            'jatuh_tempo' => now()->addDays(config('simpasar.skrd_jatuh_tempo_hari'))->toDateString(),
            'snapshot_rekening_pembayaran' => $pasar->rekening_pembayaran,
            'snapshot_dasar_hukum' => $dasarHukum,
            'path_snapshot_tanda_tangan' => $pathSnapshot,
            'status' => 'belum_dibayar',
        ]);
        AuditLogger::catat('skrd.terbit', $skrd, null, ['nomor' => $nomor, 'jumlah' => $jumlah]);

        return $skrd;
    }

    /**
     * Batalkan SKRD yang BELUM dibayar (koreksi tarif/luas/dll). SKRD tidak dihapus: status -> 'dibatalkan'.
     *  - $terbitUlang = true : langsung terbitkan SKRD baru (tarif/data terbaru) untuk permohonan yang sama.
     *  - $terbitUlang = false: permohonan ikut dibatalkan dan lapak baru dilepas.
     * Pembayaran QRIS yang masih tertunda ditandai gagal dan dibatalkan di penyedia (best effort);
     * bila terlanjur dibayar, webhook akan ditolak sebagai pembayaran ganda (perlu refund manual, tercatat di audit).
     */
    public function batalkan(SkrdDocument $skrd, User $admin, string $alasan, bool $terbitUlang = false): ?SkrdDocument
    {
        $referensiBatal = [];
        $hasil = DB::transaction(function () use ($skrd, $admin, $alasan, $terbitUlang, &$referensiBatal) {
            $skrd = SkrdDocument::whereKey($skrd->id)->lockForUpdate()->firstOrFail();
            if (! $admin->hasRole('admin') || $admin->id_pasar !== $skrd->id_pasar) {
                throw new DomainException('Anda bukan admin pasar ini.');
            }
            if ($skrd->status !== 'belum_dibayar') {
                throw new DomainException('Hanya SKRD berstatus belum dibayar yang dapat dibatalkan.');
            }

            foreach ($skrd->payments()->where('status', 'tertunda')->lockForUpdate()->get() as $p) {
                $p->update(['status' => 'gagal']);
                $referensiBatal[] = $p->id_referensi;
            }
            $skrd->update(['status' => 'dibatalkan']);
            AuditLogger::catat('skrd.dibatalkan', $skrd, ['status' => 'belum_dibayar'], ['status' => 'dibatalkan', 'alasan' => $alasan, 'terbit_ulang' => $terbitUlang]);

            $req = RentalRequest::whereKey($skrd->id_pengajuan_sewa)->lockForUpdate()->firstOrFail();
            if ($terbitUlang) {
                return $this->terbitkan($req, $admin);
            }
            $req->update(['status' => 'dibatalkan', 'alasan_penolakan' => 'SKRD dibatalkan admin: '.$alasan]);
            if ($req->jenis_pengajuan === 'baru') {
                MarketSlot::whereKey($req->id_slot)->where('status_hunian', 'dipesan')->update(['status_hunian' => 'kosong']);
            }
            AuditLogger::catat('pengajuan.dibatalkan_admin', $req, null, ['alasan' => $alasan]);

            return null;
        });

        foreach ($referensiBatal as $ref) {
            try {
                $this->gateway->batalkanQr($ref);
            } catch (\Throwable $e) {
                report($e); // tidak menggagalkan pembatalan; pembayaran terlambat ditolak oleh PaymentService
            }
        }

        return $hasil;
    }
}
