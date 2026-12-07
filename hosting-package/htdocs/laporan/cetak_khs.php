<?php
require_once __DIR__ . '/pdf_engine.php';

$user = cek_role(['dosen', 'mahasiswa']);
$pdo  = getPdo();

if ($user['role'] === 'mahasiswa') {
    $nim   = $user['refId'] ?? '';
    $noReg = (int)($_GET['noReg'] ?? 0);

    if ($noReg <= 0) {
        $latest = $pdo->prepare('SELECT noReg FROM registrasi WHERE nim = ? ORDER BY noReg DESC LIMIT 1');
        $latest->execute([$nim]);
        $noReg = (int)$latest->fetchColumn();
    }

    $regStmt = $pdo->prepare('SELECT r.noReg, r.tanggal, m.nim, m.nama FROM registrasi r JOIN mahasiswa m ON r.nim = m.nim WHERE r.noReg = ? AND r.nim = ?');
    $regStmt->execute([$noReg, $nim]);
    $reg = $regStmt->fetch();

    if (!$reg) {
        flash_message(base_url('mahasiswa/lihat_krs.php'), 'error', 'Data KHS tidak ditemukan.');
    }

    $stmt = $pdo->prepare('
        SELECT mk.kodeMk, mk.namaMk, mk.sks, j.grup, k.nilai
        FROM krskhs k
        JOIN jadwal j ON k.jadwalId = j.jadwalId
        JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
        WHERE k.noReg = ?
        ORDER BY mk.kodeMk
    ');
    $stmt->execute([$noReg]);
    $rows = $stmt->fetchAll();

    $totalSks      = 0;
    $totalSksNilai = 0;
    $totalBobot    = 0.0;
    $rowsHtml      = '';

    foreach ($rows as $i => $row) {
        $sks = (int)$row['sks'];
        $totalSks += $sks;
        $bobot = nilai_bobot($row['nilai']);
        if ($bobot !== null) {
            $totalSksNilai += $sks;
            $totalBobot    += $bobot * $sks;
        }
        $nilaiTampil = ($row['nilai'] !== null && $row['nilai'] !== '') ? $row['nilai'] : '-';
        $rowsHtml .= '<tr>'
            . '<td style="text-align:center;">' . ($i + 1) . '</td>'
            . '<td>' . e($row['kodeMk']) . '</td>'
            . '<td>' . e($row['namaMk']) . '</td>'
            . '<td style="text-align:center;">' . $sks . '</td>'
            . '<td style="text-align:center;">' . e($row['grup']) . '</td>'
            . '<td style="text-align:center;font-weight:bold;">' . e($nilaiTampil) . '</td>'
            . '</tr>';
    }
    if ($rowsHtml === '') {
        $rowsHtml = '<tr><td colspan="6" style="text-align:center;color:#64748b;padding:14px;">Belum ada mata kuliah pada KHS ini.</td></tr>';
    }

    $ips = $totalSksNilai > 0 ? number_format($totalBobot / $totalSksNilai, 2) : '0.00';

    $metaBox = '<div class="meta-box">'
        . '<strong>NIM:</strong> ' . e($reg['nim']) . ' | <strong>Nama Mahasiswa:</strong> ' . e($reg['nama']) . '<br>'
        . '<strong>No. Registrasi:</strong> #' . e($reg['noReg']) . ' | <strong>Tanggal Registrasi:</strong> ' . e(format_tanggal($reg['tanggal']))
        . '</div>';

    $metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
              . 'Total SKS: ' . $totalSks . ' SKS<br>'
              . '<strong>Indeks Prestasi (IP): ' . $ips . '</strong>';

    $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
        . pdf_kop_surat('KARTU HASIL STUDI (KHS)')
        . $metaBox
        . '<table class="data">
            <thead><tr>
                <th style="width:28px;text-align:center;">No</th>
                <th style="width:65px;">Kode MK</th>
                <th>Nama Mata Kuliah</th>
                <th style="width:42px;text-align:center;">SKS</th>
                <th style="width:42px;text-align:center;">Grup</th>
                <th style="width:55px;text-align:center;">Nilai</th>
            </tr></thead>
            <tbody>' . $rowsHtml . '</tbody>
           </table>'
        . pdf_footer_pengesahan($metaKiri, 'Ketua Program Studi Sistem Informasi')
        . '</body></html>';

    render_pdf($html, 'khs-' . $reg['nim'] . '-reg' . $reg['noReg'] . '.pdf');
}

// Mode Dosen: cetak daftar nilai seluruh mahasiswa
$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE m.nim LIKE :k1 OR m.nama LIKE :k2 OR mk.kodeMk LIKE :k3 OR mk.namaMk LIKE :k4' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%", 'k3' => "%$cari%", 'k4' => "%$cari%"] : [];

$stmt = $pdo->prepare("
    SELECT k.idKrs, k.nilai, r.noReg, m.nim, m.nama, mk.kodeMk, mk.namaMk, mk.sks, j.grup
    FROM krskhs k
    JOIN registrasi r ON k.noReg = r.noReg
    JOIN mahasiswa m ON r.nim = m.nim
    JOIN jadwal j ON k.jadwalId = j.jadwalId
    JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
    $where
    ORDER BY m.nim, mk.kodeMk
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$rowsHtml = '';
foreach ($rows as $i => $row) {
    $nilaiTampil = ($row['nilai'] !== null && $row['nilai'] !== '') ? $row['nilai'] : '-';
    $rowsHtml .= '<tr>'
        . '<td style="text-align:center;">' . ($i + 1) . '</td>'
        . '<td>' . e($row['nim']) . '</td>'
        . '<td>' . e($row['nama']) . '</td>'
        . '<td>' . e($row['kodeMk']) . '</td>'
        . '<td>' . e($row['namaMk']) . '</td>'
        . '<td style="text-align:center;">' . e($row['grup']) . '</td>'
        . '<td style="text-align:center;">' . e($row['sks']) . '</td>'
        . '<td style="text-align:center;font-weight:bold;">' . e($nilaiTampil) . '</td>'
        . '</tr>';
}
if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="8" style="text-align:center;color:#64748b;padding:14px;">Belum ada data nilai KRS/KHS mahasiswa.</td></tr>';
}

$metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
          . 'Total Entri Nilai: ' . count($rows) . ' Baris';

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
    . pdf_kop_surat('DAFTAR NILAI MAHASISWA (KHS)')
    . '<table class="data">
        <thead><tr>
            <th style="width:28px;text-align:center;">No</th>
            <th style="width:68px;">NIM</th>
            <th>Nama Mahasiswa</th>
            <th style="width:55px;">Kode</th>
            <th>Mata Kuliah</th>
            <th style="width:34px;text-align:center;">Grup</th>
            <th style="width:34px;text-align:center;">SKS</th>
            <th style="width:42px;text-align:center;">Nilai</th>
        </tr></thead>
        <tbody>' . $rowsHtml . '</tbody>
       </table>'
    . pdf_footer_pengesahan($metaKiri, 'Ketua Program Studi Sistem Informasi', $user['namaLengkap'])
    . '</body></html>';

render_pdf($html, 'daftar-nilai-khs-' . date('Ymd-His') . '.pdf');
