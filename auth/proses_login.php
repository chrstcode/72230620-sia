<?php
require_once __DIR__ . '/../config/helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('auth/login.php'));
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');
$remember = !empty($_POST['remember']);

if ($username === '' || $password === '') {
    flash_message(base_url('auth/login.php'), 'error', 'Username / NIM / NIK dan password wajib diisi.');
}

$userSession = null;

if ($username === 'biro' && $password === '123456') {
    $userSession = [
        'username'    => 'biro',
        'namaLengkap' => 'Biro Akademik',
        'role'        => 'biro',
        'refId'       => null,
    ];
} elseif ($password === '123456') {
    $pdo = getPdo();

    $dStmt = $pdo->prepare('SELECT nik, namaDosen FROM dosen WHERE nik = ? LIMIT 1');
    $dStmt->execute([$username]);
    $dosen = $dStmt->fetch();

    if ($dosen) {
        $userSession = [
            'username'    => $dosen['nik'],
            'namaLengkap' => $dosen['namaDosen'],
            'role'        => 'dosen',
            'refId'       => $dosen['nik'],
        ];
    } else {
        $mStmt = $pdo->prepare('SELECT nim, nama FROM mahasiswa WHERE nim = ? LIMIT 1');
        $mStmt->execute([$username]);
        $mhs = $mStmt->fetch();

        if ($mhs) {
            $userSession = [
                'username'    => $mhs['nim'],
                'namaLengkap' => $mhs['nama'],
                'role'        => 'mahasiswa',
                'refId'       => $mhs['nim'],
            ];
        }
    }
}

if (!$userSession) {
    flash_message(base_url('auth/login.php'), 'error', 'Username / NIK / NIM atau password salah.');
}

if ($remember) {
    setcookie('sia_remember_user', $username, time() + 86400 * 30, '/');
} else {
    setcookie('sia_remember_user', '', time() - 3600, '/');
}

session_regenerate_id(true);
$_SESSION['user'] = $userSession;

flash_message(
    default_home_for_role($userSession['role']),
    'success',
    'Selamat datang, ' . $userSession['namaLengkap'] . ' (' . role_label($userSession['role']) . ').'
);
