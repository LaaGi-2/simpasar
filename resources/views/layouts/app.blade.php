<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'SIMPASAR') — SIMPASAR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/simpasar.css') }}">
</head>

<body class="app">
    @php
        $nav = fn(string $rute, string $ikon, string $teks, array $cocok = []) => [
            $rute,
            $ikon,
            $teks,
            $cocok ?: [$rute],
        ];
        $menu = [];
        if (auth()->check()) {
            $menu[] = ['Utama', [$nav('dashboard', 'house', 'Beranda')]];
            if (auth()->user()->hasRole('pedagang')) {
                $menu[] = [
                    'Pedagang',
                    [
                        $nav('pedagang.lapak', 'search', 'Cari Lapak'),
                        $nav('pedagang.pengajuan', 'clipboard-list', 'Pengajuan'),
                        $nav('pedagang.izin', 'shield-check', 'SIPT'),
                        $nav('pedagang.laporan', 'triangle-alert', 'Lapor Fasilitas'),
                    ],
                ];
            }
            if (auth()->user()->hasRole('admin')) {
                $menu[] = [
                    'Admin Pasar',
                    [
                        $nav('admin.pedagang', 'users', 'Verifikasi'),
                        $nav('admin.pengajuan', 'clipboard-list', 'Pengajuan'),
                        $nav('admin.skrd', 'file-text', 'SKRD'),
                        $nav('admin.slot', 'layout-grid', 'Lapak'),
                        $nav('admin.laporan', 'triangle-alert', 'Laporan'),
                        $nav('admin.ttd', 'pen-line', 'Tanda Tangan'),
                    ],
                ];
            }
            if (auth()->user()->hasRole('super_admin')) {
                $menu[] = [
                    'Super Admin',
                    [
                        $nav('super.pasar', 'landmark', 'Pasar'),
                        $nav('super.admin', 'users', 'Admin'),
                        $nav('super.tarif', 'tag', 'Tarif'),
                        $nav('super.ledger', 'wallet', 'Ledger'),
                        $nav('super.hapus', 'user-x', 'Hapus Akun'),
                        $nav('super.audit', 'history', 'Audit'),
                    ],
                ];
            }
        }
    @endphp
    <a class="skip-link" href="#konten">Lewati ke konten</a>
    <input type="checkbox" id="navtoggle" aria-label="Buka navigasi">
    <header class="top">
        @auth<label for="navtoggle" class="burger" aria-label="Menu"><x-icon name="menu"
                :size="22" /></label>@endauth
        <a class="brand-mark" href="{{ route('dashboard') }}"><img src="{{ asset('assets/logo.svg') }}" alt="Simpasar"></a>
        <span class="sp"></span>
        @auth
            <a class="who" href="{{ route('profil.edit') }}"><x-icon
                    name="user" /><span>{{ auth()->user()->nama }}</span></a>
            <form class="in" method="post" action="{{ route('logout') }}">@csrf<button class="who"
                    title="Keluar"><x-icon name="log-out" /><span>Keluar</span></button></form>
        @endauth
    </header>
    <label class="nav-backdrop" for="navtoggle" aria-label="Tutup navigasi"></label>
    <div class="shell">
        @auth
            <aside class="side" aria-label="Navigasi utama">
                @foreach ($menu as [$judulGrup, $item])
                    <div class="grp">{{ $judulGrup }}</div>
                    @foreach ($item as [$rute, $ikon, $teks, $cocok])
                        <a href="{{ route($rute) }}" title="{{ $teks }}"
                            class="{{ request()->routeIs(...$cocok) ? 'on' : '' }}"
                            @if (request()->routeIs(...$cocok)) aria-current="page" @endif><x-icon
                                :name="$ikon" />{{ $teks }}</a>
                    @endforeach
                @endforeach
                <div class="grp">Akun</div>
                <a href="{{ route('profil.edit') }}" title="Profil &amp; Sandi"
                    class="{{ request()->routeIs('profil.*') ? 'on' : '' }}"
                    @if (request()->routeIs('profil.*')) aria-current="page" @endif><x-icon
                        name="user" />Profil &amp; Sandi</a>
            </aside>
        @endauth
        <main id="konten" tabindex="-1">
            @if (session('ok'))
                <div class="ok">{{ session('ok') }}</div>
            @endif
            @if ($errors->any())
                <div class="err">
                    @foreach ($errors->all() as $e)
                        <div>{{ $e }}</div>
                    @endforeach
                </div>
            @endif
            @yield('isi')
        </main>
    </div>
    <script>
        (() => {
            document.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) return;

                const openButton = event.target.closest('[data-dialog-open]');
                if (openButton) {
                    const dialog = document.getElementById(openButton.dataset.dialogOpen);
                    if (dialog instanceof HTMLDialogElement) dialog.showModal();
                    return;
                }

                event.target.closest('[data-dialog-close]')?.closest('dialog')?.close();
            });

            document.querySelectorAll('.action-modal').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) dialog.close();
                });
            });
        })();
    </script>
</body>

</html>
