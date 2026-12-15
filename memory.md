# memory.md — Konteks Proyek SIMPASAR (baca ini PERTAMA saat melanjutkan)

## Ringkasan
SIMPASAR = sistem informasi pasar: registrasi pedagang + verifikasi KTP → sewa lapak baru (NPWRD/SKRD otomatis)
atau perpanjangan (persetujuan admin) → bayar via Midtrans Snap → SIPT terbit. Laravel 13, PHP 8.3+, MariaDB 10.6+, Spatie Permission ^8.
Sumber kebenaran alur: `docs/penjelasan_skema_database_simpasar.md`. Skema asli: `docs/simpasar_schema_asli.sql`.

## STATUS JUJUR
Proyek memakai Laravel 13, PHP 8.3+, dan `nwidart/laravel-modules` 13.x. Routes, Composer autoloading,
module class loading, model relations, dan service bindings sudah diverifikasi. Full PHPUnit lulus: 44 tests dan
225 assertions. Integrasi Midtrans BELUM diuji ke sandbox sungguhan.

## Keputusan desain
- Role lewat **Spatie**: `pedagang`, `admin`, `super_admin` (guard web). Kolom `users.peran` DIHAPUS.
  `users.id_pasar` tetap: pasar milik Admin; NULL untuk Super Admin & pedagang.
- Nama tabel Inggris, kolom & nilai ENUM Indonesia (sesuai dokumen). Timestamp: `dibuat_pada`/`diperbarui_pada`
  (macro `Blueprint::jejak()` di AppServiceProvider; konstanta CREATED_AT/UPDATED_AT di `Modules/Core` BaseModel).
- Model user ada di `Modules\Auth\Models\User`. Morph type Spatie tetap memakai nilai lama `App\Models\User` agar
  role yang sudah tersimpan tetap terbaca.
- Password di kolom `kata_sandi` (`getAuthPasswordName()`), cast `hashed`.
- Session/cache = file, queue = sync (tanpa tabel tambahan). Tanpa Vite/npm: CSS inline di layout.
- **Desain (sesi 2)**: palet dari mockup Login (Android/Desktop): peach `#EEB585`, oranye aksi `#FD7E14`, oranye lengkung
  `#F48A33`, krem input `#FFF5EA`; font Poppins; tombol & input berbentuk pil, kartu radius 20px. Semua CSS di
  `public/assets/simpasar.css` (variabel `:root`, ada mode gelap). Layout: `layouts/app` (topbar oranye + sidebar),
  `layouts/guest` (halaman masuk/daftar/lupa sandi meniru mockup; aset `public/assets/logo.svg` & `market-illustration.png`).
  Ikon = Lucide lewat komponen `<x-icon name="..."/>` (`resources/views/components/icon.blade.php`, SVG inline, tanpa npm;
  tambah ikon dengan menyalin isi SVG dari lucide.dev ke array `$paths`).
- Login memakai satu kolom **No. Telp ATAU Email** (field `login`), dibatasi 5 gagal/menit per akun+IP.
- Pembayaran: satu provider produksi, Midtrans Snap (redirect, webhook, status, pembatalan); driver `fake` hanya dev/test.
  Gunakan `PAYMENT_DRIVER`, `PAYMENT_WEBHOOK_SECRET`, `PAYMENT_EXPIRY_MINUTES`, dan `MIDTRANS_*`. Midtrans webhook
  diverifikasi dengan `signature_key` (SHA512) di `/webhook/midtrans`. Snap kembali melalui `/pembayaran/selesai`,
  lalu membuka SKRD dan menyinkronkan status. `fake` dilarang di APP_ENV=production.
- **Nominal SKRD dibulatkan ke rupiah penuh** (syarat Midtrans) di `Modules\Billing\Services\SkrdService::terbitkan`.
- PDF SKRD/SIPT: `Modules\Billing\Services\PdfService` (dompdf langsung, tanpa wrapper Laravel) +
  view `Modules/Billing/resources/views/pdf/*`; tanda tangan disematkan data URI.
- Berkas sensitif (KTP, tanda tangan, foto laporan, snapshot TTD SKRD) di disk **local (private)**,
  dilayani lewat `FileController` dengan otorisasi.

## Perubahan skema vs `simpasar_schema_asli.sql`
1. `users.peran` dihapus (diganti Spatie) + `remember_token`.
2. `merchants.catatan_verifikasi` (alasan tolak KTP).
3. `skrd_documents.snapshot_nama_wajib_retribusi`, `snapshot_alamat_wajib_retribusi` (penjelasan meminta snapshot ini).
4. Constraint bersyarat via kolom VIRTUAL + UNIQUE (migrasi 000005):
   1 SIPT aktif/pedagang · 1 permohonan tertunda/pengguna · 1 permohonan tertunda/lapak · 1 pembayaran berhasil/SKRD.
   Migrasi 000006: `skrd_documents.id_pengajuan_sewa` TIDAK lagi UNIQUE; diganti 1 SKRD non-`dibatalkan` per permohonan
   (supaya SKRD bisa dibatalkan lalu diterbitkan ulang). `RentalRequest::skrd()` = SKRD terbaru, `skrdDocuments()` = semua.
   Migrasi 000007: tabel `password_reset_tokens` (email, token SHA-256, dibuat_pada).
5. Tabel Spatie (roles, permissions, dst.) dari `vendor:publish` — BUKAN ditulis manual.

