<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

function render_pdf(string $html, string $filename, string|array $paper = 'A4', string $orientation = 'portrait'): never
{
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    if (is_array($paper)) {
        $dompdf->setPaper($paper);
    } else {
        $dompdf->setPaper($paper, $orientation);
    }
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => false]);
    exit;
}

function pdf_logo_data_uri(): string
{
    $logoPath = __DIR__ . '/../assets/img/logo-ukdw.svg';
    if (is_file($logoPath)) {
        $svg = file_get_contents($logoPath);
        if ($svg !== false) {
            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        }
    }
    return '';
}

function pdf_base_css(): string
{
    return '
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 2.5px solid #0b3b75; padding-bottom: 8px; margin-bottom: 12px; }
        .kop-table td { border: none; padding: 2px 4px; vertical-align: middle; }
        .kop-logo { width: 58px; text-align: center; }
        .kop-logo img { width: 48px; height: 48px; }
        .kop-text { text-align: center; }
        .kop-text .univ { font-size: 13px; font-weight: bold; color: #0b3b75; letter-spacing: 0.4px; }
        .kop-text .fak { font-size: 10.5px; font-weight: bold; color: #1e293b; margin-top: 2px; }
        .kop-text .alamat { font-size: 9px; color: #475569; margin-top: 2px; }
        .report-title { text-align: center; margin: 10px 0 12px 0; }
        .report-title h2 { margin: 0; font-size: 12.5px; color: #0b3b75; text-transform: uppercase; }
        .report-title p { margin: 2px 0 0 0; font-size: 9.5px; color: #475569; }
        .meta-box { margin-bottom: 10px; font-size: 9.5px; line-height: 1.5; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background-color: #0b3b75; color: #ffffff; font-weight: bold; text-align: left; padding: 6px 7px; border: 1px solid #0b3b75; font-size: 9.5px; }
        table.data td { padding: 5px 7px; border: 1px solid #cbd5e1; font-size: 9px; }
        table.data tr:nth-child(even) td { background-color: #f8fafc; }
        .footer-grid { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 9.5px; }
        .footer-grid td { border: none; vertical-align: top; padding: 0; }
        .sign-box { text-align: center; width: 230px; }
        .sign-space { height: 48px; }
    ';
}

function pdf_kop_surat(string $judulLaporan, string $subJudul = 'Semester Gasal / Tahun Akademik 2026'): string
{
    $logoUri = pdf_logo_data_uri();
    $imgHtml = $logoUri !== '' ? '<img src="' . $logoUri . '" alt="Logo UKDW">' : '';

    return '
        <table class="kop-table">
            <tr>
                <td class="kop-logo">' . $imgHtml . '</td>
                <td class="kop-text">
                    <div class="univ">UNIVERSITAS KRISTEN DUTA WACANA YOGYAKARTA</div>
                    <div class="fak">FAKULTAS TEKNOLOGI INFORMASI &ndash; PRODI SISTEM INFORMASI</div>
                    <div class="alamat">Jl. dr. Wahidin Sudirohusodo No. 5-25, Yogyakarta 55224</div>
                </td>
                <td class="kop-logo"></td>
            </tr>
        </table>
        <div class="report-title">
            <h2>' . e($judulLaporan) . '</h2>
            <p>' . e($subJudul) . '</p>
        </div>
    ';
}

function pdf_footer_pengesahan(string $metaKiriHtml, string $jabatan = 'Ketua Program Studi Sistem Informasi', string $namaPejabat = ''): string
{
    $tgl = format_tanggal(date('Y-m-d'));
    $ttd = $namaPejabat !== '' ? e($namaPejabat) : '( ........................................... )';

    return '
        <table class="footer-grid">
            <tr>
                <td style="line-height:1.6;">' . $metaKiriHtml . '</td>
                <td class="sign-box">
                    <div>Yogyakarta, ' . e($tgl) . '</div>
                    <div>' . e($jabatan) . '</div>
                    <div class="sign-space"></div>
                    <div><strong>' . $ttd . '</strong></div>
                </td>
            </tr>
        </table>
    ';
}
