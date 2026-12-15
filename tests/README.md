# tests
- `Unit/` — Terbilang, Midtrans Snap gateway (redirect, signature, dan status). Tidak butuh database.
- `Feature/` — alur sewa->SKRD->bayar->SIPT, webhook (idempoten, signature, nominal, kedaluwarsa), perpanjangan,
  batal/terbit ulang SKRD, cetak PDF, login/reset/ganti sandi/unggah ulang KTP.

Feature test WAJIB MariaDB 10.6+ (kolom VIRTUAL + UNIQUE bersyarat; jangan pakai SQLite). Buat database kosong
`simpasar_test` (nama dipaksa di `phpunit.xml`; host/user/password dari `.env`). Setiap test memakai `RefreshDatabase`
dan `Storage::fake('local')`. Helper data: `Feature/Concerns/MenyiapkanPasar`.
