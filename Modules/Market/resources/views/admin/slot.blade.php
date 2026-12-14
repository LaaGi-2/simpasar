@extends('layouts.app')
@section('judul', 'Zona & Lapak')
@section('isi')
    <h1>Zona & lapak</h1>
    <div class="page-actions">
        <button class="btn o" type="button" aria-haspopup="dialog"
            data-dialog-open="modal-tambah-zona">Tambah zona</button>
        <dialog class="action-modal" id="modal-tambah-zona" aria-labelledby="modal-tambah-zona-title"
            aria-describedby="modal-tambah-zona-description">
            <div class="action-modal__header">
                <div>
                    <h2 id="modal-tambah-zona-title">Tambah zona</h2>
                    <p id="modal-tambah-zona-description">Buat zona baru untuk mengelompokkan lapak di pasar.</p>
                </div>
                <button class="action-modal__close" type="button" aria-label="Tutup"
                    data-dialog-close>&times;</button>
            </div>
            <form method="post" action="{{ route('admin.zona.store') }}">
                @csrf
                <label for="nama_zona">Nama zona</label>
                <input id="nama_zona" name="nama_zona" value="{{ old('nama_zona') }}" required autofocus>
                <label for="deskripsi_zona">Deskripsi</label>
                <input id="deskripsi_zona" name="deskripsi" value="{{ old('deskripsi') }}">
                <div class="action-modal__buttons">
                    <button class="btn o sm" type="button" data-dialog-close>Batal</button>
                    <button class="btn sm" type="submit">Simpan zona</button>
                </div>
            </form>
        </dialog>
        @if ($zones->isNotEmpty())
            <button class="btn" type="button" aria-haspopup="dialog"
                data-dialog-open="modal-tambah-lapak">Tambah lapak</button>
            <dialog class="action-modal" id="modal-tambah-lapak" aria-labelledby="modal-tambah-lapak-title"
                aria-describedby="modal-tambah-lapak-description">
                <div class="action-modal__header">
                    <div>
                        <h2 id="modal-tambah-lapak-title">Tambah lapak</h2>
                        <p id="modal-tambah-lapak-description">Lengkapi detail lapak yang akan ditambahkan.</p>
                    </div>
                    <button class="action-modal__close" type="button" aria-label="Tutup"
                        data-dialog-close>&times;</button>
                </div>
                <form method="post" action="{{ route('admin.slot.store') }}">
                    @csrf
                    <label for="slot_zona">Zona</label>
                    <select id="slot_zona" name="id_zona">
                        @foreach ($zones as $z)
                            <option value="{{ $z->id }}" @selected(old('id_zona') == $z->id)>{{ $z->nama_zona }}</option>
                        @endforeach
                    </select>
                    <label for="kode_slot">Kode</label>
                    <input id="kode_slot" name="kode_slot" value="{{ old('kode_slot') }}" required>
                    <label for="nomor_slot">Nomor</label>
                    <input id="nomor_slot" name="nomor_slot" value="{{ old('nomor_slot') }}" required>
                    <label for="jenis_fasilitas">Jenis</label>
                    <select id="jenis_fasilitas" name="jenis_fasilitas">
                        @foreach (['toko', 'kios', 'los', 'pelataran'] as $j)
                            <option @selected(old('jenis_fasilitas', 'toko') === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                    <label for="luas_m2">Luas (m²)</label>
                    <input id="luas_m2" name="luas_m2" type="number" step="0.01"
                        value="{{ old('luas_m2') }}" required>
                    <div class="action-modal__buttons">
                        <button class="btn o sm" type="button" data-dialog-close>Batal</button>
                        <button class="btn sm" type="submit">Tambah lapak</button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
    @if ($zones->isNotEmpty())
        <div class="zone-tabs" data-zone-tabs>
            <div class="zone-tabs__list" role="tablist" aria-label="Pilih blok">
                @foreach ($zones as $z)
                    <button class="zone-tabs__tab" id="zone-tab-{{ $z->id }}" type="button" role="tab"
                        aria-controls="zone-panel-{{ $z->id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        tabindex="{{ $loop->first ? '0' : '-1' }}" data-zone-tab>
                        <span>{{ $z->nama_zona }}</span>
                        <span class="zone-tabs__count">{{ $z->slots->count() }}</span>
                    </button>
                @endforeach
            </div>
            @foreach ($zones as $z)
                <section class="zone-tabs__panel" id="zone-panel-{{ $z->id }}" role="tabpanel"
                    aria-labelledby="zone-tab-{{ $z->id }}" tabindex="0" data-zone-panel
                    @if (!$loop->first) hidden @endif>
                    <div class="card tbl">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Jenis</th>
                                    <th>Luas</th>
                                    <th>Hunian</th>
                                    <th>Kondisi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($z->slots as $s)
                                    <tr>
                                        <td>{{ $s->kode_slot }}</td>
                                        <td>{{ $s->jenis_fasilitas }}</td>
                                        <td class="number">{{ $s->luas_m2 }} m²</td>
                                        <td><span class="badge {{ $s->status_hunian === 'kosong' ? 'ok2' : 'info' }}">{{ $s->status_hunian }}</span></td>
                                        <td>
                                            <form method="post" action="{{ route('admin.slot.update', $s) }}"
                                                style="display:flex;gap:.4rem">@csrf @method('PATCH')
                                                <label class="sr-only" for="kondisi-{{ $s->id }}">Kondisi lapak {{ $s->kode_slot }}</label>
                                                <select id="kondisi-{{ $s->id }}" name="status_kondisi">
                                                    @foreach (['baik', 'rusak', 'pemeliharaan'] as $k)
                                                        <option @selected($s->status_kondisi === $k)>{{ $k }}</option>
                                                    @endforeach
                                                </select>
                                                <button class="btn o">Ubah kondisi</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td class="empty-state" colspan="5">Belum ada lapak di zona ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <p class="empty-state">Belum ada zona. Tambahkan zona terlebih dahulu sebelum membuat lapak.</p>
    @endif
    @if ($zones->isNotEmpty())
        <script>
            document.querySelectorAll('[data-zone-tabs]').forEach((tabs) => {
                const buttons = Array.from(tabs.querySelectorAll('[data-zone-tab]'));
                const panels = buttons.map((button) => document.getElementById(button.getAttribute('aria-controls')));

                const activate = (index, moveFocus = false) => {
                    buttons.forEach((button, buttonIndex) => {
                        const selected = buttonIndex === index;
                        button.setAttribute('aria-selected', String(selected));
                        button.tabIndex = selected ? 0 : -1;
                        panels[buttonIndex].hidden = !selected;
                    });
                    if (moveFocus) buttons[index].focus();
                };

                buttons.forEach((button, index) => {
                    button.addEventListener('click', () => activate(index));
                    button.addEventListener('keydown', (event) => {
                        let nextIndex;
                        if (event.key === 'ArrowRight') nextIndex = (index + 1) % buttons.length;
                        else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + buttons.length) % buttons.length;
                        else if (event.key === 'Home') nextIndex = 0;
                        else if (event.key === 'End') nextIndex = buttons.length - 1;
                        else return;

                        event.preventDefault();
                        activate(nextIndex, true);
                    });
                });
            });
        </script>
    @endif
@endsection
