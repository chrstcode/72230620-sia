<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['mahasiswa']);
$pdo  = getPdo();
$nim  = $user['refId'] ?? '';

$mhsStmt = $pdo->prepare('SELECT * FROM mahasiswa WHERE nim = ? LIMIT 1');
$mhsStmt->execute([$nim]);
$mhs = $mhsStmt->fetch();

$regStmt = $pdo->prepare('SELECT * FROM registrasi WHERE nim = ? ORDER BY noReg DESC');
$regStmt->execute([$nim]);
$registrasiList = $regStmt->fetchAll();

$selectedNoReg = (int)($_GET['noReg'] ?? ($registrasiList[0]['noReg'] ?? 0));
$selectedReg   = null;
foreach ($registrasiList as $r) {
    if ((int)$r['noReg'] === $selectedNoReg) {
        $selectedReg = $r;
        break;
    }
}
if (!$selectedReg && $registrasiList) {
    $selectedReg   = $registrasiList[0];
    $selectedNoReg = (int)$selectedReg['noReg'];
}

$rows          = [];
$totalSks      = 0;
$totalSksNilai = 0;
$totalBobot    = 0.0;

if ($selectedNoReg > 0) {
    $stmt = $pdo->prepare('
        SELECT k.idKrs, k.nilai, mk.kodeMk, mk.namaMk, mk.sks, j.grup, j.hari, j.waktu, j.ruang, d.namaDosen
        FROM krskhs k
        JOIN jadwal j ON k.jadwalId = j.jadwalId
        JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
        LEFT JOIN dosen d ON j.nik = d.nik
        WHERE k.noReg = ?
        ORDER BY mk.kodeMk
    ');
    $stmt->execute([$selectedNoReg]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $sks = (int)$row['sks'];
        $totalSks += $sks;
        $bobot = nilai_bobot($row['nilai']);
        if ($bobot !== null) {
            $totalSksNilai += $sks;
            $totalBobot    += $bobot * $sks;
        }
    }
}

$ips = $totalSksNilai > 0 ? number_format($totalBobot / $totalSksNilai, 2) : '0.00';

$pageTitle  = 'Lihat KRS & KHS Saya';
$activeMenu = 'lihat_krs';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Kartu Rencana Studi (KRS) &amp; Hasil Studi (KHS)</h1>
        <p class="text-muted mb-0">Tampilan KRS dan KHS milik sendiri.</p>
    </div>
    <?php if ($selectedNoReg > 0): ?>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(base_url('laporan/cetak_krs.php?noReg=' . $selectedNoReg)) ?>" target="_blank" class="btn btn-outline-dark">
                <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF KRS
            </a>
            <a href="<?= e(base_url('laporan/cetak_khs.php?noReg=' . $selectedNoReg)) ?>" target="_blank" class="btn btn-outline-dark">
                <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF KHS
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if (!$selectedReg): ?>
    <div class="alert alert-info">Anda belum memiliki data registrasi. Silakan buat di menu <a href="<?= e(base_url('mahasiswa/registrasi_krs.php')) ?>">Registrasi KRS</a>.</div>
<?php else: ?>
    <div class="card p-4 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-4">
                <div class="text-muted small">NIM</div>
                <div class="fw-bold fs-5"><code><?= e($mhs['nim'] ?? $nim) ?></code></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Nama Mahasiswa</div>
                <div class="fw-bold fs-5"><?= e($mhs['nama'] ?? $user['namaLengkap']) ?></div>
            </div>
            <div class="col-md-4">
                <form method="get" action="" class="d-flex align-items-center gap-2">
                    <label class="text-muted small text-nowrap">Registrasi:</label>
                    <select name="noReg" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($registrasiList as $r): ?>
                            <option value="<?= (int)$r['noReg'] ?>" <?= (int)$r['noReg'] === $selectedNoReg ? 'selected' : '' ?>>
                                #<?= (int)$r['noReg'] ?> &ndash; <?= e(format_tanggal($r['tanggal'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kode MK</th>
                            <th>Nama Mata Kuliah</th>
                            <th class="text-center">SKS</th>
                            <th class="text-center">Grup</th>
                            <th>Jadwal</th>
                            <th>Dosen Pengampu</th>
                            <th class="text-center">Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><code><?= e($row['kodeMk']) ?></code></td>
                                <td><?= e($row['namaMk']) ?></td>
                                <td class="text-center"><?= (int)$row['sks'] ?></td>
                                <td class="text-center"><?= e($row['grup']) ?></td>
                                <td class="small"><?= e($row['hari'] . ' ' . $row['waktu']) ?> (<?= e($row['ruang']) ?>)</td>
                                <td class="small"><?= e($row['namaDosen']) ?></td>
                                <td class="text-center">
                                    <?php if ($row['nilai'] !== null && $row['nilai'] !== ''): ?>
                                        <span class="badge text-bg-success fs-6"><?= e($row['nilai']) ?></span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Belum Dinilai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada mata kuliah pada registrasi ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light d-flex flex-wrap justify-content-between align-items-center p-3">
            <div><strong>Total SKS:</strong> <?= $totalSks ?> SKS (<?= $totalSksNilai ?> SKS sudah dinilai)</div>
            <div class="fs-5"><strong>IP Sementara:</strong> <span class="badge text-bg-primary"><?= $ips ?></span></div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
