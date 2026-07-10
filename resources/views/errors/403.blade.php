<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Ditolak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body>
<div class="auth">
    <div class="card shadow text-center" style="max-width:440px;">
        <div class="card-body p-5">
            <div class="stat__icon tint-danger mx-auto mb-3" style="width:66px;height:66px;font-size:2rem;">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h3 class="mb-2">403</h3>
            <h5 class="mb-2">Akses Ditolak</h5>
            <p class="text-muted">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses ke halaman ini.' }}</p>
            @auth
                <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="btn btn-primary"><i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">Login</a>
            @endauth
        </div>
    </div>
</div>
</body>
</html>
