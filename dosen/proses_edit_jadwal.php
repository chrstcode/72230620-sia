<?php
require_once __DIR__ . '/../config/helper.php';

$user = cek_role(['dosen']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('dosen/jadwal.php'));
    exit;
}

$jadwalId = (int)($_POST['jadwalId'] ?? 0);
$hari     = trim($_POST['hari'] ?? '');
$waktu    = trim($_POST['waktu'] ?? '07:30-10:00');
$kodeMk   = trim($_POST['kodeMk'] ?? '');
$grup     = strtoupper(trim($_POST['grup'] ?? 'A'));
$nik      = trim($_POST['nik'] ?? '');
$ruang    = trim($_POST['ruang'] ?? '');

if ($jadwalId <= 0 || $hari === '' || $kodeMk === '' || $nik === '' || $ruang === '') {
    flash_message(base_url('dosen/jadwal.php'), 'error', 'Data jadwal tidak lengkap.');
}

try {
    $pdo = getPdo();
    $pdo->prepare('UPDATE jadwal SET hari = ?, waktu = ?, kodeMk = ?, grup = ?, nik = ?, ruang = ? WHERE jadwalId = ?')
        ->execute([$hari, $waktu, $kodeMk, $grup, $nik, $ruang, $jadwalId]);
    flash_message(base_url('dosen/jadwal.php'), 'success', 'Jadwal perkuliahan berhasil diperbarui.');
} catch (PDOException) {
    flash_message(base_url('dosen/edit_jadwal.php?id=' . $jadwalId), 'error', 'Gagal memperbarui jadwal perkuliahan.');
}
