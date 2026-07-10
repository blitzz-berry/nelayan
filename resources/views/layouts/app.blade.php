<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body>
@php($u = auth()->user())
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar__brand">
            <span class="sidebar__logo"><i class="bi bi-water"></i></span>
            <span>Sistem Pelaut</span>
        </div>

        <div class="sidebar__section">Menu</div>
        <nav class="side-nav">
            @if($u->hasRole('super_admin'))
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>
                <a href="{{ route('pelaut.index') }}" class="{{ request()->routeIs('pelaut.index','pelaut.create','pelaut.edit','pelaut.show') ? 'active' : '' }}"><i class="bi bi-people"></i> Data Pelaut</a>
                <a href="{{ route('verifikasi.index') }}" class="{{ request()->routeIs('verifikasi.index','verifikasi.show') ? 'active' : '' }}"><i class="bi bi-patch-check"></i> Verifikasi</a>
                <a href="{{ route('laporan.index') }}" class="{{ request()->routeIs('laporan.index') ? 'active' : '' }}"><i class="bi bi-graph-up-arrow"></i> Laporan</a>
                <div class="sidebar__section">Master Data</div>
                <a href="{{ route('wilayah.index') }}" class="{{ request()->routeIs('wilayah.*') ? 'active' : '' }}"><i class="bi bi-geo-alt"></i> Wilayah</a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><i class="bi bi-person-gear"></i> Manajemen User</a>
            @elseif($u->hasRole('operator_pelaut'))
                <a href="{{ route('pelaut.dashboard') }}" class="{{ request()->routeIs('pelaut.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>
                <a href="{{ route('pelaut.index') }}" class="{{ request()->routeIs('pelaut.index','pelaut.create','pelaut.edit','pelaut.show') ? 'active' : '' }}"><i class="bi bi-people"></i> Data Pelaut</a>
            @elseif($u->hasRole('verifikator'))
                <a href="{{ route('verifikasi.dashboard') }}" class="{{ request()->routeIs('verifikasi.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>
                <a href="{{ route('verifikasi.index') }}" class="{{ request()->routeIs('verifikasi.index','verifikasi.show') ? 'active' : '' }}"><i class="bi bi-patch-check"></i> Verifikasi</a>
            @elseif($u->hasRole('viewer'))
                <a href="{{ route('laporan.dashboard') }}" class="{{ request()->routeIs('laporan.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>
                <a href="{{ route('laporan.index') }}" class="{{ request()->routeIs('laporan.index') ? 'active' : '' }}"><i class="bi bi-graph-up-arrow"></i> Laporan</a>
            @endif
        </nav>

        <div class="sidebar__foot">
            &copy; {{ date('Y') }} Sistem Pelaut<br>
            <span class="opacity-75">Laravel {{ app()->version() }}</span>
        </div>
    </aside>

    <div class="sidebar-backdrop" data-close-sidebar></div>

    <div class="main">
        <header class="topbar">
            <button class="topbar__hamburger" data-toggle-sidebar aria-label="Menu"><i class="bi bi-list"></i></button>
            <div class="topbar__title d-none d-lg-block">@yield('title', 'Dashboard')</div>
            <div class="ms-auto dropdown">
                <div class="userchip" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar">{{ strtoupper(mb_substr($u->name, 0, 2)) }}</span>
                    <span class="d-none d-sm-block">
                        <span class="userchip__name d-block">{{ $u->name }}</span>
                        <span class="userchip__role">{{ str_replace('_', ' ', $u->role) }}</span>
                    </span>
                    <i class="bi bi-chevron-down text-muted small ms-1"></i>
                </div>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li><span class="dropdown-item-text small text-muted">{{ $u->email }}</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="content">
            <div class="content__inner">
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Sidebar toggle (mobile)
    const body = document.body;
    document.querySelectorAll('[data-toggle-sidebar]').forEach(el =>
        el.addEventListener('click', () => body.classList.toggle('sidebar-open')));
    document.querySelectorAll('[data-close-sidebar]').forEach(el =>
        el.addEventListener('click', () => body.classList.remove('sidebar-open')));

    // Konfirmasi hapus (SweetAlert2) untuk semua form .js-delete
    document.querySelectorAll('form.js-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Hapus data?',
                text: form.dataset.name ? ('Data "' + form.dataset.name + '" akan dihapus.') : 'Data akan dihapus.',
                icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#dc2626', cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal',
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    @if(session('success'))
        Swal.fire({ toast: true, position: 'top-end', icon: 'success',
            title: @json(session('success')), showConfirmButton: false, timer: 3200, timerProgressBar: true });
    @endif
</script>
@stack('scripts')
</body>
</html>
