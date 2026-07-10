<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body>
<div class="auth">
    <div class="auth__card">
        <div class="auth__brand">
            <div class="auth__logo"><i class="bi bi-water"></i></div>
            <h3>Sistem Manajemen Pelaut</h3>
            <p>Kelola data pelaut, wilayah, dokumen, verifikasi, dan laporan dalam satu platform yang rapi dan aman.</p>
            <ul class="auth__features">
                <li><i class="bi bi-shield-check"></i> Hak akses berjenjang per role</li>
                <li><i class="bi bi-patch-check"></i> Alur verifikasi data terstruktur</li>
                <li><i class="bi bi-graph-up-arrow"></i> Dashboard &amp; laporan real-time</li>
            </ul>
        </div>

        <div class="auth__form">
            <h4>Selamat datang 👋</h4>
            <p class="text-muted mb-4" style="font-size:.9rem;">Masuk untuk melanjutkan ke dashboard Anda.</p>

            @if($errors->any())
                <div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle me-1"></i> {{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror" placeholder="nama@mail.com" required autofocus>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="pw"
                               class="form-control @error('password') is-invalid @enderror" placeholder="••••••••" required>
                        <span class="input-group-text" style="cursor:pointer" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password';this.querySelector('i').classList.toggle('bi-eye');this.querySelector('i').classList.toggle('bi-eye-slash')">
                            <i class="bi bi-eye"></i>
                        </span>
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input type="checkbox" name="remember" class="form-check-input" id="remember">
                    <label class="form-check-label" for="remember" style="font-size:.88rem;">Ingat saya</label>
                </div>
                <button class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</button>
            </form>

            <div class="auth__demo mt-4">
                <strong>Akun demo</strong> (password: <code>password</code>)<br>
                admin@mail.com &middot; pelaut@mail.com &middot; verifikator@mail.com &middot; viewer@mail.com
            </div>
        </div>
    </div>
</div>
</body>
</html>
