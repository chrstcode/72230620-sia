<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'update_nilai') {
    $idKrs = (int)($_POST['idKrs'] ?? 0);
    $nilai = strtoupper(trim($_POST['nilai'] ?? ''));
    $valid = ['', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'];

    if (!in_array($nilai, $valid, true)) {
        flash_message(base_url('dosen/nilai_krs.php'), 'error', 'Nilai tidak valid.');
    }

    $nilaiDb = $nilai === '' ? null : $nilai;
    $pdo->prepare('UPDATE krskhs SET nilai = ? WHERE idKrs = ?')->execute([$nilaiDb, $idKrs]);
    flash_message(base_url('dosen/nilai_krs.php'), 'success', 'Nilai mahasiswa berhasil diperbarui.');
}

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE m.nim LIKE :k1 OR m.nama LIKE :k2 OR mk.kodeMk LIKE :k3 OR mk.namaMk LIKE :k4' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%", 'k3' => "%$cari%", 'k4' => "%$cari%"] : [];

$baseFrom = 'FROM krskhs k
    JOIN registrasi r ON k.noReg = r.noReg
    JOIN mahasiswa m ON r.nim = m.nim
    JOIN jadwal j ON k.jadwalId = j.jadwalId
    JOIN matakuliah mk ON j.kodeMk = mk.kodeMk';

$countStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$pg   = paginate_params($totalRows, 10);
$stmt = $pdo->prepare("
    SELECT k.idKrs, k.nilai, r.noReg, m.nim, m.nama, mk.kodeMk, mk.namaMk, mk.sks, j.grup, j.hari, j.waktu
    $baseFrom
    $where
    ORDER BY m.nim, mk.kodeMk
    LIMIT {$pg['perPage']} OFFSET {$pg['offset']}
");
$stmt->execute($params);
$list = $stmt->fetchAll();

$gradeOptions = ['' => '- Belum Dinilai -', 'A' => 'A', 'A-' => 'A-', 'B+' => 'B+', 'B' => 'B', 'B-' => 'B-', 'C+' => 'C+', 'C' => 'C', 'D' => 'D', 'E' => 'E'];

$pageTitle  = 'Akses & Nilai KRS/KHS';
$activeMenu = 'nilai_krs';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Akses KRS / KHS &amp; Input Nilai</h1>
        <p class="text-muted mb-0">Kelola nilai mahasiswa dan cetak PDF Daftar Nilai (KHS).</p>
    </div>
    <a href="<?= e(base_url('laporan/cetak_khs.php')) . ($cari !== '' ? '?cari=' . urlencode($cari) : '') ?>" target="_blank" class="btn btn-outline-dark">
        <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF Daftar Nilai (KHS)
    </a>
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <strong><i class="bi bi-journal-check me-2 text-primary"></i>Daftar Nilai Mahasiswa (<?= $totalRows ?>)</strong>
        <form method="get" action="" class="input-group" style="max-width: 320px;">
            <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari NIM, nama, atau mata kuliah" aria-label="Cari nilai KRS/KHS">
            <button class="btn btn-primary" type="submit" aria-label="Cari nilai KRS/KHS"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th>Jadwal</th>
                        <th>Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $i => $row): ?>
                        <tr>
                            <td><?= $pg['offset'] + $i + 1 ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama']) ?></div>
                                <div class="small text-muted"><?= e($row['nim']) ?> (Reg #<?= (int)$row['noReg'] ?>)</div>
                            </td>
                            <td>
                                <code><?= e($row['kodeMk']) ?></code>
                                <div><?= e($row['namaMk']) ?> (<?= (int)$row['sks'] ?> SKS)</div>
                            </td>
                            <td class="small"><?= e($row['hari'] . ' ' . $row['waktu']) ?> (Grup <?= e($row['grup']) ?>)</td>
                            <td>
                                <?php if ($row['nilai'] !== null && $row['nilai'] !== ''): ?>
                                    <span class="badge text-bg-success fs-6"><?= e($row['nilai']) ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Belum Dinilai</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" action="" class="d-flex gap-1 align-items-center">
                                    <input type="hidden" name="aksi" value="update_nilai">
                                    <input type="hidden" name="idKrs" value="<?= (int)$row['idKrs'] ?>">
                                    <select name="nilai" class="form-select form-select-sm" style="width: auto;">
                                        <?php foreach ($gradeOptions as $val => $label): ?>
                                            <option value="<?= e($val) ?>" <?= (string)($row['nilai'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$list): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data KRS/KHS mahasiswa.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, 'entitas', ['cari' => $cari]) ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
