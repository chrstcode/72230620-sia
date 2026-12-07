<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['mahasiswa']);
$pdo  = getPdo();
$nim  = $user['refId'] ?? '';

function owns_registrasi(PDO $pdo, int $noReg, string $nim): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM registrasi WHERE noReg = ? AND nim = ?');
    $stmt->execute([$noReg, $nim]);
    return (int)$stmt->fetchColumn() > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $status = 'success';
    $pesan  = '';

    if ($aksi === 'buat_registrasi') {
        $tanggal = trim($_POST['tanggal'] ?? date('Y-m-d'));
        try {
            $pdo->prepare('INSERT INTO registrasi (tanggal, nim) VALUES (?, ?)')->execute([$tanggal, $nim]);
            $newNoReg = (int)$pdo->lastInsertId();
            flash_message(base_url('mahasiswa/registrasi_krs.php?noReg=' . $newNoReg), 'success', 'Registrasi semester #' . $newNoReg . ' berhasil dibuat.');
        } catch (PDOException) {
            $status = 'error';
            $pesan  = 'Gagal membuat registrasi baru.';
        }
    } elseif ($aksi === 'tambah_krs') {
        $noReg    = (int)($_POST['noReg'] ?? 0);
        $jadwalId = (int)($_POST['jadwalId'] ?? 0);

        if (!owns_registrasi($pdo, $noReg, $nim)) {
            flash_message(base_url('mahasiswa/registrasi_krs.php'), 'error', 'Anda hanya dapat mengisi KRS milik sendiri.');
        }

        $cekDup = $pdo->prepare('SELECT COUNT(*) FROM krskhs WHERE noReg = ? AND jadwalId = ?');
        $cekDup->execute([$noReg, $jadwalId]);
        if ((int)$cekDup->fetchColumn() > 0) {
            flash_message(base_url('mahasiswa/registrasi_krs.php?noReg=' . $noReg), 'error', 'Kelas jadwal tersebut sudah diambil pada registrasi ini.');
        }

        try {
            $pdo->prepare('INSERT INTO krskhs (noReg, jadwalId, nilai) VALUES (?, ?, NULL)')->execute([$noReg, $jadwalId]);
            flash_message(base_url('mahasiswa/registrasi_krs.php?noReg=' . $noReg), 'success', 'Mata kuliah berhasil ditambahkan ke KRS.');
        } catch (PDOException) {
            flash_message(base_url('mahasiswa/registrasi_krs.php?noReg=' . $noReg), 'error', 'Gagal menambahkan mata kuliah ke KRS.');
        }
    } elseif ($aksi === 'hapus_krs') {
        $idKrs = (int)($_POST['idKrs'] ?? 0);
        $noReg = (int)($_POST['noReg'] ?? 0);

        if (!owns_registrasi($pdo, $noReg, $nim)) {
            flash_message(base_url('mahasiswa/registrasi_krs.php'), 'error', 'Akses ditolak.');
        }

        $pdo->prepare('DELETE FROM krskhs WHERE idKrs = ? AND noReg = ?')->execute([$idKrs, $noReg]);
        flash_message(base_url('mahasiswa/registrasi_krs.php?noReg=' . $noReg), 'success', 'Mata kuliah berhasil dihapus dari KRS.');
    }

    flash_message(base_url('mahasiswa/registrasi_krs.php'), $status, $pesan);
}

$regStmt = $pdo->prepare('SELECT * FROM registrasi WHERE nim = ? ORDER BY noReg DESC');
$regStmt->execute([$nim]);
$registrasiList = $regStmt->fetchAll();

$selectedNoReg = (int)($_GET['noReg'] ?? ($registrasiList[0]['noReg'] ?? 0));
if ($selectedNoReg > 0 && !owns_registrasi($pdo, $selectedNoReg, $nim)) {
    $selectedNoReg = (int)($registrasiList[0]['noReg'] ?? 0);
}

