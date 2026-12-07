<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

$totalMk     = (int)$pdo->query('SELECT COUNT(*) FROM matakuliah')->fetchColumn();
$totalDosen  = (int)$pdo->query('SELECT COUNT(*) FROM dosen')->fetchColumn();
$totalJadwal = (int)$pdo->query('SELECT COUNT(*) FROM jadwal')->fetchColumn();
$totalKrs    = (int)$pdo->query('SELECT COUNT(*) FROM krskhs')->fetchColumn();

$pageTitle  = 'Dashboard Dosen';
$activeMenu = 'dashboard';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Dashboard Dosen</h1>
        <p class="text-muted mb-0">Selamat datang, <strong><?= e($user['namaLengkap']) ?></strong> (NIK: <code><?= e($user['refId']) ?></code>).</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-book"></i></div>
                <div>
                    <div class="text-muted small">Total Mata Kuliah</div>
                    <div class="fs-4 fw-bold"><?= $totalMk ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('dosen/matakuliah.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Kelola Matakuliah</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-person-badge"></i></div>
                <div>
                    <div class="text-muted small">Total Dosen</div>
                    <div class="fs-4 fw-bold"><?= $totalDosen ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('dosen/data_dosen.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Kelola Dosen</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-calendar-week"></i></div>
                <div>
                    <div class="text-muted small">Jadwal Perkuliahan</div>
                    <div class="fs-4 fw-bold"><?= $totalJadwal ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('dosen/jadwal.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Kelola Jadwal</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
                <div>
                    <div class="text-muted small">Entri Nilai KRS/KHS</div>
                    <div class="fs-4 fw-bold"><?= $totalKrs ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('dosen/nilai_krs.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Input / Kelola Nilai</a>
        </div>
    </div>
</div>

<div class="card p-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-printer me-2 text-danger"></i>Akses Cepat Cetak Laporan PDF</h5>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('laporan/cetak_matakuliah.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF Matakuliah
        </a>
        <a href="<?= e(base_url('laporan/cetak_dosen.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF Dosen
        </a>
        <a href="<?= e(base_url('laporan/cetak_jadwal.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF Jadwal
        </a>
        <a href="<?= e(base_url('laporan/cetak_khs.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF Daftar Nilai (KHS)
        </a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
