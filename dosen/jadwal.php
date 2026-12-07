<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $jadwalId = (int)($_POST['jadwalId'] ?? 0);
    try {
        $pdo->prepare('DELETE FROM jadwal WHERE jadwalId = ?')->execute([$jadwalId]);
        flash_message(base_url('dosen/jadwal.php'), 'success', 'Jadwal perkuliahan berhasil dihapus.');
    } catch (PDOException) {
        flash_message(base_url('dosen/jadwal.php'), 'error', 'Gagal menghapus: Jadwal sudah diambil oleh mahasiswa pada KRS.');
    }
}

$cari = trim($_GET['cari'] ?? '');
$perPage = 10;

// Hitung total terlebih dahulu lalu ambil slice paginasi dari view_jadwal
[, $totalRows] = fetch_view_jadwal($pdo, $cari, 1, 0);
$pg = paginate_params($totalRows, $perPage);
[$list] = fetch_view_jadwal($pdo, $cari, $pg['perPage'], $pg['offset']);

$pageTitle  = 'Data Jadwal Kuliah';
$activeMenu = 'jadwal';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Jadwal Kuliah</h1>
        <p class="text-muted mb-0">Menggunakan database view <code>view_jadwal</code> untuk integrasi Matakuliah &amp; Dosen.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('dosen/form_jadwal.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>+ TAMBAH JADWAL
        </a>
        <a href="<?= e(base_url('laporan/cetak_jadwal.php')) . ($cari !== '' ? '?cari=' . urlencode($cari) : '') ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF Laporan
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <strong><i class="bi bi-calendar-week me-2 text-primary"></i>Daftar Jadwal Perkuliahan (<?= $totalRows ?>)</strong>
        <form method="get" action="" class="input-group" style="max-width: 340px;">
            <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari hari, mata kuliah, dosen, atau ruang" aria-label="Cari jadwal">
            <button class="btn btn-primary" type="submit" aria-label="Cari jadwal"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Hari</th>
                        <th>Waktu</th>
                        <th>Kode</th>
                        <th>Nama Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Grup</th>
                        <th>NIK</th>
                        <th>Nama Dosen</th>
                        <th>Ruang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $i => $j): ?>
                        <tr>
                            <td><?= $pg['offset'] + $i + 1 ?></td>
                            <td><?= e($j['hari']) ?></td>
                            <td class="text-nowrap"><?= e($j['waktu']) ?></td>
                            <td><code><?= e($j['kodeMk']) ?></code></td>
                            <td><?= e($j['namaMk']) ?></td>
                            <td class="text-center"><?= (int)$j['sks'] ?></td>
                            <td class="text-center"><span class="badge text-bg-light border"><?= e($j['grup']) ?></span></td>
                            <td><code><?= e($j['nik']) ?></code></td>
                            <td><?= e($j['namaDosen']) ?></td>
                            <td><?= e($j['ruang']) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= e(base_url('dosen/edit_jadwal.php?id=' . (int)$j['jadwalId'])) ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </a>
                                    <form method="post" action="" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="jadwalId" value="<?= (int)$j['jadwalId'] ?>">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" data-label="<?= e($j['kodeMk'] . ' - ' . $j['namaMk']) ?>">
                                            <i class="bi bi-trash me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$list): ?>
                        <tr><td colspan="11" class="text-center text-muted py-4">Data jadwal perkuliahan tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, 'entitas jadwal', ['cari' => $cari]) ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
