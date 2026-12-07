<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $status = 'success';
    $pesan  = '';

    if ($aksi === 'tambah') {
        $kodeMk = strtoupper(trim($_POST['kodeMk'] ?? ''));
        $namaMk = trim($_POST['namaMk'] ?? '');
        $sks    = (int)($_POST['sks'] ?? 2);
        try {
            $pdo->prepare('INSERT INTO matakuliah (kodeMk, namaMk, sks) VALUES (?, ?, ?)')->execute([$kodeMk, $namaMk, $sks]);
            $pesan = 'Mata kuliah ' . $kodeMk . ' berhasil ditambahkan.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal menyimpan: Kode MK mungkin sudah terdaftar.';
        }
    } elseif ($aksi === 'edit') {
        $kodeMk = trim($_POST['kodeMk'] ?? '');
        $namaMk = trim($_POST['namaMk'] ?? '');
        $sks    = (int)($_POST['sks'] ?? 2);
        try {
            $pdo->prepare('UPDATE matakuliah SET namaMk = ?, sks = ? WHERE kodeMk = ?')->execute([$namaMk, $sks, $kodeMk]);
            $pesan = 'Mata kuliah ' . $kodeMk . ' berhasil diperbarui.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal memperbarui mata kuliah.';
        }
    } elseif ($aksi === 'hapus') {
        $kodeMk = trim($_POST['kodeMk'] ?? '');
        try {
            $pdo->prepare('DELETE FROM matakuliah WHERE kodeMk = ?')->execute([$kodeMk]);
            $pesan = 'Mata kuliah ' . $kodeMk . ' berhasil dihapus.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal menghapus: Mata kuliah masih digunakan di jadwal perkuliahan.';
        }
    }

    flash_message(base_url('dosen/matakuliah.php'), $status, $pesan);
}

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE kodeMk LIKE :k1 OR namaMk LIKE :k2' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%"] : [];

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM matakuliah $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$pg   = paginate_params($totalRows, 10);
$stmt = $pdo->prepare("SELECT * FROM matakuliah $where ORDER BY kodeMk LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle  = 'Data Matakuliah';
$activeMenu = 'matakuliah';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Data Mata Kuliah</h1>
        <p class="text-muted mb-0">Kelola data mata kuliah dan cetak laporan PDF.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahMk">
            <i class="bi bi-plus-lg me-1"></i>TAMBAH BARU
        </button>
        <a href="<?= e(base_url('laporan/cetak_matakuliah.php')) . ($cari !== '' ? '?cari=' . urlencode($cari) : '') ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF Laporan
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <strong><i class="bi bi-book me-2 text-primary"></i>Daftar Matakuliah (<?= $totalRows ?>)</strong>
        <form method="get" action="" class="input-group" style="max-width: 320px;">
            <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari kode atau nama mata kuliah" aria-label="Cari mata kuliah">
            <button class="btn btn-primary" type="submit" aria-label="Cari mata kuliah"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode MK</th>
                        <th>Nama Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $i => $mk): ?>
                        <tr>
                            <td><?= $pg['offset'] + $i + 1 ?></td>
                            <td><code><?= e($mk['kodeMk']) ?></code></td>
                            <td><?= e($mk['namaMk']) ?></td>
                            <td><?= (int)$mk['sks'] ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-mk"
                                            data-bs-toggle="modal" data-bs-target="#modalEditMk"
                                            data-kode="<?= e($mk['kodeMk']) ?>"
                                            data-nama="<?= e($mk['namaMk']) ?>"
                                            data-sks="<?= (int)$mk['sks'] ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                    <form method="post" action="" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="kodeMk" value="<?= e($mk['kodeMk']) ?>">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" data-label="<?= e($mk['namaMk']) ?>">
                                            <i class="bi bi-trash me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$list): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Data mata kuliah tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, 'entitas', ['cari' => $cari]) ?>
    </div>
</div>

<div class="modal fade" id="modalTambahMk" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Mata Kuliah</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-3"><label class="form-label">Kode MK (maks. 6 karakter)</label><input type="text" name="kodeMk" class="form-control" maxlength="6" required></div>
                <div class="mb-3"><label class="form-label">Nama Mata Kuliah</label><input type="text" name="namaMk" class="form-control" maxlength="40" required></div>
                <div class="mb-2"><label class="form-label">SKS</label><input type="number" name="sks" class="form-control" min="1" max="6" value="3" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Simpan Data</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditMk" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Mata Kuliah</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="edit">
                <div class="mb-3"><label class="form-label">Kode MK</label><input type="text" name="kodeMk" id="editKodeMk" class="form-control bg-light" readonly required></div>
                <div class="mb-3"><label class="form-label">Nama Mata Kuliah</label><input type="text" name="namaMk" id="editNamaMk" class="form-control" maxlength="40" required></div>
                <div class="mb-2"><label class="form-label">SKS</label><input type="number" name="sks" id="editSksMk" class="form-control" min="1" max="6" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Simpan Perubahan</button></div>
        </form>
    </div>
</div>

<?php
$extraScripts = '<script>
document.querySelectorAll(".btn-edit-mk").forEach((b) => {
    b.addEventListener("click", () => {
        document.getElementById("editKodeMk").value = b.dataset.kode;
        document.getElementById("editNamaMk").value = b.dataset.nama;
        document.getElementById("editSksMk").value  = b.dataset.sks;
    });
});
</script>';
include __DIR__ . '/../includes/footer.php';
?>
