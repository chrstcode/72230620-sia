<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['dosen']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('dosen/jadwal.php'));
    exit;
}

$hari   = trim($_POST['hari'] ?? '');
$waktu  = trim($_POST['waktu'] ?? '07:30-10:00');
$kodeMk = trim($_POST['kodeMk'] ?? '');
$grup   = strtoupper(trim($_POST['grup'] ?? 'A'));
$nik    = trim($_POST['nik'] ?? '');
$ruang  = trim($_POST['ruang'] ?? '');

if ($hari === '' || $kodeMk === '' || $nik === '' || $ruang === '') {
    flash_message(base_url('dosen/form_jadwal.php'), 'error', 'Semua kolom wajib diisi.');
}

try {
    $pdo = getPdo();
    $pdo->prepare('INSERT INTO jadwal (hari, waktu, kodeMk, grup, nik, ruang) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$hari, $waktu, $kodeMk, $grup, $nik, $ruang]);
    flash_message(base_url('dosen/jadwal.php'), 'success', 'Jadwal perkuliahan berhasil ditambahkan.');
} catch (PDOException) {
    flash_message(base_url('dosen/form_jadwal.php'), 'error', 'Gagal menambah jadwal: pastikan Kode MK dan NIK dosen valid.');
}
