<?php
require_once __DIR__ . '/pdf_engine.php';

$user = cek_role(['biro']);
$pdo  = getPdo();

function find_ktm_path(string $nim): ?string
{
    $safe = preg_replace('/[^A-Za-z0-9_-]/', '', $nim);
    if ($safe === '') {
        return null;
    }
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $p = __DIR__ . '/../uploads/ktm/' . $safe . '.' . $ext;
        if (is_file($p)) {
            return $p;
        }
    }
    return null;
}

if (($_GET['mode'] ?? '') === 'ktm') {
    $nim  = trim($_GET['nim'] ?? '');
    $stmt = $pdo->prepare('SELECT * FROM mahasiswa WHERE nim = ?');
    $stmt->execute([$nim]);
    $m = $stmt->fetch();

    if (!$m) {
        flash_message(base_url('akademik/mahasiswa.php'), 'error', 'Data mahasiswa tidak ditemukan untuk cetak KTM.');
    }

    $photoPath = find_ktm_path($m['nim']);
    $photoUri  = null;
    if ($photoPath) {
        $info = @getimagesize($photoPath);
        $data = @file_get_contents($photoPath);
        if ($info && $data !== false) {
            $photoUri = 'data:' . $info['mime'] . ';base64,' . base64_encode($data);
        }
    }

    if ($photoUri) {
        $fotoBox = '<img src="' . $photoUri . '" style="width:90px;height:108px;object-fit:cover;border-radius:6px;border:1.5px solid #94a3b8;display:block;">';
    } else {
        $words    = preg_split('/\s+/', trim($m['nama']));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= strtoupper(substr($w, 0, 1));
        }
        $fotoBox = '<table style="width:90px;height:108px;border:1.5px solid #94a3b8;border-radius:6px;background:#e2e8f0;"><tr><td style="text-align:center;vertical-align:middle;font-size:24px;font-weight:bold;color:#475569;">'
            . e($initials ?: 'M') . '</td></tr></table>';
    }

    $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>
        @page { margin: 8px; }
        body { margin: 0; padding: 0; font-family: Helvetica, Arial, sans-serif; color: #111827; }
        .card { width: 100%; border: 1.5px solid #0b3b75; border-radius: 10px; overflow: hidden; }
        .card-header { background: #0b3b75; color: #fff; text-align: center; padding: 10px 14px; }
        .card-header .title { font-size: 13px; font-weight: bold; }
        .card-header .sub { font-size: 8px; color: #dbeafe; }
        .card-body { padding: 12px 14px; }
        .layout { width: 100%; border-collapse: collapse; }
        .layout td { vertical-align: top; }
        .lbl { font-size: 7.5px; color: #6b7280; text-transform: uppercase; }
        .val { font-size: 11px; font-weight: bold; margin-bottom: 7px; }
        .card-footer { background: #f3f5f8; border-top: 1px solid #e5e7eb; padding: 5px 12px; text-align: right; font-size: 7.5px; color: #4b5563; }
    </style></head><body>
        <div class="card">
            <div class="card-header">
                <div class="title">KARTU TANDA MAHASISWA</div>
                <div class="sub">PRODI SISTEM INFORMASI &ndash; FTI UKDW YOGYAKARTA</div>
            </div>
            <div class="card-body">
                <table class="layout"><tr>
                    <td style="width:105px;">' . $fotoBox . '</td>
                    <td>
                        <div class="lbl">Nomor Induk Mahasiswa</div><div class="val">' . e($m['nim']) . '</div>
                        <div class="lbl">Nama Lengkap</div><div class="val">' . e($m['nama']) . '</div>
                        <div class="lbl">Kota Asal</div><div class="val">' . e($m['kota']) . '</div>
                    </td>
                </tr></table>
            </div>
            <div class="card-footer">Dicetak: ' . e(format_tanggal(date('Y-m-d'))) . '</div>
        </div>
    </body></html>';

    render_pdf($html, 'ktm-' . $m['nim'] . '.pdf', [0, 0, 340, 215]);
}

$cari   = trim($_GET['cari'] ?? '');
$where  = $cari !== '' ? 'WHERE nim LIKE :k1 OR nama LIKE :k2 OR kota LIKE :k3' : '';
$params = $cari !== '' ? ['k1' => "%$cari%", 'k2' => "%$cari%", 'k3' => "%$cari%"] : [];

$stmt = $pdo->prepare("SELECT * FROM mahasiswa $where ORDER BY nim");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$rowsHtml = '';
foreach ($rows as $i => $m) {
    $statusKtm = find_ktm_path($m['nim']) ? 'Tersedia' : 'Belum Upload';
    $rowsHtml .= '<tr>'
        . '<td style="text-align:center;">' . ($i + 1) . '</td>'
        . '<td>' . e($m['nim']) . '</td>'
        . '<td>' . e($m['nama']) . '</td>'
        . '<td>' . e($m['kota']) . '</td>'
        . '<td style="text-align:center;">' . $statusKtm . '</td>'
        . '</tr>';
}
if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="5" style="text-align:center;color:#64748b;padding:14px;">Data mahasiswa tidak ditemukan.</td></tr>';
}

$metaKiri = 'Dicetak pada: ' . e(format_tanggal(date('Y-m-d'))) . '<br>'
          . 'Total Mahasiswa: ' . count($rows) . ' Orang';

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>' . pdf_base_css() . '</style></head><body>'
    . pdf_kop_surat('LAPORAN DATA MASTER MAHASISWA')
    . '<table class="data">
        <thead><tr>
            <th style="width:32px;text-align:center;">No</th>
            <th style="width:85px;">NIM</th>
            <th>Nama Mahasiswa</th>
            <th style="width:120px;">Kota Asal</th>
            <th style="width:85px;text-align:center;">Foto KTM</th>
        </tr></thead>
        <tbody>' . $rowsHtml . '</tbody>
       </table>'
    . pdf_footer_pengesahan($metaKiri, 'Kepala Biro Akademik')
    . '</body></html>';

render_pdf($html, 'laporan-mahasiswa-' . date('Ymd-His') . '.pdf');
