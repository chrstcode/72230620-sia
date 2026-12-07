<?php
require_once __DIR__ . '/pdf_engine.php';

$user  = cek_role(['mahasiswa', 'biro']);
$pdo   = getPdo();
$noReg = (int)($_GET['noReg'] ?? 0);

if ($noReg <= 0 && $user['role'] === 'mahasiswa') {
    $latest = $pdo->prepare('SELECT noReg FROM registrasi WHERE nim = ? ORDER BY noReg DESC LIMIT 1');
    $latest->execute([$user['refId']]);
    $noReg = (int)$latest->fetchColumn();
}

$regStmt = $pdo->prepare('
    SELECT r.noReg, r.tanggal, m.nim, m.nama, m.kota
    FROM registrasi r
    JOIN mahasiswa m ON r.nim = m.nim
    WHERE r.noReg = ?
');
$regStmt->execute([$noReg]);
$reg = $regStmt->fetch();

if (!$reg) {
    flash_message(default_home_for_role($user['role']), 'error', 'Data registrasi tidak ditemukan untuk cetak KRS.');
}

if ($user['role'] === 'mahasiswa' && $reg['nim'] !== ($user['refId'] ?? '')) {
    flash_message(base_url('mahasiswa/lihat_krs.php'), 'error', 'Anda hanya dapat mencetak KRS milik sendiri.');
}

$kStmt = $pdo->prepare('
    SELECT mk.kodeMk, mk.namaMk, mk.sks, j.grup, j.hari, j.waktu, j.ruang, d.namaDosen
    FROM krskhs k
    JOIN jadwal j ON k.jadwalId = j.jadwalId
    JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
    LEFT JOIN dosen d ON j.nik = d.nik
    WHERE k.noReg = ?
    ORDER BY FIELD(j.hari, "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"), j.waktu
');
$kStmt->execute([$noReg]);
$items = $kStmt->fetchAll();

$totalSks = 0;
$rowsHtml = '';
foreach ($items as $i => $it) {
    $totalSks += (int)$it['sks'];
    $rowsHtml .= '<tr>'
        . '<td style="text-align:center;">' . ($i + 1) . '</td>'
        . '<td>' . e($it['kodeMk']) . '</td>'
        . '<td>' . e($it['namaMk']) . '</td>'
        . '<td style="text-align:center;">' . e($it['sks']) . '</td>'
        . '<td style="text-align:center;">' . e($it['grup']) . '</td>'
        . '<td>' . e($it['hari'] . ' ' . $it['waktu']) . '</td>'
        . '<td>' . e($it['ruang']) . '</td>'
        . '<td>' . e($it['namaDosen']) . '</td>'
        . '</tr>';
}
if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="8" style="text-align:center;color:#64748b;padding:14px;">Belum ada mata kuliah pada KRS ini.</td></tr>';
}

$metaBox = '<div class="meta-box">'
    . '<strong>NIM:</strong> ' . e($reg['nim']) . ' | <strong>Nama Mahasiswa:</strong> ' . e($reg['nama']) . '<br>'
    . '<strong>No. Registrasi:</strong> #' . e($reg['noReg']) . ' | <strong>Tanggal Registrasi:</strong> ' . e(format_tanggal($reg['tanggal']))
    . '</div>';

$metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
          . 'Total Mata Kuliah: ' . count($items) . ' MK<br>'
          . '<strong>Total SKS Diambil: ' . $totalSks . ' SKS</strong>';

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
    . pdf_kop_surat('KARTU RENCANA STUDI (KRS)')
    . $metaBox
    . '<table class="data">
        <thead><tr>
            <th style="width:26px;text-align:center;">No</th>
            <th style="width:52px;">Kode</th>
            <th>Nama Mata Kuliah</th>
            <th style="width:30px;text-align:center;">SKS</th>
            <th style="width:32px;text-align:center;">Grup</th>
            <th style="width:92px;">Hari &amp; Waktu</th>
            <th style="width:85px;">Ruang</th>
            <th>Dosen Pengampu</th>
        </tr></thead>
        <tbody>' . $rowsHtml . '</tbody>
       </table>'
    . pdf_footer_pengesahan($metaKiri, 'Dosen Wali / Ketua Program Studi')
    . '</body></html>';

render_pdf($html, 'krs-' . $reg['nim'] . '-reg' . $reg['noReg'] . '.pdf');
