<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $status = 'success';
    $pesan  = '';

    if ($aksi === 'tambah') {
        $nik       = strtoupper(trim($_POST['nik'] ?? ''));
        $namaDosen = trim($_POST['namaDosen'] ?? '');
        try {
            $pdo->prepare('INSERT INTO dosen (nik, namaDosen) VALUES (?, ?)')->execute([$nik, $namaDosen]);
            $pesan = 'Dosen ' . $namaDosen . ' berhasil ditambahkan.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal menyimpan: NIK mungkin sudah terdaftar.';
        }
    } elseif ($aksi === 'edit') {
        $nik       = trim($_POST['nik'] ?? '');
        $namaDosen = trim($_POST['namaDosen'] ?? '');
        try {
            $pdo->prepare('UPDATE dosen SET namaDosen = ? WHERE nik = ?')->execute([$namaDosen, $nik]);
            $pesan = 'Data dosen ' . $nik . ' berhasil diperbarui.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal memperbarui data dosen.';
        }
    } elseif ($aksi === 'hapus') {
        $nik = trim($_POST['nik'] ?? '');
        try {
            $pdo->prepare('DELETE FROM dosen WHERE nik = ?')->execute([$nik]);
            $pesan = 'Data dosen ' . $nik . ' berhasil dihapus.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal menghapus: Dosen masih mengampu jadwal perkuliahan.';
        }
    }

    flash_message(base_url('dosen/data_dosen.php'), $status, $pesan);
}

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE nik LIKE :k1 OR namaDosen LIKE :k2' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%"] : [];

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM dosen $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$pg   = paginate_params($totalRows, 10);
$stmt = $pdo->prepare("SELECT * FROM dosen $where ORDER BY nik LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle  = 'Data Dosen';
$activeMenu = 'dosen';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Data Dosen</h1>
        <p class="text-muted mb-0">Kelola data dosen pengampu dan cetak laporan PDF.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahDosen">
            <i class="bi bi-plus-lg me-1"></i>TAMBAH BARU
        </button>
        <a href="<?= e(base_url('laporan/cetak_dosen.php')) . ($cari !== '' ? '?cari=' . urlencode($cari) : '') ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF Laporan
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <strong><i class="bi bi-person-badge me-2 text-primary"></i>Daftar Dosen (<?= $totalRows ?>)</strong>
        <form method="get" action="" class="input-group" style="max-width: 320px;">
            <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari NIK atau nama dosen" aria-label="Cari dosen">
            <button class="btn btn-primary" type="submit" aria-label="Cari dosen"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>NIK</th>
                        <th>Nama Lengkap &amp; Gelar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $i => $d): ?>
                        <tr>
                            <td><?= $pg['offset'] + $i + 1 ?></td>
                            <td><code><?= e($d['nik']) ?></code></td>
                            <td><?= e($d['namaDosen']) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-dosen"
                                            data-bs-toggle="modal" data-bs-target="#modalEditDosen"
                                            data-nik="<?= e($d['nik']) ?>"
                                            data-nama="<?= e($d['namaDosen']) ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                    <form method="post" action="" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="nik" value="<?= e($d['nik']) ?>">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" data-label="<?= e($d['namaDosen']) ?>">
                                            <i class="bi bi-trash me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$list): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Data dosen tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, 'entitas', ['cari' => $cari]) ?>
    </div>
</div>

<div class="modal fade" id="modalTambahDosen" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Dosen</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-3">
                    <label class="form-label">NIK (Nomor Induk Kepegawaian)</label>
                    <input type="text" name="nik" class="form-control" maxlength="7" required>
                    <div class="form-text">* NIK harus unik dan terdiri dari 7 karakter.</div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama Dosen</label>
                    <input type="text" name="namaDosen" class="form-control" maxlength="35" required>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">SIMPAN DATA</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditDosen" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Dosen</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="edit">
                <div class="mb-3"><label class="form-label">NIK</label><input type="text" name="nik" id="editNikDosen" class="form-control bg-light" readonly required></div>
                <div class="mb-2"><label class="form-label">Nama Dosen</label><input type="text" name="namaDosen" id="editNamaDosen" class="form-control" maxlength="35" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">SIMPAN PERUBAHAN</button></div>
        </form>
    </div>
</div>

<?php
$extraScripts = '<script>
document.querySelectorAll(".btn-edit-dosen").forEach((b) => {
    b.addEventListener("click", () => {
        document.getElementById("editNikDosen").value  = b.dataset.nik;
        document.getElementById("editNamaDosen").value = b.dataset.nama;
    });
});
</script>';
include __DIR__ . '/../includes/footer.php';
?>
