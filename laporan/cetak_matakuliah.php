<?php
require_once __DIR__ . '/pdf_engine.php';

$user = cek_role(['dosen']);
$pdo  = getPdo();

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE kodeMk LIKE :k1 OR namaMk LIKE :k2' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%"] : [];

$stmt = $pdo->prepare("SELECT * FROM matakuliah $where ORDER BY kodeMk");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalSks = 0;
$rowsHtml = '';
foreach ($rows as $i => $mk) {
    $totalSks += (int)$mk['sks'];
    $rowsHtml .= '<tr>'
        . '<td style="text-align:center;">' . ($i + 1) . '</td>'
        . '<td>' . e($mk['kodeMk']) . '</td>'
        . '<td>' . e($mk['namaMk']) . '</td>'
        . '<td style="text-align:center;">' . e($mk['sks']) . '</td>'
        . '</tr>';
}
if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="4" style="text-align:center;color:#64748b;padding:14px;">Data mata kuliah tidak ditemukan.</td></tr>';
}

$metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
          . 'Total Mata Kuliah: ' . count($rows) . ' MK (' . $totalSks . ' SKS)';

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
    . pdf_kop_surat('LAPORAN DATA MATA KULIAH')
    . '<table class="data">
        <thead><tr>
            <th style="width:32px;text-align:center;">No</th>
            <th style="width:85px;">Kode MK</th>
            <th>Nama Mata Kuliah</th>
            <th style="width:55px;text-align:center;">SKS</th>
        </tr></thead>
        <tbody>' . $rowsHtml . '</tbody>
       </table>'
    . pdf_footer_pengesahan($metaKiri, 'Ketua Program Studi Sistem Informasi', $user['namaLengkap'])
    . '</body></html>';

render_pdf($html, 'laporan-matakuliah-' . date('Ymd-His') . '.pdf');
