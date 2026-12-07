<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['mahasiswa']);
$pdo  = getPdo();
$nim  = $user['refId'] ?? '';

$mhsStmt = $pdo->prepare('SELECT * FROM mahasiswa WHERE nim = ? LIMIT 1');
$mhsStmt->execute([$nim]);
$mhs = $mhsStmt->fetch();

$regStmt = $pdo->prepare('SELECT COUNT(*) FROM registrasi WHERE nim = ?');
$regStmt->execute([$nim]);
$totalReg = (int)$regStmt->fetchColumn();

$krsStmt = $pdo->prepare('
    SELECT k.nilai, mk.sks
    FROM krskhs k
    JOIN registrasi r ON k.noReg = r.noReg
    JOIN jadwal j ON k.jadwalId = j.jadwalId
    JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
    WHERE r.nim = ?
');
$krsStmt->execute([$nim]);
$krsRows = $krsStmt->fetchAll();

$totalSks       = 0;
$totalSksNilai  = 0;
$totalBobotSks  = 0.0;
foreach ($krsRows as $row) {
    $sks = (int)$row['sks'];
    $totalSks += $sks;
    $bobot = nilai_bobot($row['nilai']);
    if ($bobot !== null) {
        $totalSksNilai += $sks;
        $totalBobotSks += $bobot * $sks;
    }
}
$ipk = $totalSksNilai > 0 ? number_format($totalBobotSks / $totalSksNilai, 2) : '0.00';

$pageTitle  = 'Dashboard Mahasiswa';
$activeMenu = 'dashboard';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="mb-4">
    <h1 class="fw-bold mb-1">Dashboard Mahasiswa</h1>
    <p class="text-muted mb-0">
        Selamat datang, <strong><?= e($mhs['nama'] ?? $user['namaLengkap']) ?></strong>
        (NIM: <code><?= e($nim) ?></code> &bull; Kota: <?= e($mhs['kota'] ?? '-') ?>).
    </p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-clipboard-check"></i></div>
                <div>
                    <div class="text-muted small">Total Registrasi Semester</div>
                    <div class="fs-4 fw-bold"><?= $totalReg ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('mahasiswa/registrasi_krs.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Kelola Registrasi &amp; KRS</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-book"></i></div>
                <div>
                    <div class="text-muted small">Total SKS Diambil</div>
                    <div class="fs-4 fw-bold"><?= $totalSks ?> SKS</div>
                </div>
            </div>
            <a href="<?= e(base_url('mahasiswa/lihat_krs.php')) ?>" class="btn btn-sm btn-outline-primary mt-3">Lihat KRS &amp; KHS Saya</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon"><i class="bi bi-award"></i></div>
                <div>
                    <div class="text-muted small">IP Sementara</div>
                    <div class="fs-4 fw-bold"><?= $ipk ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('laporan/cetak_krs.php')) ?>" target="_blank" class="btn btn-sm btn-outline-dark mt-3">
                <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak PDF KRS
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
