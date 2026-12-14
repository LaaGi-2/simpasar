@extends('layouts.app')
@section('judul', 'Detail SKRD')
@section('isi')
    <div class="payment-page">
        <section class="card payment-document">
            <header class="row payment-heading">
                <h1>Detail SKRD</h1>
                <div class="row">
                    <a class="btn o sm" href="{{ route('skrd.pdf', $skrd) }}" target="_blank">
                        <x-icon name="printer" :size="15" /> Cetak PDF
                    </a>
                    <span class="badge {{ $skrd->status === 'dibayar' ? 'ok2' : ($skrd->status === 'belum_dibayar' ? 'warn' : 'bad') }}">
                        {{ str_replace('_', ' ', $skrd->status) }}
                    </span>
                </div>
            </header>

            <div class="document-number">
                <span class="muted">Nomor SKRD</span>
                <strong>{{ $skrd->nomor_dokumen }}</strong>
                <span class="muted">Terbit:
                    {{ $skrd->diterbitkan_pada ? $skrd->diterbitkan_pada->locale('id')->translatedFormat('j F Y') : '—' }}
                </span>
            </div>

            <section class="document-section">
                <h2>Identitas wajib retribusi</h2>
                <dl class="detail-list">
                    <div><dt>Nama</dt><dd>{{ $skrd->snapshot_nama_wajib_retribusi }}</dd></div>
                    <div><dt>NPWRD</dt><dd class="number">{{ $skrd->snapshot_npwrd }}</dd></div>
                    <div><dt>Pasar</dt><dd>{{ $skrd->market->nama ?? $skrd->snapshot_kode_pasar }}</dd></div>
                    <div><dt>Objek</dt><dd>{{ ucfirst($skrd->slot->jenis_fasilitas ?? 'Lapak') }} {{ $skrd->snapshot_kode_slot }}</dd></div>
                </dl>
            </section>

            <section class="document-section">
                <h2>Rincian retribusi</h2>
                <div class="tbl">
                    <table>
                        <tbody>
                            <tr><th scope="row">Kelas pasar</th><td>{{ $skrd->snapshot_kelas_pasar }}</td></tr>
                            <tr>
                                <th scope="row">Luas</th>
                                <td>{{ (int) $skrd->luas_m2 == $skrd->luas_m2 ? (int) $skrd->luas_m2 : number_format($skrd->luas_m2, 2, ',', '.') }} m²</td>
                            </tr>
                            <tr><th scope="row">Periode</th><td>Bulanan</td></tr>
                            <tr><th scope="row">Tarif per m²</th><td>Sesuai ketentuan</td></tr>
                            <tr><th scope="row">Jatuh tempo</th><td>{{ $skrd->jatuh_tempo ? $skrd->jatuh_tempo->locale('id')->translatedFormat('j F Y') : '—' }}</td></tr>
                            <tr class="total-row">
                                <th scope="row">Jumlah terutang</th>
                                <td>Rp {{ number_format($skrd->jumlah_total, 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="payment-action" aria-labelledby="payment-amount">
                <p class="muted">Jumlah yang harus dibayar</p>
                <p id="payment-amount" class="payment-amount">Rp {{ number_format($skrd->jumlah_total, 0, ',', '.') }}</p>
                @if ($skrd->status === 'belum_dibayar')
                    <div class="row payment-buttons">
                        <a id="pay-button" href="{{ $redirectUrl ?? '#' }}" target="_blank" class="btn">
                            <x-icon name="credit-card" :size="18" /> Bayar melalui Midtrans
                        </a>
                        <a href="{{ route('skrd.cek', $skrd) }}" class="btn o">
                            <x-icon name="refresh-cw" :size="16" /> Periksa status pembayaran
                        </a>
                    </div>
                @elseif ($skrd->status === 'dibayar')
                    <p class="payment-message badge ok2"><x-icon name="check-circle" :size="16" /> Tagihan ini sudah lunas.</p>
                @elseif ($skrd->status === 'dibatalkan')
                    <p class="payment-message badge bad">SKRD ini telah dibatalkan. Pembayaran tidak dapat diproses.</p>
                @elseif ($skrd->status === 'kedaluwarsa')
                    <p class="payment-message badge bad">SKRD ini telah melewati batas waktu jatuh tempo.</p>
                @endif
            </section>
        </section>

        @if ($skrd->permit)
            <section class="card permit-note">
                <div>
                    <h2><x-icon name="shield-check" /> SIPT terbit</h2>
                    <strong>{{ $skrd->permit->nomor_izin }}</strong>
                </div>
                <a class="btn o sm" href="{{ route('sipt.pdf', $skrd->permit) }}" target="_blank">
                    <x-icon name="printer" :size="15" /> Cetak SIPT
                </a>
            </section>
        @endif
    </div>

    @if ($skrd->status === 'belum_dibayar' && !empty($snapToken))
        <script src="{{ config('simpasar.qris.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('simpasar.qris.midtrans.client_key') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                function sinkronkanDanMuatUlang() {
                    fetch('{{ route("skrd.cek", $skrd) }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    }).finally(function () {
                        window.location.reload();
                    });
                }

                const payBtn = document.getElementById('pay-button');
                if (payBtn && typeof window.snap !== 'undefined' && '{{ $snapToken }}' !== '' && ! '{{ $snapToken }}'.startsWith('sandbox-demo-')) {
                    payBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        window.snap.pay('{{ $snapToken }}', {
                            onSuccess: function () {
                                sinkronkanDanMuatUlang();
                            },
                            onPending: function () {
                                sinkronkanDanMuatUlang();
                            },
                            onError: function () {
                                alert('Pembayaran belum selesai atau dibatalkan.');
                            },
                            onClose: function () {
                                sinkronkanDanMuatUlang();
                            }
                        });
                    });
                }
            });
        </script>
    @endif
@endsection
