<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['biro']);
$pdo  = getPdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $status = 'success';
    $pesan  = '';

    if ($aksi === 'tambah_reg') {
        $nim     = trim($_POST['nim'] ?? '');
        $tanggal = trim($_POST['tanggal'] ?? date('Y-m-d'));
        try {
            $pdo->prepare('INSERT INTO registrasi (tanggal, nim) VALUES (?, ?)')->execute([$tanggal, $nim]);
            $pesan = 'Registrasi mahasiswa ' . $nim . ' berhasil dibuat.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal membuat registrasi: pastikan NIM valid.';
        }
    } elseif ($aksi === 'edit_reg') {
        $noReg   = (int)($_POST['noReg'] ?? 0);
        $nim     = trim($_POST['nim'] ?? '');
        $tanggal = trim($_POST['tanggal'] ?? date('Y-m-d'));
        try {
            $pdo->prepare('UPDATE registrasi SET tanggal = ?, nim = ? WHERE noReg = ?')->execute([$tanggal, $nim, $noReg]);
            $pesan = 'Data registrasi #' . $noReg . ' berhasil diperbarui.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal memperbarui registrasi.';
        }
    } elseif ($aksi === 'hapus_reg') {
        $noReg = (int)($_POST['noReg'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM registrasi WHERE noReg = ?')->execute([$noReg]);
            $pesan = 'Data registrasi #' . $noReg . ' berhasil dihapus.';
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal menghapus: Registrasi masih memiliki mata kuliah pada KRS.';
        }
    }

    flash_message(base_url('akademik/registrasi.php'), $status, $pesan);
}

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE m.nim LIKE :k1 OR m.nama LIKE :k2 OR r.noReg LIKE :k3' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%", 'k3' => "%$cari%"] : [];

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM registrasi r JOIN mahasiswa m ON r.nim = m.nim $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$pg   = paginate_params($totalRows, 10);
$stmt = $pdo->prepare("
    SELECT r.noReg, r.tanggal, r.nim, m.nama,
           COUNT(k.idKrs) AS totalMk,
           COALESCE(SUM(mk.sks), 0) AS totalSks
    FROM registrasi r
    JOIN mahasiswa m ON r.nim = m.nim
    LEFT JOIN krskhs k ON r.noReg = k.noReg
    LEFT JOIN jadwal j ON k.jadwalId = j.jadwalId
    LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
    $where
    GROUP BY r.noReg, r.tanggal, r.nim, m.nama
    ORDER BY r.noReg DESC
    LIMIT {$pg['perPage']} OFFSET {$pg['offset']}
");
$stmt->execute($params);
$list = $stmt->fetchAll();

$allMhs = $pdo->query('SELECT nim, nama FROM mahasiswa ORDER BY nim')->fetchAll();
[$allJadwal] = fetch_view_jadwal($pdo);

$pageTitle  = 'Data Registrasi Mahasiswa';
$activeMenu = 'registrasi';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Data Registrasi Mahasiswa</h1>
        <p class="text-muted mb-0">Kelola registrasi semester mahasiswa dan cetak daftar presensi kelas.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahReg">
            <i class="bi bi-plus-lg me-1"></i>TAMBAH REGISTRASI
        </button>
        <a href="<?= e(base_url('laporan/cetak_presensi.php')) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF Presensi (Rekap)
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(base_url('laporan/cetak_presensi.php')) ?>" target="_blank" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label fw-semibold mb-1"><i class="bi bi-printer me-1 text-danger"></i>Cetak Daftar Presensi per Kelas Jadwal</label>
                <select name="jadwalId" class="form-select" required>
                    <option value="">-- Pilih Kelas Jadwal untuk Cetak Presensi --</option>
                    <?php foreach ($allJadwal as $j): ?>
                        <option value="<?= (int)$j['jadwalId'] ?>">
                            <?= e($j['kodeMk'] . ' - ' . $j['namaMk'] . ' (Grup ' . $j['grup'] . ', ' . $j['hari'] . ' ' . $j['waktu'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-dark w-100">
                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Cetak Presensi Kelas
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <strong><i class="bi bi-clipboard-check me-2 text-primary"></i>Daftar Registrasi (<?= $totalRows ?>)</strong>
        <form method="get" action="" class="input-group" style="max-width: 320px;">
            <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari nomor registrasi, NIM, atau nama" aria-label="Cari registrasi">
            <button class="btn btn-primary" type="submit" aria-label="Cari registrasi"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No Reg</th>
                        <th>Tanggal</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Total MK / SKS</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $i => $r): ?>
                        <tr>
                            <td><?= $pg['offset'] + $i + 1 ?></td>
                            <td><code>#<?= (int)$r['noReg'] ?></code></td>
                            <td><?= e(format_tanggal($r['tanggal'])) ?></td>
                            <td><code><?= e($r['nim']) ?></code></td>
                            <td><?= e($r['nama']) ?></td>
                            <td><?= (int)$r['totalMk'] ?> MK (<?= (int)$r['totalSks'] ?> SKS)</td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="<?= e(base_url('laporan/cetak_krs.php?noReg=' . (int)$r['noReg'])) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Cetak KRS" aria-label="Cetak KRS registrasi <?= (int)$r['noReg'] ?>">
                                        <i class="bi bi-file-earmark-pdf text-danger"></i> KRS
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-reg"
                                            data-bs-toggle="modal" data-bs-target="#modalEditReg"
                                            data-noreg="<?= (int)$r['noReg'] ?>"
                                            data-nim="<?= e($r['nim']) ?>"
                                            data-tanggal="<?= e($r['tanggal']) ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                    <form method="post" action="" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus_reg">
                                        <input type="hidden" name="noReg" value="<?= (int)$r['noReg'] ?>">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" data-label="Registrasi #<?= (int)$r['noReg'] ?>">
                                            <i class="bi bi-trash me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$list): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Data registrasi tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, 'entitas', ['cari' => $cari]) ?>
    </div>
</div>

<div class="modal fade" id="modalTambahReg" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Registrasi Mahasiswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah_reg">
                <div class="mb-3">
                    <label class="form-label">Mahasiswa (FK NIM)</label>
                    <select name="nim" class="form-select" required>
                        <option value="">-- Pilih Mahasiswa --</option>
                        <?php foreach ($allMhs as $m): ?>
                            <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' - ' . $m['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Tanggal Registrasi</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Simpan Registrasi</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditReg" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Registrasi Mahasiswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="edit_reg">
                <input type="hidden" name="noReg" id="editNoReg">
                <div class="mb-3">
                    <label class="form-label">Mahasiswa (FK NIM)</label>
                    <select name="nim" id="editNimReg" class="form-select" required>
                        <?php foreach ($allMhs as $m): ?>
                            <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' - ' . $m['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Tanggal Registrasi</label>
                    <input type="date" name="tanggal" id="editTglReg" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Simpan Perubahan</button></div>
        </form>
    </div>
</div>

<?php
$extraScripts = '<script>
document.querySelectorAll(".btn-edit-reg").forEach((b) => {
    b.addEventListener("click", () => {
        document.getElementById("editNoReg").value  = b.dataset.noreg;
        document.getElementById("editNimReg").value = b.dataset.nim;
        document.getElementById("editTglReg").value = b.dataset.tanggal;
    });
});
</script>';
include __DIR__ . '/../includes/footer.php';
?>
