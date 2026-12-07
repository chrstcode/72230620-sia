<?php
require_once __DIR__ . '/pdf_engine.php';

$user     = cek_role(['biro']);
$pdo      = getPdo();
$jadwalId = (int)($_GET['jadwalId'] ?? 0);

if ($jadwalId > 0) {
    $jStmt = $pdo->prepare('
        SELECT j.*, m.namaMk, m.sks, d.namaDosen
        FROM jadwal j
        LEFT JOIN matakuliah m ON j.kodeMk = m.kodeMk
        LEFT JOIN dosen d ON j.nik = d.nik
        WHERE j.jadwalId = ?
    ');
    $jStmt->execute([$jadwalId]);
    $jadwal = $jStmt->fetch();

    if (!$jadwal) {
        flash_message(base_url('akademik/registrasi.php'), 'error', 'Jadwal tidak ditemukan untuk cetak presensi.');
    }

    $pStmt = $pdo->prepare('
        SELECT r.noReg, r.tanggal, mhs.nim, mhs.nama
        FROM krskhs k
        JOIN registrasi r ON k.noReg = r.noReg
        JOIN mahasiswa mhs ON r.nim = mhs.nim
        WHERE k.jadwalId = ?
        ORDER BY mhs.nim
    ');
    $pStmt->execute([$jadwalId]);
    $peserta = $pStmt->fetchAll();

    $rowsHtml = '';
    foreach ($peserta as $i => $p) {
        $rowsHtml .= '<tr>'
            . '<td style="text-align:center;">' . ($i + 1) . '</td>'
            . '<td>' . e($p['nim']) . '</td>'
            . '<td>' . e($p['nama']) . '</td>'
            . '<td style="text-align:center;">#' . e($p['noReg']) . '</td>'
            . '<td></td><td></td><td></td><td></td>'
            . '</tr>';
    }
    if ($rowsHtml === '') {
        $rowsHtml = '<tr><td colspan="8" style="text-align:center;color:#64748b;padding:14px;">Belum ada mahasiswa yang mengambil kelas jadwal ini.</td></tr>';
    }

    $metaBox = '<div class="meta-box">'
        . '<strong>Mata Kuliah:</strong> ' . e($jadwal['kodeMk'] . ' - ' . $jadwal['namaMk']) . ' (' . e($jadwal['sks']) . ' SKS, Grup ' . e($jadwal['grup']) . ')<br>'
        . '<strong>Dosen Pengampu:</strong> ' . e($jadwal['namaDosen'] ?? '-') . ' | <strong>Jadwal:</strong> ' . e($jadwal['hari'] . ' ' . $jadwal['waktu']) . ' (' . e($jadwal['ruang']) . ')'
        . '</div>';

    $metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
              . 'Total Peserta: ' . count($peserta) . ' Mahasiswa';

    $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
        . pdf_kop_surat('DAFTAR PRESENSI PERKULIAHAN')
        . $metaBox
        . '<table class="data">
            <thead><tr>
                <th style="width:28px;text-align:center;">No</th>
                <th style="width:76px;">NIM</th>
                <th>Nama Mahasiswa</th>
                <th style="width:55px;text-align:center;">No Reg</th>
                <th style="width:36px;text-align:center;">P1</th>
                <th style="width:36px;text-align:center;">P2</th>
                <th style="width:36px;text-align:center;">P3</th>
                <th style="width:36px;text-align:center;">P4</th>
            </tr></thead>
            <tbody>' . $rowsHtml . '</tbody>
           </table>'
        . pdf_footer_pengesahan($metaKiri, 'Kepala Biro Akademik')
        . '</body></html>';

    render_pdf($html, 'presensi-kelas-' . $jadwalId . '-' . date('Ymd-His') . '.pdf');
}

// Rekapitulasi registrasi mahasiswa
$rows = $pdo->query('
    SELECT r.noReg, r.tanggal, m.nim, m.nama, COUNT(k.idKrs) AS totalMk, COALESCE(SUM(mk.sks), 0) AS totalSks
    FROM registrasi r
    JOIN mahasiswa m ON r.nim = m.nim
    LEFT JOIN krskhs k ON r.noReg = k.noReg
    LEFT JOIN jadwal j ON k.jadwalId = j.jadwalId
    LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
    GROUP BY r.noReg, r.tanggal, m.nim, m.nama
    ORDER BY r.noReg DESC
')->fetchAll();

$rowsHtml = '';
foreach ($rows as $i => $r) {
    $rowsHtml .= '<tr>'
        . '<td style="text-align:center;">' . ($i + 1) . '</td>'
        . '<td style="text-align:center;">#' . e($r['noReg']) . '</td>'
        . '<td>' . e(format_tanggal($r['tanggal'])) . '</td>'
        . '<td>' . e($r['nim']) . '</td>'
        . '<td>' . e($r['nama']) . '</td>'
        . '<td style="text-align:center;">' . e($r['totalMk']) . '</td>'
        . '<td style="text-align:center;">' . e($r['totalSks']) . '</td>'
        . '<td></td>'
        . '</tr>';
}
if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="8" style="text-align:center;color:#64748b;padding:14px;">Belum ada data registrasi mahasiswa.</td></tr>';
}

$metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
          . 'Total Registrasi: ' . count($rows) . ' Entitas';

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
    . pdf_kop_surat('LAPORAN PRESENSI & REKAPITULASI REGISTRASI')
    . '<table class="data">
        <thead><tr>
            <th style="width:28px;text-align:center;">No</th>
            <th style="width:52px;text-align:center;">No Reg</th>
            <th style="width:95px;">Tanggal</th>
            <th style="width:72px;">NIM</th>
            <th>Nama Mahasiswa</th>
            <th style="width:50px;text-align:center;">Jml MK</th>
            <th style="width:55px;text-align:center;">Total SKS</th>
            <th style="width:60px;text-align:center;">Paraf</th>
        </tr></thead>
        <tbody>' . $rowsHtml . '</tbody>
       </table>'
    . pdf_footer_pengesahan($metaKiri, 'Kepala Biro Akademik')
    . '</body></html>';

render_pdf($html, 'laporan-presensi-registrasi-' . date('Ymd-His') . '.pdf');
