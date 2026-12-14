@extends('layouts.app')
@section('judul', 'Tanda Tangan')
@section('isi')
    <section class="card signature-form" aria-labelledby="signature-title">
        <header class="signature-form__header">
            <p class="signature-form__eyebrow">Pengaturan dokumen</p>
            <h1 id="signature-title">Tanda tangan admin</h1>
            <p class="signature-form__description">Tanda tangan ini digunakan pada SKRD yang Anda terbitkan. Menggantinya
                tidak mengubah SKRD yang sudah terbit.</p>
        </header>

        @if ($hasSignature)
            <section class="signature-form__preview" aria-labelledby="signature-preview-title">
                <div class="signature-form__preview-frame">
                    <img src="{{ route('admin.ttd.preview') }}" alt="Tanda tangan admin yang tersimpan">
                </div>
            </section>
        @endif

        <form class="signature-form__upload" method="post" action="{{ route('admin.ttd.update') }}"
            enctype="multipart/form-data">
            @csrf
            <div class="signature-form__field">
                <label for="tanda-tangan">Unggah gambar tanda tangan</label>
                <p id="tanda-tangan-help" class="signature-form__hint">Gunakan file PNG atau JPG, ukuran maksimal 1 MB.</p>
                <input id="tanda-tangan" type="file" name="tanda_tangan" accept="image/png,image/jpeg"
                    aria-describedby="tanda-tangan-help" required>
            </div>
            <button class="btn">Simpan tanda tangan</button>
        </form>
    </section>
@endsection
