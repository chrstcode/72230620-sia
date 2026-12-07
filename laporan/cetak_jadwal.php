<?php
require_once __DIR__ . '/pdf_engine.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

$cari = trim($_GET['cari'] ?? '');
[$rows] = fetch_view_jadwal($pdo, $cari, null, 0, 'FIELD(hari, "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"), waktu, kodeMk');

$rowsHtml = '';
foreach ($rows as $i => $j) {
    $rowsHtml .= '<tr>'
        . '<td style="text-align:center;">' . ($i + 1) . '</td>'
        . '<td>' . e($j['hari']) . '</td>'
        . '<td>' . e($j['waktu']) . '</td>'
        . '<td>' . e($j['kodeMk']) . '</td>'
        . '<td>' . e($j['namaMk']) . '</td>'
        . '<td style="text-align:center;">' . e($j['sks']) . '</td>'
        . '<td style="text-align:center;">' . e($j['grup']) . '</td>'
        . '<td>' . e($j['nik']) . '</td>'
        . '<td>' . e($j['namaDosen']) . '</td>'
        . '<td>' . e($j['ruang']) . '</td>'
        . '</tr>';
}
if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="10" style="text-align:center;color:#64748b;padding:14px;">Data jadwal tidak ditemukan.</td></tr>';
}

$metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
          . 'Total Jadwal : ' . count($rows) . ' Kelas';

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
    . pdf_kop_surat('LAPORAN JADWAL PERKULIAHAN')
    . '<table class="data">
        <thead><tr>
            <th style="width:24px;text-align:center;">No</th>
            <th style="width:42px;">Hari</th>
            <th style="width:66px;">Waktu</th>
            <th style="width:48px;">Kode</th>
            <th>Nama Mata Kuliah</th>
            <th style="width:26px;text-align:center;">SKS</th>
            <th style="width:30px;text-align:center;">Grup</th>
            <th style="width:54px;">NIK</th>
            <th>Nama Dosen</th>
            <th style="width:92px;">Ruang</th>
        </tr></thead>
        <tbody>' . $rowsHtml . '</tbody>
       </table>'
    . pdf_footer_pengesahan($metaKiri, 'Ketua Program Studi Sistem Informasi')
    . '</body></html>';

render_pdf($html, 'laporan-jadwal-' . date('Ymd-His') . '.pdf', 'A4', 'landscape');
