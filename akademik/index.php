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

<header class="academic-dashboard-intro">
    <h1 class="fw-bold mb-2">Dashboard Biro Akademik</h1>
    <p class="mb-0">Kelola data mahasiswa, registrasi perkuliahan, dan laporan presensi.</p>
</header>

<div class="row g-3 mb-4 academic-overview">
    <div class="col-md-4">
        <div class="card academic-stat h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon academic-stat-students"><i class="bi bi-people" aria-hidden="true"></i></div>
                <div>
                    <div class="academic-stat-label">Total mahasiswa</div>
                    <div class="academic-stat-value"><?= $totalMhs ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('akademik/mahasiswa.php')) ?>" class="btn btn-outline-primary mt-auto align-self-start">Kelola mahasiswa</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card academic-stat h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon academic-stat-registration"><i class="bi bi-clipboard-check" aria-hidden="true"></i></div>
                <div>
                    <div class="academic-stat-label">Total registrasi semester</div>
                    <div class="academic-stat-value"><?= $totalReg ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('akademik/registrasi.php')) ?>" class="btn btn-outline-primary mt-auto align-self-start">Kelola registrasi</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card academic-stat h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon academic-stat-classes"><i class="bi bi-calendar-check" aria-hidden="true"></i></div>
                <div>
                    <div class="academic-stat-label">Kelas terjadwal</div>
                    <div class="academic-stat-value"><?= $totalJadwal ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<section class="card academic-reports" aria-labelledby="judul-laporan">
    <h2 id="judul-laporan">Laporan PDF</h2>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('laporan/cetak_mahasiswa.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1" aria-hidden="true"></i>Cetak data mahasiswa
        </a>
        <a href="<?= e(base_url('laporan/cetak_presensi.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1" aria-hidden="true"></i>Cetak presensi dan rekap registrasi
        </a>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
