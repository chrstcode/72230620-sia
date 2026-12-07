<?php
require_once __DIR__ . '/pdf_engine.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE nik LIKE :k1 OR namaDosen LIKE :k2' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%"] : [];

$stmt = $pdo->prepare("SELECT * FROM dosen $where ORDER BY nik");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$rowsHtml = '';
foreach ($rows as $i => $d) {
    $rowsHtml .= '<tr>'
        . '<td style="text-align:center;">' . ($i + 1) . '</td>'
        . '<td>' . e($d['nik']) . '</td>'
        . '<td>' . e($d['namaDosen']) . '</td>'
        . '</tr>';
}
if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="3" style="text-align:center;color:#64748b;padding:14px;">Data dosen tidak ditemukan.</td></tr>';
}

$metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
          . 'Total Dosen: ' . count($rows) . ' Orang';

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
    . pdf_kop_surat('LAPORAN DATA DOSEN PENGAMPU')
    . '<table class="data">
        <thead><tr>
            <th style="width:32px;text-align:center;">No</th>
            <th style="width:100px;">NIK</th>
            <th>Nama Lengkap &amp; Gelar</th>
        </tr></thead>
        <tbody>' . $rowsHtml . '</tbody>
       </table>'
    . pdf_footer_pengesahan($metaKiri, 'Ketua Program Studi Sistem Informasi', $user['namaLengkap'])
    . '</body></html>';

render_pdf($html, 'laporan-dosen-' . date('Ymd-His') . '.pdf');
