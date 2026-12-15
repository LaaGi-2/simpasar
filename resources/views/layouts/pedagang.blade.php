@php
    $pengguna = auth()->user();
    $jumlahTagihan = $pengguna->merchant
        ? \Modules\Billing\Models\SkrdDocument::where('id_pedagang', $pengguna->merchant->id)->where('status', 'belum_dibayar')->count()
        : 0;
    $nav = [
        ['dashboard', 'house', 'Beranda', ['dashboard']],
        ['pedagang.tagihan', 'dollar-sign', 'Tagihan', ['pedagang.tagihan', 'skrd.*']],
        ['pedagang.laporan', 'phone', 'Laporan', ['pedagang.laporan*']],
        ['profil.edit', 'user', 'Profil', ['profil.*', 'pedagang.lapak', 'pedagang.pengajuan', 'pedagang.izin']],
    ];
@endphp
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('judul', 'SIMPASAR') — SIMPASAR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/simpasar.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/pedagang.css') }}">
</head>

<body class="pd">
    <a class="pd-skip" href="#konten">Lewati ke konten</a>
    <div class="pd-app">
        @hasSection('judul-halaman')
            <header class="pd-title">
                <h1>@yield('judul-halaman')</h1>
            </header>
        @else
            <header class="pd-head">
                @hasSection('sapaan')
                    <div>
                        <p>Selamat Datang Kembali</p>
                        <h1>@yield('sapaan')</h1>
                    </div>
                @else
                    <a href="{{ route('dashboard') }}"><img src="{{ asset('assets/logo.svg') }}" alt="Simpasar"></a>
                @endif
                <a class="pd-bell" href="{{ route('pedagang.tagihan') }}"
                    aria-label="{{ $jumlahTagihan }} tagihan belum dibayar">
                    <x-icon name="bell" :size="22" />
                    @if ($jumlahTagihan)<span>{{ $jumlahTagihan }}</span>@endif
                </a>
            </header>
        @endif

        <main id="konten" tabindex="-1">
            @if (session('ok'))<div class="ok" role="status">{{ session('ok') }}</div>@endif
            @if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())
                <div class="err" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            @yield('isi')
        </main>
    </div>

    <nav class="pd-nav" aria-label="Navigasi utama">
        @foreach ($nav as [$rute, $ikon, $teks, $cocok])
            <a href="{{ route($rute) }}" @if (request()->routeIs(...$cocok)) aria-current="page" @endif>
                <span><x-icon :name="$ikon" :size="22" /></span>{{ $teks }}
            </a>
        @endforeach
    </nav>

    <script>
        (() => {
            document.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) return;
                const buka = event.target.closest('[data-dialog-open]');
                if (buka) {
                    document.getElementById(buka.dataset.dialogOpen)?.showModal();
                    return;
                }
                if (event.target instanceof HTMLDialogElement) event.target.close();
                event.target.closest('[data-dialog-close]')?.closest('dialog')?.close();
            });

            // Pencarian dan filter status di sisi peramban: menyaring kartu yang sudah dimuat.
            const cari = document.querySelector('[data-cari]');
            const status = document.querySelector('[data-saring]');
            const saring = () => {
                const kata = (cari?.value ?? '').trim().toLowerCase();
                let tampil = 0;
                const item = document.querySelectorAll('[data-item]');
                item.forEach((el) => {
                    el.hidden = !(el.textContent.toLowerCase().includes(kata) &&
                        (!status?.value || el.dataset.status === status.value));
                    if (!el.hidden) tampil++;
                });
                const kosong = document.querySelector('[data-tidak-ditemukan]');
                if (kosong) kosong.hidden = !item.length || tampil > 0;
            };
            cari?.addEventListener('input', saring);
            status?.addEventListener('change', saring);
        })();
    </script>
    @stack('skrip')
</body>

</html>
