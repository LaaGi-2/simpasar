<?php

namespace Modules\Rental\Services;

use Modules\Billing\Services\PaymentService;
use Modules\Billing\Services\SkrdService;
use Modules\Core\Exceptions\DomainException;
use Modules\Core\Services\AuditLogger;
use Modules\Auth\Models\User;
use Modules\Market\Models\MarketSlot;
use Modules\Merchant\Models\Merchant;
use Modules\Rental\Models\RentalRequest;
use Modules\Billing\Models\Permit;
use Modules\Billing\Models\SkrdDocument;
use Illuminate\Support\Facades\DB;

class RentalService
{
    public function __construct(private NpwrdGenerator $npwrd, private SkrdService $skrd, private PaymentService $pay)
    {
    }

    public function sinkronkanSkrd(SkrdDocument $skrd, ?string $orderId = null): ?string
    {
        return $this->pay->sinkronkanStatus($skrd, $orderId);
    }

    /** Pedagang memilih sewa lapak baru. NPWRD otomatis dibuatkan & SKRD diterbitkan. */
    public function ajukanBaru(User $user, int $idSlot): SkrdDocument
    {
        return DB::transaction(function () use ($user, $idSlot) {
            $merchant = $this->pedagangValid($user);
            $slot = MarketSlot::whereKey($idSlot)->lockForUpdate()->firstOrFail();

            if ($slot->status_hunian !== 'kosong' || $slot->status_kondisi !== 'baik') {
                throw new DomainException('Lapak tidak tersedia.');
            }
            if ($merchant->permits()->where('status', 'aktif')->exists()) {
                throw new DomainException('Anda sudah memiliki penempatan aktif. Gunakan perpanjangan.');
            }
            $this->pastikanTanpaPengajuanBerjalan($merchant);

            // 1. Buat nomor NPWRD otomatis (random integer sepanjang 12 angka) jika belum ada
            $this->npwrd->pastikan($merchant);
            $merchant->refresh();

            // 2. Tentukan admin penandatangan pasar
            $pasar = $slot->zone->market;
            $admin = User::role('admin')->where('id_pasar', $pasar->id)->first()
                ?? User::role('super_admin')->first()
                ?? $user;

            $req = RentalRequest::create([
                'id_pengguna' => $user->id,
                'id_slot' => $slot->id,
                'jenis_pengajuan' => 'baru',
                'status' => 'disetujui',
                'disetujui_oleh' => $admin->id,
                'disetujui_pada' => now(),
            ]);
            $slot->update(['status_hunian' => 'dipesan']);
            AuditLogger::catat('pengajuan.baru', $req, null, ['id_slot' => $slot->id]);

            // 3. Terbitkan surat SKRD otomatis
            return $this->skrd->terbitkan($req, $admin);
        });
    }

    /** Perpanjangan atas SIPT aktif milik pedagang. Lapak tetap 'dihuni'. */
    public function ajukanPerpanjangan(User $user): RentalRequest
    {
        return DB::transaction(function () use ($user) {
            $merchant = $this->pedagangValid($user);
            $permit = $merchant->permits()->where('status', 'aktif')->lockForUpdate()->first();
            if (! $permit) {
                throw new DomainException('Tidak ada SIPT aktif untuk diperpanjang.');
            }
            $this->pastikanTanpaPengajuanBerjalan($merchant);

            $req = RentalRequest::create([
                'id_pengguna' => $user->id,
                'id_slot' => $permit->id_slot,
                'id_izin_saat_ini' => $permit->id,
                'jenis_pengajuan' => 'perpanjangan',
            ]);
            AuditLogger::catat('pengajuan.perpanjangan', $req, null, ['id_izin' => $permit->id]);

            return $req;
        });
    }

    /** Admin menyetujui: terbitkan NPWRD (jika belum) + SKRD. Slot tetap terkunci sampai dibayar. */
    public function setujui(RentalRequest $req, User $admin): SkrdDocument
    {
        return DB::transaction(function () use ($req, $admin) {
            $req = RentalRequest::whereKey($req->id)->lockForUpdate()->firstOrFail();
            $this->pastikanAdminBerwenang($admin, $req);
            if ($req->skrd) {
                return $req->skrd;
            }
            if ($req->status !== 'tertunda') {
                throw new DomainException('Permohonan sudah diputuskan.');
            }

            $this->npwrd->pastikan($req->user->merchant);
            $req->user->merchant->refresh();
            $req->update(['status' => 'disetujui', 'disetujui_oleh' => $admin->id, 'disetujui_pada' => now()]);
            AuditLogger::catat('pengajuan.disetujui', $req);

            return $this->skrd->terbitkan($req, $admin);
        });
    }

    public function tolak(RentalRequest $req, User $admin, string $alasan): void
    {
        DB::transaction(function () use ($req, $admin, $alasan) {
            $req = RentalRequest::whereKey($req->id)->lockForUpdate()->firstOrFail();
            $this->pastikanAdminBerwenang($admin, $req);
            if ($req->status !== 'tertunda') {
                throw new DomainException('Permohonan sudah diputuskan.');
            }
            $req->update(['status' => 'ditolak', 'alasan_penolakan' => $alasan, 'disetujui_oleh' => $admin->id, 'disetujui_pada' => now()]);
            $this->lepasSlotJikaBaru($req);
            AuditLogger::catat('pengajuan.ditolak', $req, null, ['alasan' => $alasan]);
        });
    }

    public function batalkan(RentalRequest $req, User $user): void
    {
        DB::transaction(function () use ($req, $user) {
            $req = RentalRequest::whereKey($req->id)->lockForUpdate()->firstOrFail();
            if ($req->id_pengguna !== $user->id || $req->status !== 'tertunda') {
                throw new DomainException('Permohonan tidak dapat dibatalkan.');
            }
            $req->update(['status' => 'dibatalkan']);
            $this->lepasSlotJikaBaru($req);
            AuditLogger::catat('pengajuan.dibatalkan', $req);
        });
    }

    public function lepasSlotJikaBaru(RentalRequest $req): void
    {
        if ($req->jenis_pengajuan === 'baru') {
            MarketSlot::whereKey($req->id_slot)->where('status_hunian', 'dipesan')->update(['status_hunian' => 'kosong']);
        }
    }

    private function pedagangValid(User $user): Merchant
    {
        $m = $user->merchant;
        if (! $m || ! $m->terverifikasi()) {
            throw new DomainException('Profil/KTP Anda belum terverifikasi.');
        }

        return $m;
    }

    /** Tidak boleh ada permohonan tertunda ATAU SKRD belum dibayar. */
    private function pastikanTanpaPengajuanBerjalan(Merchant $merchant): void
    {
        $tertunda = RentalRequest::where('id_pengguna', $merchant->id_pengguna)->where('status', 'tertunda')->exists();
        $skrdAktif = SkrdDocument::where('id_pedagang', $merchant->id)->where('status', 'belum_dibayar')->exists();
        if ($tertunda || $skrdAktif) {
            throw new DomainException('Masih ada permohonan atau SKRD yang belum selesai.');
        }
    }

    private function pastikanAdminBerwenang(User $admin, RentalRequest $req): void
    {
        $idPasar = $req->slot->zone->id_pasar;
        if (! $admin->hasRole('admin') || $admin->id_pasar !== $idPasar) {
            throw new DomainException('Anda bukan admin pasar ini.');
        }
    }
}
