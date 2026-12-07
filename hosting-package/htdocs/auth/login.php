<?php
require_once __DIR__ . '/../config/helper.php';

if ($user = current_user()) {
    header('Location: ' . default_home_for_role($user['role']));
    exit;
}

$flash = get_flash();
$remembered = $_COOKIE['sia_remember_user'] ?? '';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Sistem Informasi Akademik (SIA2026)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="login-page min-vh-100 d-flex p-3 p-md-4">
<a class="skip-link" href="#form-masuk">Langsung ke formulir masuk</a>
<main class="login-shell">
    <div class="login-brand d-flex align-items-center gap-3 mb-4">
        <img src="<?= e(base_url('assets/img/logo-ukdw.svg')) ?>" alt="Logo UKDW" class="campus-logo">
        <div>
            <div class="campus-title">Sistem Informasi Akademik</div>
            <div class="campus-subtitle">Program Studi Sistem Informasi &middot; FTI UKDW</div>
        </div>
    </div>

    <div class="card login-layout">
        <section class="login-intro" aria-label="Tentang SIA2026">
            <div class="login-intro-icon mb-4"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></div>
            <h1 class="fw-bold mb-3">Selamat datang di SIA2026</h1>
            <p class="mb-0">Akses informasi akademik, registrasi, jadwal, dan hasil studi dalam satu tempat.</p>
        </section>
        <section id="form-masuk" class="login-form-panel" tabindex="-1">
            <div class="mb-4">
                <h2 class="fw-bold mb-1">Masuk ke akun Anda</h2>
                <p class="text-muted mb-0">Untuk Dosen, Biro Akademik, dan Mahasiswa.</p>
            </div>
            <form method="post" action="<?= e(base_url('auth/proses_login.php')) ?>">
                <div class="mb-3">
                    <label for="username" class="form-label">Username / NIM / NIK</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person" aria-hidden="true"></i></span>
                        <input id="username" type="text" name="username" class="form-control" value="<?= e($remembered) ?>" placeholder="Contoh: biro atau 72220001" autocomplete="username" required autofocus>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Kata sandi</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-key" aria-hidden="true"></i></span>
                        <input id="password" type="password" name="password" class="form-control" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    </div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="rememberMe" <?= $remembered !== '' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="rememberMe">Ingat saya</label>
                    </div>
                    <span class="small text-muted" title="Hubungi Biro Akademik untuk reset kata sandi">Lupa kata sandi? Hubungi Biro Akademik.</span>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Masuk ke sistem
                </button>
            </form>

            <div class="login-help mt-4 p-3 small">
                <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Akun pengujian (kata sandi: <code>123456</code>)</div>
                <div class="text-muted">Biro Akademik: <code>biro</code> &middot; Dosen: NIK (misal <code>20E0001</code>) &middot; Mahasiswa: NIM (misal <code>72220001</code>)</div>
            </div>
        </section>
    </div>
    <div class="login-note text-center small mt-3">&copy; 2026 Prodi Sistem Informasi FTI UKDW</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if ($flash): ?>
<script>
if (typeof Swal === 'undefined') {
    window.alert(<?= json_encode($flash['pesan']) ?>);
} else {
Swal.fire({
    icon: <?= json_encode($flash['status'] === 'error' ? 'error' : 'success') ?>,
    title: <?= json_encode($flash['status'] === 'error' ? 'Gagal' : 'Berhasil') ?>,
    text: <?= json_encode($flash['pesan']) ?>,
    confirmButtonColor: '#17467b'
});
}
</script>
<?php endif; ?>
</body>
</html>
