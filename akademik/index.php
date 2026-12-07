<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['biro']);
$pdo  = getPdo();

$totalMhs    = (int)$pdo->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn();
$totalReg    = (int)$pdo->query('SELECT COUNT(*) FROM registrasi')->fetchColumn();
$totalJadwal = (int)$pdo->query('SELECT COUNT(*) FROM jadwal')->fetchColumn();

$pageTitle  = 'Dashboard Biro Akademik';
$activeMenu = 'dashboard';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="mb-4">
    <h1 class="fw-bold mb-1">Dashboard Biro Akademik</h1>
    <p class="text-muted mb-0">Kelola data master Mahasiswa, Registrasi perkuliahan, dan cetak laporan Presensi.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-people"></i></div>
                <div>
                    <div class="text-muted small">Total Mahasiswa</div>
                    <div class="fs-4 fw-bold"><?= $totalMhs ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('akademik/mahasiswa.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Kelola Data Mahasiswa</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-clipboard-check"></i></div>
                <div>
                    <div class="text-muted small">Total Registrasi Semester</div>
                    <div class="fs-4 fw-bold"><?= $totalReg ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('akademik/registrasi.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Kelola Registrasi</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div>
                    <div class="text-muted small">Kelas Jadwal Aktif</div>
                    <div class="fs-4 fw-bold"><?= $totalJadwal ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('laporan/cetak_presensi.php')) ?>" target="_blank" class="btn btn-sm btn-outline-dark mt-3">
                <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF Presensi
            </a>
        </div>
    </div>
</div>

<div class="card p-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-printer me-2 text-danger"></i>Akses Cepat Cetak Laporan PDF</h5>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('laporan/cetak_mahasiswa.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF Mahasiswa
        </a>
        <a href="<?= e(base_url('laporan/cetak_presensi.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF Presensi / Rekap Registrasi
        </a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
