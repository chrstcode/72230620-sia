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
    <link href="<?= e(base_url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="login-page">
<a class="skip-link" href="#form-masuk">Langsung ke formulir masuk</a>
<main class="login-shell">
    <div class="login-layout">
        <section class="login-intro" aria-labelledby="judul-sia">
            <div class="login-brand">
                <div class="login-logo-tile">
                    <img src="<?= e(base_url('assets/img/logo-ukdw.png')) ?>" alt="Logo Universitas Kristen Duta Wacana" class="campus-logo" width="231" height="300">
                </div>
                <p class="login-university">Universitas Kristen<br>Duta Wacana</p>
            </div>
            <div class="login-intro-copy">
                <h1 id="judul-sia">Sistem Informasi Akademik</h1>
                <p>Program Studi Sistem Informasi, Fakultas Teknologi Informasi</p>
            </div>
            <p class="login-intro-summary">Akses registrasi, jadwal kuliah, dan hasil studi dalam satu tempat.</p>
        </section>
        <section id="form-masuk" class="login-form-panel" aria-labelledby="judul-masuk" tabindex="-1">
            <div class="mb-4">
                <h2 id="judul-masuk">Masuk ke akun Anda</h2>
                <p class="login-description">Untuk mahasiswa, dosen, dan Biro Akademik.</p>
            </div>
            <?php if ($flash): ?>
                <?php $isError = $flash['status'] === 'error'; ?>
                <div class="alert <?= $isError ? 'alert-danger' : 'alert-success' ?>" role="<?= $isError ? 'alert' : 'status' ?>">
                    <?= e($flash['pesan']) ?>
                </div>
            <?php endif; ?>
            <form method="post" action="<?= e(base_url('auth/proses_login.php')) ?>">
                <div class="mb-3">
                    <label for="username" class="form-label">Username / NIM / NIK</label>
                    <input id="username" type="text" name="username" class="form-control" value="<?= e($remembered) ?>" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Kata sandi</label>
                    <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="rememberMe" <?= $remembered !== '' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="rememberMe">Ingat saya</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 login-submit">Masuk</button>
            </form>

            <p class="login-password-help">Lupa kata sandi? Hubungi Biro Akademik.</p>
            <details class="login-help">
                <summary>Akun pengujian</summary>
                <dl>
                    <dt>Biro Akademik</dt><dd><code>biro</code></dd>
                    <dt>Dosen</dt><dd>NIK, misalnya <code>20E0001</code></dd>
                    <dt>Mahasiswa</dt><dd>NIM, misalnya <code>72220001</code></dd>
                    <dt>Kata sandi</dt><dd><code>123456</code></dd>
                </dl>
            </details>
        </section>
    </div>
    <p class="login-note">&copy; 2026 Prodi Sistem Informasi FTI UKDW</p>
</main>
</body>
</html>
