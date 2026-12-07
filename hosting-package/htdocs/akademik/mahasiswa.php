<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['biro']);
$pdo  = getPdo();

define('KTM_UPLOAD_DIR', __DIR__ . '/../uploads/ktm');
define('KTM_UPLOAD_URL', base_url('uploads/ktm'));

function findKtmPhotoPath(string $nim): ?string
{
    $safeNim = preg_replace('/[^A-Za-z0-9_-]/', '', $nim);
    if ($safeNim === '') {
        return null;
    }
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = KTM_UPLOAD_DIR . '/' . $safeNim . '.' . $ext;
        if (is_file($path)) {
            return $path;
        }
    }
    return null;
}

function findKtmPhotoUrl(string $nim): ?string
{
    $path = findKtmPhotoPath($nim);
    return $path ? KTM_UPLOAD_URL . '/' . basename($path) . '?v=' . filemtime($path) : null;
}

function deleteKtmPhoto(string $nim): void
{
    $safeNim = preg_replace('/[^A-Za-z0-9_-]/', '', $nim);
    if ($safeNim === '') {
        return;
    }
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = KTM_UPLOAD_DIR . '/' . $safeNim . '.' . $ext;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function saveMahasiswaPhoto(string $nim, array $file): ?string
{
    $safeNim = preg_replace('/[^A-Za-z0-9_-]/', '', $nim);
    if ($safeNim === '' || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'Pastikan file gambar dipilih dengan benar.';
    }

    $maxSize = 2 * 1024 * 1024;
    $info    = @getimagesize($file['tmp_name']);
    $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (($file['size'] ?? 0) > $maxSize) {
        return 'Ukuran foto maksimal 2 MB.';
    }
    if (!$info || !isset($mimeMap[$info['mime']])) {
        return 'Format foto harus JPG, PNG, atau WEBP.';
    }

    if (!is_dir(KTM_UPLOAD_DIR)) {
        mkdir(KTM_UPLOAD_DIR, 0755, true);
    }

    deleteKtmPhoto($safeNim);
    $ext  = $mimeMap[$info['mime']];
    $dest = KTM_UPLOAD_DIR . '/' . $safeNim . '.' . $ext;

    return move_uploaded_file($file['tmp_name'], $dest) ? null : 'Gagal menyimpan file foto di server.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $status = 'success';
    $pesan  = '';

    if ($aksi === 'tambah') {
        $nim  = trim($_POST['nim'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $kota = trim($_POST['kota'] ?? '') ?: 'Yogyakarta';

        if (!preg_match('/^[A-Za-z0-9]{8}$/', $nim)) {
            flash_message(base_url('akademik/mahasiswa.php'), 'error', 'NIM harus tepat 8 karakter.');
        }

        try {
            $pdo->prepare('INSERT INTO mahasiswa (nim, nama, kota) VALUES (?, ?, ?)')->execute([$nim, $nama, $kota]);
            $pesan = 'Mahasiswa ' . $nama . ' berhasil ditambahkan.';

            if (!empty($_FILES['foto']['name']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $errFoto = saveMahasiswaPhoto($nim, $_FILES['foto']);
                if ($errFoto) {
                    $pesan .= ' Namun foto gagal diunggah: ' . $errFoto;
                }
            }
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal menyimpan: NIM mungkin sudah terdaftar.';
        }
    } elseif ($aksi === 'edit') {
        $nim  = trim($_POST['nim'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $kota = trim($_POST['kota'] ?? '') ?: 'Yogyakarta';
        try {
            $pdo->prepare('UPDATE mahasiswa SET nama = ?, kota = ? WHERE nim = ?')->execute([$nama, $kota, $nim]);
            $pesan = 'Data mahasiswa ' . $nim . ' berhasil diperbarui.';

            if (!empty($_FILES['foto']['name']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $errFoto = saveMahasiswaPhoto($nim, $_FILES['foto']);
                if ($errFoto) {
                    $status = 'error';
                    $pesan  = 'Data teks diperbarui, tetapi foto gagal: ' . $errFoto;
                }
            }
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal memperbarui data mahasiswa.';
        }
    } elseif ($aksi === 'hapus') {
        $nim = trim($_POST['nim'] ?? '');
        try {
            $pdo->prepare('DELETE FROM mahasiswa WHERE nim = ?')->execute([$nim]);
            deleteKtmPhoto($nim);
            $pesan = 'Data mahasiswa ' . $nim . ' berhasil dihapus.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal menghapus: Mahasiswa sudah memiliki riwayat registrasi KRS (ON DELETE RESTRICT).';
        }
    }

    flash_message(base_url('akademik/mahasiswa.php'), $status, $pesan);
}

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE nim LIKE :k1 OR nama LIKE :k2 OR kota LIKE :k3' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%", 'k3' => "%$cari%"] : [];

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM mahasiswa $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$pg   = paginate_params($totalRows, 10);
$stmt = $pdo->prepare("SELECT * FROM mahasiswa $where ORDER BY nim LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle  = 'Data Mahasiswa';
$activeMenu = 'mahasiswa';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Data Mahasiswa</h1>
        <p class="text-muted mb-0">Kelola data master mahasiswa, foto KTM, dan cetak laporan PDF.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahMhs">
            <i class="bi bi-plus-lg me-1"></i>Tambah Mahasiswa
        </button>
        <a href="<?= e(base_url('laporan/cetak_mahasiswa.php')) . ($cari !== '' ? '?cari=' . urlencode($cari) : '') ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF Laporan
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <strong><i class="bi bi-people me-2 text-primary"></i>Daftar Mahasiswa (<?= $totalRows ?>)</strong>
        <form method="get" action="" class="input-group" style="max-width: 320px;">
            <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari NIM, nama, atau kota" aria-label="Cari mahasiswa">
            <button class="btn btn-primary" type="submit" aria-label="Cari mahasiswa"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Foto</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Kota</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $i => $m): ?>
                        <?php $fotoUrl = findKtmPhotoUrl($m['nim']); ?>
                        <tr>
                            <td><?= $pg['offset'] + $i + 1 ?></td>
                            <td>
                                <span class="ktm-thumb">
                                    <?php if ($fotoUrl): ?>
                                        <img src="<?= e($fotoUrl) ?>" alt="Foto <?= e($m['nim']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                    <?php else: ?>
                                        <i class="bi bi-person text-muted"></i>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td><code><?= e($m['nim']) ?></code></td>
                            <td><?= e($m['nama']) ?></td>
                            <td><?= e($m['kota']) ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="<?= e(base_url('laporan/cetak_mahasiswa.php?mode=ktm&nim=' . urlencode($m['nim']))) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Cetak KTM" aria-label="Cetak KTM <?= e($m['nama']) ?>">
                                        <i class="bi bi-credit-card"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-mhs"
                                            data-bs-toggle="modal" data-bs-target="#modalEditMhs"
                                            data-nim="<?= e($m['nim']) ?>"
                                            data-nama="<?= e($m['nama']) ?>"
                                            data-kota="<?= e($m['kota']) ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                    <form method="post" action="" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="nim" value="<?= e($m['nim']) ?>">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" data-label="<?= e($m['nama']) ?>">
                                            <i class="bi bi-trash me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$list): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Data mahasiswa tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, 'entitas', ['cari' => $cari]) ?>
    </div>
</div>

<div class="modal fade" id="modalTambahMhs" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Mahasiswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-3">
                    <label class="form-label">NIM Mahasiswa</label>
                    <input type="text" name="nim" class="form-control" maxlength="8" minlength="8" required>
                    <div class="form-text">* NIM harus unik dan terdiri dari tepat 8 karakter.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Mahasiswa</label>
                    <input type="text" name="nama" class="form-control" maxlength="35" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Kota Asal</label>
                    <input type="text" name="kota" class="form-control" maxlength="25" value="Yogyakarta" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Foto KTM (Opsional, JPG/PNG/WEBP maks. 2MB)</label>
                    <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Simpan Mahasiswa</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditMhs" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Mahasiswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="edit">
                <div class="mb-3"><label class="form-label">NIM</label><input type="text" name="nim" id="editNimMhs" class="form-control bg-light" readonly required></div>
                <div class="mb-3"><label class="form-label">Nama Mahasiswa</label><input type="text" name="nama" id="editNamaMhs" class="form-control" maxlength="35" required></div>
                <div class="mb-3"><label class="form-label">Kota Asal</label><input type="text" name="kota" id="editKotaMhs" class="form-control" maxlength="25" required></div>
                <div class="mb-2"><label class="form-label">Ganti Foto KTM (Opsional)</label><input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Simpan Perubahan</button></div>
        </form>
    </div>
</div>

<?php
$extraScripts = '<script>
document.querySelectorAll(".btn-edit-mhs").forEach((b) => {
    b.addEventListener("click", () => {
        document.getElementById("editNimMhs").value  = b.dataset.nim;
        document.getElementById("editNamaMhs").value = b.dataset.nama;
        document.getElementById("editKotaMhs").value = b.dataset.kota;
    });
});
</script>';
include __DIR__ . '/../includes/footer.php';
?>
