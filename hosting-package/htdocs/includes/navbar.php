<?php
// includes/navbar.php
$activeMenu = $activeMenu ?? '';
$menus = match ($user['role'] ?? '') {
    'dosen' => [
        [base_url('dosen/index.php'), 'bi-speedometer2', 'Dashboard', 'dashboard'],
        [base_url('dosen/matakuliah.php'), 'bi-book', 'Data Matakuliah', 'matakuliah'],
        [base_url('dosen/data_dosen.php'), 'bi-person-badge', 'Data Dosen', 'dosen'],
        [base_url('dosen/jadwal.php'), 'bi-calendar-week', 'Jadwal', 'jadwal'],
        [base_url('dosen/nilai_krs.php'), 'bi-journal-check', 'Nilai KRS/KHS', 'nilai_krs'],
    ],
    'biro' => [
        [base_url('akademik/index.php'), 'bi-speedometer2', 'Dashboard', 'dashboard'],
        [base_url('akademik/mahasiswa.php'), 'bi-people', 'Data Mahasiswa', 'mahasiswa'],
        [base_url('akademik/registrasi.php'), 'bi-clipboard-check', 'Data Registrasi', 'registrasi'],
    ],
    'mahasiswa' => [
        [base_url('mahasiswa/index.php'), 'bi-speedometer2', 'Dashboard', 'dashboard'],
        [base_url('mahasiswa/registrasi_krs.php'), 'bi-journal-plus', 'Registrasi KRS', 'registrasi_krs'],
        [base_url('mahasiswa/lihat_krs.php'), 'bi-card-checklist', 'Lihat KRS / KHS', 'lihat_krs'],
    ],
    default => [],
};
?>
<nav class="navbar navbar-expand-xl navbar-dark navbar-sia px-3 px-md-4" aria-label="Navigasi utama">
    <div class="nav-inner d-xl-flex align-items-xl-center">
        <a class="navbar-brand fw-bold d-inline-flex align-items-center gap-2" href="<?= e(default_home_for_role($user['role'] ?? '')) ?>">
            <i class="bi bi-mortarboard-fill brand-mark" aria-hidden="true"></i>
            <span>SIA2026</span>
        </a>
        <button class="navbar-toggler float-end" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-xl-3 mb-2 mb-xl-0 gap-1">
                <?php foreach ($menus as [$href, $icon, $label, $key]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeMenu === $key ? 'active' : '' ?>" href="<?= e($href) ?>" <?= $activeMenu === $key ? 'aria-current="page"' : '' ?>>
                            <i class="bi <?= e($icon) ?> me-1" aria-hidden="true"></i><?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="nav-account d-flex flex-wrap align-items-center gap-2 gap-xl-3">
                <span class="nav-user d-inline-flex align-items-center gap-2">
                    <i class="bi bi-person-circle fs-5" aria-hidden="true"></i>
                    <span><span class="d-block opacity-75">Masuk sebagai</span><span class="nav-user-name"><?= e($user['namaLengkap'] ?? '') ?></span></span>
                    <span class="badge nav-role ms-1"><?= e(role_label($user['role'] ?? '')) ?></span>
                </span>
                <a href="<?= e(base_url('auth/logout.php')) ?>" class="btn btn-sm btn-outline-light btn-logout">
                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Keluar
                </a>
            </div>
        </div>
    </div>
</nav>

<main id="konten-utama" class="page-shell container-fluid px-3 px-md-4 flex-grow-1" tabindex="-1">
