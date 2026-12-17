@extends('layouts.pedagang')
@section('judul', 'Buat Laporan')
@section('judul-halaman', 'Buat Laporan')
@section('isi')
    <section class="pd-card pd-card--grip">
        <div class="pd-person">
            <span><x-icon name="user" :size="26" /></span>
            <div>
                <h2>{{ auth()->user()->nama }}</h2>
                <p>{{ auth()->user()->telepon ?? auth()->user()->email }}</p>
            </div>
        </div>

        @if (! auth()->user()->merchant?->terverifikasi())
            <div class="err">Laporan baru dapat dikirim setelah KTP Anda diverifikasi Admin Pasar.</div>
        @endif

        <form method="post" action="{{ route('pedagang.laporan.store') }}" enctype="multipart/form-data">
            @csrf
            <label class="pd-field">
                <span>Judul Laporan</span>
                <input name="judul" value="{{ old('judul') }}" maxlength="100" required placeholder="Tuliskan Judul Laporanmu .....">
            </label>
            <label class="pd-field">
                <span>Deskripsi</span>
                <textarea name="deskripsi" rows="5" maxlength="1900" required placeholder="Tuliskan keterangan laporanmu disini...">{{ old('deskripsi') }}</textarea>
            </label>

            <div class="pd-attach">
                <span id="nama-bukti" aria-live="polite">Sematkan Bukti</span>
                <label class="btn">Tambah
                    <input id="foto" type="file" name="foto[]" accept="image/*" multiple class="sr-only">
                </label>
            </div>
            <p class="muted pd-hint">Maksimal 5 foto, masing-masing 4 MB.
                @if ($izin) Laporan untuk lapak {{ $izin->slot->kode_slot }}. @endif</p>

            <div class="pd-actions">'pedagang.laporan'
                <a href="{{ route('pedagang.laporan') }}">Kembali</a>
                <button @disabled(! auth()->user()->merchant?->terverifikasi())>Kirim</button>
            </div>'pedagang.laporan'
        </form>
    </section>
@endsection
@push('skrip')
    <script>
        document.getElementById('foto').addEventListener('change', (e) => {
            const berkas = [...e.target.files].map((f) => f.name);
            document.getElementById('nama-bukti').textContent = berkas.length ? berkas.join(', ') : 'Sematkan Bukti';
        });
    </script>
@endpush
