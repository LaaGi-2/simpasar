<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $skrd->nomor_dokumen }}</title>
    <style>
        @page {
            margin: 28px 36px
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #111
        }

        h1 {
            font-size: 15px;
            margin: 0;
            text-align: center;
            text-transform: uppercase
        }

        .sub {
            text-align: center;
            margin: 2px 0 10px
        }

        .kop {
            border-bottom: 3px double #333;
            padding-bottom: 8px;
            margin-bottom: 10px;
            text-align: center
        }

        .kop .p {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase
        }

        table.d {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px
        }

        table.d td,
        table.d th {
            border: 1px solid #999;
            padding: 5px 7px;
            vertical-align: top;
            text-align: left
        }

        table.d th {
            width: 150px;
            background: #fdf0e3
        }

        .tot {
            font-size: 14px;
            font-weight: bold
        }

        .ttd {
            width: 100%;
            margin-top: 22px
        }

        .ttd td {
            width: 50%;
            vertical-align: top;
            text-align: center
        }

        .cap {
            position: fixed;
            top: 230px;
            left: 90px;
            font-size: 70px;
            color: #e9c9c4;
            transform: rotate(-25deg);
            font-weight: bold
        }

        .status {
            border: 1px solid #999;
            padding: 2px 8px;
            font-weight: bold;
            text-transform: uppercase
        }
    </style>
</head>

<body>
    @if ($skrd->status === 'dibatalkan')
        <div class="cap">DIBATALKAN</div>
    @endif
    <div class="kop">
        <div class="p">{{ $skrd->market->nama }}</div>
        <div>{{ $skrd->market->alamat }}@if ($skrd->market->nama_uptd)
                &middot; {{ $skrd->market->nama_uptd }}
            @endif
        </div>
    </div>
    <h1>Surat Ketetapan Retribusi Daerah (SKRD)</h1>
    <div class="sub">Nomor: <strong>{{ $skrd->nomor_dokumen }}</strong> &nbsp; <span
            class="status">{{ str_replace('_', ' ', $skrd->status) }}</span></div>
    <table class="d">
        <tr>
            <th>NPWRD</th>
            <td>{{ $skrd->snapshot_npwrd }}</td>
        </tr>
        <tr>
            <th>Nama Wajib Retribusi</th>
            <td>{{ $skrd->snapshot_nama_wajib_retribusi }}</td>
        </tr>
        <tr>
            <th>Alamat</th>
            <td>{!! nl2br(e($skrd->snapshot_alamat_wajib_retribusi)) !!}</td>
        </tr>
        <tr>
            <th>Objek Retribusi</th>
            <td>{{ $skrd->deskripsi_objek }} (Pasar Kelas {{ $skrd->snapshot_kelas_pasar }})</td>
        </tr>
        <tr>
            <th>Periode</th>
            <td>{{ $skrd->awal_periode->format('d/m/Y') }} s.d. {{ $skrd->akhir_periode->format('d/m/Y') }} (bulanan)
            </td>
        </tr>
        <tr>
            <th>Perhitungan</th>
            <td>Rp {{ number_format($skrd->tarif_per_m2, 0, ',', '.') }} per m&sup2; x
                {{ rtrim(rtrim((string) $skrd->luas_m2, '0'), '.') }} m&sup2;</td>
        </tr>
        <tr>
            <th>Jumlah Retribusi</th>
            <td><span class="tot">Rp {{ number_format($skrd->jumlah_total, 0, ',', '.') }}</span><br><em>Terbilang:
                    {{ $skrd->terbilang }}</em></td>
        </tr>
        <tr>
            <th>Jatuh Tempo</th>
            <td>{{ $skrd->jatuh_tempo->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <th>Pembayaran</th>
            <td>Melalui QRIS pada aplikasi SIMPASAR @if ($skrd->snapshot_rekening_pembayaran)
                    , atau:<br>{!! nl2br(e($skrd->snapshot_rekening_pembayaran)) !!}
                @endif
            </td>
        </tr>
        @if (!empty($skrd->snapshot_dasar_hukum))
            <tr>
                <th>Dasar Hukum</th>
                <td>
                    @foreach ($skrd->snapshot_dasar_hukum as $d)
                        <div>{{ $loop->iteration }}. {{ $d }}</div>
                    @endforeach
                </td>
            </tr>
        @endif
    </table>
    <table class="ttd">
        <tr>
            <td></td>
            <td>
                Diterbitkan {{ $skrd->diterbitkan_pada->format('d/m/Y') }}<br>Penandatangan,<br>
                @if ($ttd)
                <img src="{{ $ttd }}" style="height:60px;margin:6px 0"><br>@else<br><br><br>
                @endif
                <strong>{{ $skrd->signer->nama }}</strong>
            </td>
        </tr>
    </table>
</body>

</html>
