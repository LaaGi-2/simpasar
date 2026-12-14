<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $permit->nomor_izin }}</title>
    <style>
        @page {
            margin: 28px 36px
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11.5px;
            color: #111
        }

        h1 {
            font-size: 16px;
            margin: 0;
            text-align: center;
            text-transform: uppercase
        }

        .sub {
            text-align: center;
            margin: 3px 0 12px
        }

        .kop {
            border-bottom: 3px double #333;
            padding-bottom: 8px;
            margin-bottom: 12px;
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

        table.d td {
            border: 1px solid #999;
            padding: 6px 8px;
            vertical-align: top
        }

        table.d td:first-child {
            width: 160px;
            background: #fdf0e3;
            font-weight: bold
        }

        .ttd {
            width: 100%;
            margin-top: 26px
        }

        .ttd td {
            width: 50%;
            vertical-align: top;
            text-align: center
        }

        .cap {
            position: fixed;
            top: 230px;
            left: 120px;
            font-size: 70px;
            color: #ead7c0;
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
    @if ($permit->status !== 'aktif')
        <div class="cap">{{ strtoupper($permit->status) }}</div>
    @endif
    <div class="kop">
        <div class="p">{{ $skrd->market->nama }}</div>
        <div>{{ $skrd->market->alamat }}@if ($skrd->market->nama_uptd)
                &middot; {{ $skrd->market->nama_uptd }}
            @endif
        </div>
    </div>
    <h1>Surat Izin Penempatan Tempat (SIPT)</h1>
    <div class="sub">Nomor: <strong>{{ $permit->nomor_izin }}</strong> &nbsp; <span
            class="status">{{ $permit->status }}</span></div>
    <p>Dengan ini diberikan izin penempatan tempat berjualan di pasar kepada:</p>
    <table class="d">
        <tr>
            <td>Nama</td>
            <td>{{ $skrd->snapshot_nama_wajib_retribusi }}</td>
        </tr>
        <tr>
            <td>NPWRD</td>
            <td>{{ $skrd->snapshot_npwrd }}</td>
        </tr>
        <tr>
            <td>Alamat</td>
            <td>{!! nl2br(e($skrd->snapshot_alamat_wajib_retribusi)) !!}</td>
        </tr>
        <tr>
            <td>Tempat / Lapak</td>
            <td>{{ $skrd->deskripsi_objek }}</td>
        </tr>
        <tr>
            <td>Luas</td>
            <td>{{ rtrim(rtrim((string) $skrd->luas_m2, '0'), '.') }} m&sup2;</td>
        </tr>
        <tr>
            <td>Masa Berlaku</td>
            <td>{{ $permit->berlaku_dari->format('d/m/Y') }} s.d. {{ $permit->berlaku_sampai->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td>Dasar Penerbitan</td>
            <td>Pelunasan SKRD Nomor {{ $skrd->nomor_dokumen }}</td>
        </tr>
    </table>
    <p style="margin-top:10px">Izin ini berlaku selama masa berlaku di atas dan tidak dapat dipindahtangankan.</p>
    <table class="ttd">
        <tr>
            <td></td>
            <td>
                Diterbitkan {{ $permit->tanggal_terbit->format('d/m/Y') }}<br>Penandatangan,<br>
                @if ($ttd)
                <img src="{{ $ttd }}" style="height:60px;margin:6px 0"><br>@else<br><br><br>
                @endif
                <strong>{{ $skrd->signer->nama }}</strong>
            </td>
        </tr>
    </table>
</body>

</html>
