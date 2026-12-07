<?php
require_once __DIR__ . '/../config/helper.php';

$user     = cek_role(['dosen']);
$pdo      = getPdo();
$jadwalId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM jadwal WHERE jadwalId = ? LIMIT 1');
$stmt->execute([$jadwalId]);
$jadwal = $stmt->fetch();

if (!$jadwal) {
    flash_message(base_url('dosen/jadwal.php'), 'error', 'Data jadwal tidak ditemukan.');
}

$allMk    = $pdo->query('SELECT kodeMk, namaMk, sks FROM matakuliah ORDER BY kodeMk')->fetchAll();
$allDosen = $pdo->query('SELECT nik, namaDosen FROM dosen ORDER BY nik')->fetchAll();

$pageTitle  = 'Edit Jadwal Perkuliahan';
$activeMenu = 'jadwal';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="mb-4">
    <h1 class="fw-bold mb-1">Edit Jadwal Kuliah</h1>
    <p class="text-muted mb-0">Perbarui jadwal kuliah ID <code>#<?= (int)$jadwal['jadwalId'] ?></code>.</p>
</div>

<div class="card p-4" style="max-width: 820px;">
    <form method="post" action="<?= e(base_url('dosen/proses_edit_jadwal.php')) ?>">
        <input type="hidden" name="jadwalId" value="<?= (int)$jadwal['jadwalId'] ?>">

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold"><i class="bi bi-book me-1"></i>Mata Kuliah</label>
                <select name="kodeMk" class="form-select" required>
                    <?php foreach ($allMk as $mk): ?>
                        <option value="<?= e($mk['kodeMk']) ?>" <?= $mk['kodeMk'] === $jadwal['kodeMk'] ? 'selected' : '' ?>>
                            <?= e($mk['kodeMk'] . ' - ' . $mk['namaMk'] . ' (' . $mk['sks'] . ' SKS)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold"><i class="bi bi-person-badge me-1"></i>Dosen Pengampu</label>
                <select name="nik" class="form-select" required>
                    <?php foreach ($allDosen as $d): ?>
                        <option value="<?= e($d['nik']) ?>" <?= $d['nik'] === $jadwal['nik'] ? 'selected' : '' ?>>
                            <?= e($d['nik'] . ' - ' . $d['namaDosen']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold"><i class="bi bi-calendar-day me-1"></i>Hari</label>
                <select name="hari" class="form-select" required>
                    <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h): ?>
                        <option value="<?= e($h) ?>" <?= $h === $jadwal['hari'] ? 'selected' : '' ?>><?= e($h) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold"><i class="bi bi-clock me-1"></i>Waktu Kuliah</label>
                <input type="text" name="waktu" class="form-control" maxlength="11" value="<?= e($jadwal['waktu']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold"><i class="bi bi-people me-1"></i>Grup</label>
                <input type="text" name="grup" class="form-control" maxlength="1" value="<?= e($jadwal['grup']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold"><i class="bi bi-building me-1"></i>Ruang</label>
                <input type="text" name="ruang" class="form-control" maxlength="25" value="<?= e($jadwal['ruang']) ?>" required>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= e(base_url('dosen/jadwal.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2-circle me-1"></i>Update Jadwal
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
