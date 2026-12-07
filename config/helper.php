<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';

/**
 * Mengembalikan base URL aplikasi relatif terhadap document root (misal: /project_620 atau '').
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
        if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
            $base = rtrim(substr($appRoot, strlen($docRoot)), '/');
        } else {
            $base = '';
        }
    }
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}

function e(mixed $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function role_label(string $role): string
{
    return match ($role) {
        'dosen'     => 'Dosen',
        'biro'      => 'Biro Akademik',
        'mahasiswa' => 'Mahasiswa',
        default     => 'Pengguna',
    };
}

function default_home_for_role(string $role): string
{
    return match ($role) {
        'dosen'     => base_url('dosen/index.php'),
        'biro'      => base_url('akademik/index.php'),
        'mahasiswa' => base_url('mahasiswa/index.php'),
        default     => base_url('auth/login.php'),
    };
}

/**
 * Middleware: Memastikan pengguna sudah login.
 */
function cek_login(): array
{
    $user = current_user();
    if (!$user) {
        flash_message(base_url('auth/login.php'), 'error', 'Silakan login terlebih dahulu untuk mengakses sistem.');
    }
    return $user;
}

/**
 * Middleware RBAC: Memastikan peran pengguna sesuai daftar yang diizinkan.
 */
function cek_role(array $allowedRoles): array
{
    $user = cek_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        flash_message(
            default_home_for_role($user['role']),
            'error',
            'Anda tidak memiliki hak akses ke halaman tersebut.'
        );
    }
    return $user;
}

/**
 * Menyimpan flash message di session lalu melakukan redirect.
 */
function flash_message(string $url, string $status, string $pesan): never
{
    $_SESSION['flash'] = [
        'status' => $status,
        'pesan'  => $pesan,
    ];
    header('Location: ' . $url);
    exit;
}

/**
 * Mengambil dan menghapus flash message dari session (atau query string fallback).
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    if (!empty($_GET['pesan'])) {
        return [
            'status' => ($_GET['status'] ?? 'success') === 'error' ? 'error' : 'success',
            'pesan'  => (string)$_GET['pesan'],
        ];
    }
    return null;
}

/**
 * Memformat tanggal SQL (YYYY-MM-DD) menjadi format Indonesia (06 Desember 2026).
 */
function format_tanggal(?string $dateStr, bool $withTime = false): string
{
    if (!$dateStr) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $tgl = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $withTime ? ($tgl . ' ' . date('H:i', $ts)) : $tgl;
}

/**
 * Konversi nilai huruf ke bobot angka (null jika belum dinilai).
 */
function nilai_bobot(?string $nilai): ?float
{
    if ($nilai === null || trim($nilai) === '') {
        return null;
    }
    return match (strtoupper(trim($nilai))) {
        'A'  => 4.00,
        'A-' => 3.70,
        'B+' => 3.30,
        'B'  => 3.00,
        'B-' => 2.70,
        'C+' => 2.30,
        'C'  => 2.00,
        'D'  => 1.00,
        'E'  => 0.00,
        default => null,
    };
}

/**
 * Menghitung parameter paginasi.
 */
function paginate_params(int $totalRows, int $perPage = 10): array
{
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page       = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
    $offset     = ($page - 1) * $perPage;
    $from       = $totalRows === 0 ? 0 : $offset + 1;
    $to         = min($totalRows, $offset + $perPage);
    return compact('page', 'perPage', 'totalPages', 'offset', 'from', 'to', 'totalRows');
}

/**
 * Merender komponen paginasi standar sesuai wireframe.
 */
function render_pagination(array $pg, string $entityLabel = 'entitas', array $extraQuery = []): string
{
    $queryBase = array_filter($extraQuery, fn($v) => $v !== '' && $v !== null);
    $buildUrl  = function (int $targetPage) use ($queryBase): string {
        $q = array_merge($queryBase, ['page' => $targetPage]);
        return '?' . http_build_query($q);
    };

    $html  = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">';
    $html .= '<div class="small text-muted">Menampilkan <strong>' . $pg['from'] . '</strong> sampai <strong>' . $pg['to'] . '</strong> dari <strong>' . $pg['totalRows'] . '</strong> ' . e($entityLabel) . '</div>';

    if ($pg['totalPages'] > 1) {
        $html .= '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
        $prevDisabled = $pg['page'] <= 1 ? ' disabled' : '';
        $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . ($pg['page'] > 1 ? e($buildUrl($pg['page'] - 1)) : '#') . '">Sebelumnya</a></li>';

        $start = max(1, $pg['page'] - 2);
        $end   = min($pg['totalPages'], $pg['page'] + 2);
        if ($start > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . e($buildUrl(1)) . '">1</a></li>';
            if ($start > 2) {
                $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }
        for ($p = $start; $p <= $end; $p++) {
            $active = $p === $pg['page'] ? ' active' : '';
            $html  .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($buildUrl($p)) . '">' . $p . '</a></li>';
        }
        if ($end < $pg['totalPages']) {
            if ($end < $pg['totalPages'] - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            $html .= '<li class="page-item"><a class="page-link" href="' . e($buildUrl($pg['totalPages'])) . '">' . $pg['totalPages'] . '</a></li>';
        }

        $nextDisabled = $pg['page'] >= $pg['totalPages'] ? ' disabled' : '';
        $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . ($pg['page'] < $pg['totalPages'] ? e($buildUrl($pg['page'] + 1)) : '#') . '">Berikutnya</a></li>';
        $html .= '</ul></nav>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Mengambil data jadwal melalui view_jadwal (dengan fallback INNER JOIN jika view belum dibuat).
 */
function fetch_view_jadwal(PDO $pdo, string $cari = '', ?int $limit = null, int $offset = 0, string $orderBy = 'FIELD(hari, "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"), waktu, kodeMk'): array
{
    $where  = '';
    $params = [];
    if ($cari !== '') {
        $where  = 'WHERE hari LIKE :k1 OR kodeMk LIKE :k2 OR namaMk LIKE :k3 OR namaDosen LIKE :k4 OR ruang LIKE :k5';
        $like   = '%' . $cari . '%';
        $params = ['k1' => $like, 'k2' => $like, 'k3' => $like, 'k4' => $like, 'k5' => $like];
    }

    $limitClause = $limit !== null ? (' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset) : '';

    try {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM view_jadwal $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT * FROM view_jadwal $where ORDER BY $orderBy $limitClause");
        $stmt->execute($params);
        return [$stmt->fetchAll(), $total];
    } catch (PDOException) {
        $baseFrom = 'FROM jadwal j INNER JOIN matakuliah m ON j.kodeMk = m.kodeMk INNER JOIN dosen d ON j.nik = d.nik';
        $whereFb  = '';
        if ($cari !== '') {
            $whereFb = 'WHERE j.hari LIKE :k1 OR j.kodeMk LIKE :k2 OR m.namaMk LIKE :k3 OR d.namaDosen LIKE :k4 OR j.ruang LIKE :k5';
        }
        $countStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom $whereFb");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $orderFb = str_replace(['hari', 'waktu', 'kodeMk'], ['j.hari', 'j.waktu', 'j.kodeMk'], $orderBy);
        $stmt = $pdo->prepare("SELECT j.jadwalId, j.hari, j.waktu, j.kodeMk, m.namaMk, m.sks, j.grup, j.nik, d.namaDosen, j.ruang $baseFrom $whereFb ORDER BY $orderFb $limitClause");
        $stmt->execute($params);
        return [$stmt->fetchAll(), $total];
    }
}