## Aturan bisnis yang SUDAH diimplementasi (lihat `Modules/Rental`, `Modules/Billing`, dan feature module terkait)
- Pengajuan baru: transaksi + lockForUpdate slot → `dipesan`, lalu NPWRD dan SKRD terbit otomatis. Perpanjangan: lapak tetap `dihuni` dan menunggu persetujuan admin.
- Persetujuan perpanjangan: terbitkan NPWRD (permanen, jika belum ada) + SKRD (snapshot tarif, kelas, rekening, dasar hukum, salinan TTD). Admin harus sudah unggah TTD.
- SKRD immutable (model menolak update selain `status`, tidak bisa dihapus). Ledger append-only.
- Pembayaran: banyak percobaan; webhook idempoten + verifikasi signature + cek nominal; sukses → SKRD `dibayar`,
  ledger kredit, SIPT terbit (SIPT lama → `kedaluwarsa`, ditautkan `id_izin_sebelumnya`), slot `dihuni`.
- Command `simpasar:kedaluwarsa` (terjadwal harian): pembayaran/SKRD/SIPT kedaluwarsa, slot dilepas.
- Batalkan SKRD (hanya `belum_dibayar`, oleh admin pasar yang sama): status → `dibatalkan`, pembayaran tertunda → `gagal`
  (+ batalkan di penyedia, best effort). Opsi "terbitkan ulang" = SKRD baru dengan tarif/data terkini untuk permohonan yang sama;
  tanpa terbit ulang, permohonan ikut `dibatalkan` dan lapak baru dilepas. Pembayaran yang terlanjur masuk setelah batal →
  `ditolak_ganda` + audit `pembayaran.ganda_perlu_refund` (refund manual).
- Profil (`/profil`): pedagang terverifikasi hanya boleh ubah telepon/WA/alamat/komoditas; nama/NIK/KTP terkunci. Status
  tertunda/ditolak: semua boleh diubah + unggah ulang KTP (berkas lama dihapus); saat ditolak, menyimpan = kirim ulang verifikasi.
  Ganti sandi butuh sandi lama. Lupa sandi: tautan email (`ResetSandiMail`, berlaku `RESET_SANDI_MENIT`, sekali pakai).
- Hapus akun: Admin mengajukan, Super Admin memutuskan; disetujui = akun dinonaktifkan (bukan hapus fisik).
- Audit log dicatat di semua aksi penting (`Modules\Core\Services\AuditLogger::catat`).

## Implementasi pembayaran
Pembayaran memakai satu gateway Midtrans Snap redirect, webhook signature, cek status, dan pembatalan; driver fake hanya
untuk lokal/test. QR-renderer dan dependency QR yang tidak lagi dipakai sudah dihapus. UI halaman tidak diubah.
Midtrans Snap unit tests lulus; lihat STATUS JUJUR untuk hasil suite lainnya.

- **Tampilan pedagang** (mockup Android): layout `layouts/pedagang` + `public/assets/pedagang.css` (semua aturan diawali `.pd`),
  navigasi bawah Beranda/Tagihan/Laporan/Profil. Admin & Super Admin tetap `layouts/app`. Rute baru: `pedagang.tagihan`,
  `pedagang.laporan.create`. Judul laporan disimpan sebagai baris pertama `facility_reports.deskripsi` (belum ada kolomnya).

## Fitur aplikasi
cetak SKRD/SIPT PDF · edit profil/unggah ulang KTP · reset & ganti sandi · rate limit login ·
UI batalkan/terbitkan ulang SKRD + daftar SKRD admin (`/admin/skrd`) · redesain UI + ikon Lucide · feature test (tests/Feature).

## TODO (urut prioritas)
1. Jalankan semuanya, perbaiki bug (lihat STATUS JUJUR). Uji Midtrans sandbox: isi MIDTRANS_SERVER_KEY, PAYMENT_DRIVER=midtrans,
   set Payment Notification URL ke `{APP_URL}/webhook/midtrans` dan Snap Finish Redirect URL ke `{APP_URL}/pembayaran/selesai`
   (perlu URL publik), bayar lewat simulator Midtrans.
2. Super: nonaktifkan admin, laporan keuangan (filter/ekspor); Admin: filter laporan fasilitas.
3. **Tarif di `TariffSeeder` hanya CONTOH, bukan angka resmi** — ganti lewat Super Admin > Tarif sesuai Perda.
4. Konfirmasi ke instansi: format NPWRD & nomor SKRD/SIPT, aturan tarif & periode, siapa berwenang verifikasi KTP
   (saat ini semua Admin Pasar boleh), refund bila pembayaran ganda (saat ini hanya dicatat di audit), dan kop/format resmi
   SKRD & SIPT (PDF sekarang desain sederhana).
5. Notifikasi WhatsApp/email untuk SKRD terbit & pembayaran; reset sandi lewat WhatsApp bila diinginkan.
6. Halaman pembayaran otomatis menyegar (polling) setelah QR dibayar; verifikasi keaslian SIPT lewat QR/URL publik.

## Konvensi
- Logika bisnis dan model baru masuk ke modul domain terkait; controller tipis. Pelanggaran aturan bisnis →
  `Modules\Core\Exceptions\DomainException`.
- Operasi kritis selalu dalam `DB::transaction()`.
- Setiap folder penting punya `README.md` — perbarui bila menambah file.
- Jangan pakai FLOAT untuk uang (DECIMAL + bcmath/string).