$krsItems = [];
if ($selectedNoReg > 0) {
    $kStmt = $pdo->prepare('
        SELECT k.idKrs, k.nilai, j.jadwalId, j.hari, j.waktu, j.grup, j.ruang,
               mk.kodeMk, mk.namaMk, mk.sks, d.namaDosen
        FROM krskhs k
        JOIN jadwal j ON k.jadwalId = j.jadwalId
        JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
        LEFT JOIN dosen d ON j.nik = d.nik
        WHERE k.noReg = ?
        ORDER BY FIELD(j.hari, "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"), j.waktu
    ');
    $kStmt->execute([$selectedNoReg]);
    $krsItems = $kStmt->fetchAll();
}

[$allJadwal] = fetch_view_jadwal($pdo);

$pageTitle  = 'Registrasi & Pengambilan KRS';
$activeMenu = 'registrasi_krs';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="fw-bold mb-1">Registrasi &amp; Pengambilan KRS (NIM: <?= e($nim) ?>)</h1>
        <p class="text-muted mb-0">Buat registrasi semester dan pilih kelas jadwal yang akan diambil.</p>
    </div>
    <?php if ($selectedNoReg > 0): ?>
        <a href="<?= e(base_url('laporan/cetak_krs.php?noReg=' . $selectedNoReg)) ?>" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Cetak PDF KRS
        </a>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-3 mb-3">
            <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle me-1 text-primary"></i>Buat Registrasi Baru</h5>
            <form method="post" action="">
                <input type="hidden" name="aksi" value="buat_registrasi">
                <div class="mb-3">
                    <label class="form-label">NIM</label>
                    <input type="text" class="form-control bg-light" value="<?= e($nim . ' - ' . $user['namaLengkap']) ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tanggal Registrasi</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Buat Registrasi</button>
            </form>
        </div>

        <div class="card p-3">
            <h5 class="fw-bold mb-3"><i class="bi bi-list-ul me-1 text-primary"></i>Riwayat Registrasi Saya</h5>
            <?php if (!$registrasiList): ?>
                <p class="text-muted small mb-0">Belum ada data registrasi. Silakan buat registrasi terlebih dahulu.</p>
            <?php else: ?>
                <div class="list-group">
                    <?php foreach ($registrasiList as $r): ?>
                        <a href="?noReg=<?= (int)$r['noReg'] ?>"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (int)$r['noReg'] === $selectedNoReg ? 'active' : '' ?>">
                            <span><strong>Reg #<?= (int)$r['noReg'] ?></strong></span>
                            <small><?= e(format_tanggal($r['tanggal'])) ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($selectedNoReg > 0): ?>
            <div class="card p-3 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-journal-plus me-1 text-primary"></i>Pilih Kelas Jadwal (Registrasi #<?= $selectedNoReg ?>)</h5>
                <form method="post" action="" class="row g-2 align-items-end">
                    <input type="hidden" name="aksi" value="tambah_krs">
                    <input type="hidden" name="noReg" value="<?= $selectedNoReg ?>">
                    <div class="col-md-9">
                        <label class="form-label">Kelas Jadwal Tersedia</label>
                        <select name="jadwalId" class="form-select" required>
                            <option value="">-- Pilih Mata Kuliah &amp; Jadwal --</option>
                            <?php foreach ($allJadwal as $j): ?>
                                <option value="<?= (int)$j['jadwalId'] ?>">
                                    <?= e($j['kodeMk'] . ' - ' . $j['namaMk'] . ' (' . $j['sks'] . ' SKS, Grup ' . $j['grup'] . ') | ' . $j['hari'] . ' ' . $j['waktu'] . ' - ' . $j['namaDosen']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">Tambah ke KRS</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header bg-white p-3">
                    <strong><i class="bi bi-card-checklist me-2 text-primary"></i>Mata Kuliah Diambil pada Registrasi #<?= $selectedNoReg ?></strong>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kode</th>
                                    <th>Mata Kuliah</th>
                                    <th>SKS</th>
                                    <th>Grup</th>
                                    <th>Jadwal</th>
                                    <th>Dosen</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $totalSks = 0; ?>
                                <?php foreach ($krsItems as $i => $item): ?>
                                    <?php $totalSks += (int)$item['sks']; ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td><code><?= e($item['kodeMk']) ?></code></td>
                                        <td><?= e($item['namaMk']) ?></td>
                                        <td><?= (int)$item['sks'] ?></td>
                                        <td><?= e($item['grup']) ?></td>
                                        <td class="small"><?= e($item['hari'] . ' ' . $item['waktu']) ?><br><span class="text-muted"><?= e($item['ruang']) ?></span></td>
                                        <td class="small"><?= e($item['namaDosen']) ?></td>
                                        <td>
                                            <form method="post" action="" class="d-inline">
                                                <input type="hidden" name="aksi" value="hapus_krs">
                                                <input type="hidden" name="noReg" value="<?= $selectedNoReg ?>">
                                                <input type="hidden" name="idKrs" value="<?= (int)$item['idKrs'] ?>">
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" data-label="<?= e($item['namaMk']) ?>" aria-label="Hapus mata kuliah <?= e($item['namaMk']) ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$krsItems): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada mata kuliah yang dipilih.</td></tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if ($krsItems): ?>
                                <tfoot>
                                    <tr class="table-light fw-bold">
                                        <td colspan="3" class="text-end">Total SKS Diambil:</td>
                                        <td colspan="5"><?= $totalSks ?> SKS</td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Silakan buat registrasi baru di sebelah kiri untuk mulai mengisi KRS.</div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
