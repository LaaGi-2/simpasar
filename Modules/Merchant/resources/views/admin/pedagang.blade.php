@extends('layouts.app')
@section('judul', 'Verifikasi Pedagang')
@section('isi')
    <h1>Pedagang</h1>
    <nav class="segmented-filter" aria-label="Filter status verifikasi">
        @foreach (['tertunda', 'terverifikasi', 'ditolak', 'semua'] as $s)
            <a class="btn sm {{ $status === $s ? '' : 'o' }}" href="?status={{ $s }}"
                @if ($status === $s) aria-current="page" @endif>
                {{ ucfirst($s) }}
            </a>
        @endforeach
    </nav>

    <div class="card tbl">
        <table>
            <thead>
                <tr>
                    <th>Nama / NIK</th>
                    <th>Kontak</th>
                    <th>KTP</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($list as $m)
                    <tr>
                        <td>
                            {{ $m->nama }}<br>
                            <span class="muted number">
                                {{ substr($m->nik, 0, 4) }}{{ str_repeat('•', max(0, strlen($m->nik) - 8)) }}{{ substr($m->nik, -4) }}
                            </span><br>
                            <span class="muted number">{{ $m->npwrd }}</span>
                        </td>
                        <td>{{ $m->user->email }}<br>{{ $m->whatsapp }}</td>
                        <td><a href="{{ route('berkas.ktp', $m) }}" target="_blank">Lihat KTP</a></td>
                        <td>
                            <span class="badge {{ $m->status_verifikasi === 'terverifikasi' ? 'ok2' : ($m->status_verifikasi === 'ditolak' ? 'bad' : 'warn') }}">
                                {{ $m->status_verifikasi }}
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                @if ($m->status_verifikasi === 'tertunda')
                                    <form method="post" action="{{ route('admin.verifikasi', $m) }}">
                                        @csrf
                                        <input type="hidden" name="aksi" value="terima">
                                        <button class="btn">Setujui KTP</button>
                                    </form>

                                    <button class="btn o sm" type="button" aria-haspopup="dialog"
                                        data-dialog-open="modal-tolak-{{ $m->id }}">Tolak</button>
                                    <dialog class="action-modal" id="modal-tolak-{{ $m->id }}"
                                        aria-labelledby="modal-tolak-title-{{ $m->id }}"
                                        aria-describedby="modal-tolak-description-{{ $m->id }}">
                                        <div class="action-modal__header">
                                            <div>
                                                <h2 id="modal-tolak-title-{{ $m->id }}">Tolak verifikasi KTP</h2>
                                                <p id="modal-tolak-description-{{ $m->id }}">
                                                    Berikan alasan penolakan untuk {{ $m->nama }}.
                                                </p>
                                            </div>
                                            <button class="action-modal__close" type="button" aria-label="Tutup"
                                                data-dialog-close>&times;</button>
                                        </div>
                                        <form method="post" action="{{ route('admin.verifikasi', $m) }}">
                                            @csrf
                                            <input type="hidden" name="aksi" value="tolak">
                                            <label for="alasan-tolak-{{ $m->id }}">Alasan penolakan</label>
                                            <textarea id="alasan-tolak-{{ $m->id }}" name="catatan"
                                                maxlength="500" placeholder="Tuliskan alasan penolakan" required autofocus></textarea>
                                            <div class="action-modal__buttons">
                                                <button class="btn o sm" type="button" data-dialog-close>Batal</button>
                                                <button class="btn d sm" type="submit">Konfirmasi penolakan</button>
                                            </div>
                                        </form>
                                    </dialog>
                                @endif

                                <button class="btn o sm" type="button" aria-haspopup="dialog"
                                    data-dialog-open="modal-hapus-{{ $m->id }}">Ajukan hapus akun</button>
                                <dialog class="action-modal" id="modal-hapus-{{ $m->id }}"
                                    aria-labelledby="modal-hapus-title-{{ $m->id }}"
                                    aria-describedby="modal-hapus-description-{{ $m->id }}">
                                    <div class="action-modal__header">
                                        <div>
                                            <h2 id="modal-hapus-title-{{ $m->id }}">Ajukan penghapusan akun</h2>
                                            <p id="modal-hapus-description-{{ $m->id }}">
                                                Jelaskan alasan penghapusan akun {{ $m->nama }}.
                                            </p>
                                        </div>
                                        <button class="action-modal__close" type="button" aria-label="Tutup"
                                            data-dialog-close>&times;</button>
                                    </div>
                                    <form method="post" action="{{ route('admin.hapus', $m) }}">
                                        @csrf
                                        <label for="alasan-hapus-{{ $m->id }}">Alasan penghapusan akun</label>
                                        <textarea id="alasan-hapus-{{ $m->id }}" name="alasan" maxlength="500"
                                            placeholder="Tuliskan alasan penghapusan akun" required autofocus></textarea>
                                        <div class="action-modal__buttons">
                                            <button class="btn o sm" type="button" data-dialog-close>Batal</button>
                                            <button class="btn sm" type="submit">Kirim permohonan</button>
                                        </div>
                                    </form>
                                </dialog>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="empty-state" colspan="5">Tidak ada pedagang untuk status ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $list->links() }}
@endsection
