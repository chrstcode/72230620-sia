<?php
// includes/header.php
$pageTitle = $pageTitle ?? 'Sistem Informasi Akademik';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - SIA2026 UKDW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<a class="skip-link" href="#konten-utama">Langsung ke konten utama</a>
<header class="campus-banner py-3 px-3 px-md-4">
    <div class="campus-inner d-flex align-items-center gap-3">
        <img src="<?= e(base_url('assets/img/logo-ukdw.png')) ?>" alt="Logo Universitas Kristen Duta Wacana" class="campus-logo" width="231" height="300">
        <div>
            <div class="campus-title">Sistem Informasi Akademik &middot; Program Studi Sistem Informasi</div>
            <div class="campus-subtitle">Fakultas Teknologi Informasi &middot; Universitas Kristen Duta Wacana Yogyakarta</div>
        </div>
    </div>
</header>
