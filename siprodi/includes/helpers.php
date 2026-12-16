<?php
declare(strict_types=1);

/**
 * Helper global SIPRODI: URL, sanitasi, CSRF, upload dokumen, notifikasi DB, audit log, pagination.
 */

function baseUrl(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');
    if (str_ends_with($dir, '/pages')) {
        $dir = substr($dir, 0, -6);
    } elseif (str_ends_with($dir, '/api')) {
        $dir = substr($dir, 0, -4);
    }
    $base = $dir === '' ? '' : $dir;
    return $base;
}

function appUrl(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = baseUrl();
    return $clean === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $clean;
}

function absoluteAppUrl(string $path = ''): string
{
    $isHttps = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . appUrl($path);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function userAvatar(string $name, ?string $subtitle = null): string
{
    $clean = trim($name) ?: 'SP';
    $parts = preg_split('/\s+/', $clean);
    $initials = strtoupper(substr($parts[0] ?? 'S', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'P'), 0, 1));
    $palettes = [
        ['#EEF4FD', '#244B9B'],
        ['#ECFDF3', '#15803D'],
        ['#EFF6FF', '#1D4ED8'],
        ['#FFFBEB', '#B45309'],
        ['#F1F5F9', '#101C3A'],
    ];
    $idx = abs(crc32($clean)) % count($palettes);
    [$bg, $fg] = $palettes[$idx];

    $html = '<div class="d-flex align-items-center gap-2.5">';
    $html .= '<span class="table-avatar" style="background:' . $bg . ';color:' . $fg . ';">' . e($initials) . '</span>';
    $html .= '<div class="min-w-0">';
    $html .= '<div class="cell-primary text-truncate">' . e($clean) . '</div>';
    if ($subtitle !== null && $subtitle !== '') {
        $html .= '<div class="cell-secondary text-truncate">' . e($subtitle) . '</div>';
    }
    $html .= '</div></div>';
    return $html;
}

function csrfToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        setFlash('danger', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        $ref = $_SERVER['HTTP_REFERER'] ?? appUrl('index.php');
        header('Location: ' . $ref);
        exit;
    }
}

function setFlash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function pullFlashes(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : appUrl($path);
    header('Location: ' . $target);
    exit;
}

function formatTanggal(?string $date, bool $withTime = false): string
{
    if (empty($date)) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    try {
        $dt = new DateTime($date);
        $d = $dt->format('d');
        $m = $bulan[(int) $dt->format('n')] ?? $dt->format('M');
        $y = $dt->format('Y');
        $formatted = "$d $m $y";
        if ($withTime) {
            $formatted .= ' · ' . $dt->format('H:i');
        }
        return $formatted;
    } catch (Throwable) {
        return e($date);
    }
}

function statusBadge(?string $status): string
{
    $status = trim((string) ($status ?? ''));
    if ($status === '') {
        return '<span class="siprodi-badge badge-neutral"><span class="badge-dot"></span>-</span>';
    }
    $map = [
        'Selesai' => 'badge-success',
        'Disetujui' => 'badge-success',
        'Layak' => 'badge-success',
        'Baik' => 'badge-success',
        'Dikembalikan' => 'badge-success',
        'Menang' => 'badge-success',
        'Sudah Diperbaiki' => 'badge-success',
        'Aktif' => 'badge-success',
        'Terverifikasi' => 'badge-success',

        'Berjalan' => 'badge-info',
        'Diproses' => 'badge-info',
        'Proses' => 'badge-info',
        'Sedang Ditinjau' => 'badge-info',

        'Diajukan' => 'badge-warning',
        'Menunggu' => 'badge-warning',
        'Menunggu Persetujuan' => 'badge-warning',
        'Memerlukan Perbaikan' => 'badge-warning',
        'Baru' => 'badge-warning',
        'Revisi' => 'badge-warning',
        'Perlu Perbaikan' => 'badge-warning',
        'Belum' => 'badge-warning',
        'Menunggu Perbaikan' => 'badge-warning',

        'Ditolak' => 'badge-danger',
        'Tidak Layak' => 'badge-danger',
        'Rusak' => 'badge-danger',
        'Nonaktif' => 'badge-danger',
    ];

    $cls = $map[$status] ?? 'badge-neutral';
    return '<span class="siprodi-badge ' . $cls . '"><span class="badge-dot"></span>' . e($status) . '</span>';
}

function paginateQuery(PDO $pdo, string $countSql, string $dataSql, array $params = [], int $page = 1, int $perPage = 10): array
{
    $page = max(1, $page);
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $total = (int) $stmtCount->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $stmtData = $pdo->prepare($dataSql . " LIMIT {$perPage} OFFSET {$offset}");
    $stmtData->execute($params);
    $rows = $stmtData->fetchAll();

    return [
        'rows' => $rows,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
        'from' => $total > 0 ? $offset + 1 : 0,
        'to' => min($total, $offset + count($rows)),
    ];
}

function renderPagination(array $meta, array $queryParams = []): string
{
    if (($meta['total'] ?? 0) === 0) {
        return '';
    }
    $page = $meta['page'];
    $totalPages = $meta['total_pages'];
    unset($queryParams['page']);

    $buildUrl = static function (int $p) use ($queryParams): string {
        $params = array_merge($queryParams, ['page' => $p]);
        return '?' . http_build_query($params);
    };

    $html = '<div class="table-pagination">';
    $html .= '<div class="pagination-info">Menampilkan <strong>' . $meta['from'] . '–' . $meta['to'] . '</strong> dari <strong>' . $meta['total'] . '</strong> data</div>';

    if ($totalPages > 1) {
        $html .= '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
        $prevDisabled = $page <= 1 ? ' disabled' : '';
        $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . ($page > 1 ? e($buildUrl($page - 1)) : '#') . '">&lsaquo;</a></li>';

        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($i = $start; $i <= $end; $i++) {
            $active = $i === $page ? ' active' : '';
            $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($buildUrl($i)) . '">' . $i . '</a></li>';
        }

        $nextDisabled = $page >= $totalPages ? ' disabled' : '';
        $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . ($page < $totalPages ? e($buildUrl($page + 1)) : '#') . '">&rsaquo;</a></li>';
        $html .= '</ul></nav>';
    }
    $html .= '</div>';

    return $html;
}

/**
 * Validasi dan penyimpanan upload dokumen pengajuan (PDF, DOC, DOCX, JPG, PNG, maks 5 MB).
 */
function handleDocumentUpload(array $file, string $subDir = 'permintaan'): ?array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah berkas (kode error ' . (int) $file['error'] . ').');
    }
    $maxSize = 5 * 1024 * 1024;
    if ((int) ($file['size'] ?? 0) > $maxSize) {
        throw new RuntimeException('Ukuran dokumen melebihi batas maksimum 5 MB.');
    }

    $origName = basename((string) ($file['name'] ?? 'dokumen'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExt = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Format berkas tidak didukung. Gunakan PDF, DOC, DOCX, JPG, atau PNG.');
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Berkas upload tidak valid.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (finfo_file($finfo, $tmpPath) ?: '') : '';
    if ($finfo) {
        finfo_close($finfo);
    }
    $allowedMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg',
        'image/png',
        'application/octet-stream',
    ];
    if ($mime !== '' && !in_array($mime, $allowedMimes, true)) {
        throw new RuntimeException('Tipe MIME berkas tidak diizinkan (' . $mime . ').');
    }

    $targetDir = dirname(__DIR__) . '/uploads/' . $subDir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }
    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $targetDir . '/' . $safeName;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        throw new RuntimeException('Gagal menyimpan dokumen ke direktori server.');
    }

    return [
        'nama' => $origName,
        'path' => 'uploads/' . $subDir . '/' . $safeName,
    ];
}

function logActivity(PDO $pdo, ?int $userId, string $namaAktor, string $peranAktor, string $aktivitas, ?string $detail = null): void
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $pdo->prepare("INSERT INTO log_aktivitas (id_pengguna, nama_aktor, peran_aktor, aktivitas, detail, ip_address) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$userId, $namaAktor, $peranAktor, $aktivitas, $detail, $ip]);
    } catch (Throwable) {
        // Jangan gagalkan aksi utama jika tabel log belum tersedia
    }
}

function pushNotification(PDO $pdo, ?int $targetUserId, ?string $targetRole, string $judul, string $pesan, string $tautan, string $tone = 'info'): void
{
    try {
        $pdo->prepare("INSERT INTO notifikasi_sistem (id_pengguna_tujuan, target_role, judul, pesan, tautan, tone) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$targetUserId, $targetRole, $judul, $pesan, $tautan, $tone]);
    } catch (Throwable) {
        // Silent fallback
    }
}

function getNotifications(PDO $pdo, ?array $user = null): array
{
    $items = [];
    $uid = (int) ($user['id_pengguna'] ?? 0);
    $roles = $user['roles'] ?? [];
    $isAdmin = count(array_intersect($roles, ['Administrator', 'Pengelola Prodi'])) > 0;

    try {
        if ($isAdmin) {
            $st = $pdo->prepare("
                SELECT id_notifikasi, judul, pesan, tautan, tone, created_at
                FROM notifikasi_sistem
                WHERE is_read = 0 AND (target_role IN ('Administrator','Pengelola Prodi') OR id_pengguna_tujuan = ?)
                ORDER BY id_notifikasi DESC
                LIMIT 8
            ");
            $st->execute([$uid]);
        } else {
            $st = $pdo->prepare("
                SELECT id_notifikasi, judul, pesan, tautan, tone, created_at
                FROM notifikasi_sistem
                WHERE is_read = 0 AND id_pengguna_tujuan = ?
                ORDER BY id_notifikasi DESC
                LIMIT 8
            ");
            $st->execute([$uid]);
        }

        foreach ($st->fetchAll() as $row) {
            $items[] = [
                'id' => 'ns_' . $row['id_notifikasi'],
                'notif_id' => (int) $row['id_notifikasi'],
                'title' => $row['judul'],
                'desc' => $row['pesan'],
                'url' => appUrl($row['tautan']),
                'tone' => $row['tone'] ?: 'info',
                'time' => $row['created_at'],
            ];
        }

        if ($isAdmin) {
            $bookings = $pdo->query("
                SELECT b.id_booking, m.nama AS mahasiswa, b.waktu_booking
                FROM booking_bimbingan b
                JOIN skripsi s ON b.id_skripsi = s.id_skripsi
                JOIN mahasiswa m ON s.nim = m.nim
                WHERE b.status_booking = 'Menunggu'
                ORDER BY b.waktu_booking ASC
                LIMIT 3
            ")->fetchAll();
            foreach ($bookings as $row) {
                $items[] = [
                    'id' => 'book_' . $row['id_booking'],
                    'title' => 'Booking Bimbingan Menunggu',
                    'desc' => $row['mahasiswa'] . ' · ' . formatTanggal($row['waktu_booking'], true),
                    'url' => appUrl('pages/skripsi.php?tab=booking'),
                    'tone' => 'info',
                ];
            }

            $rusak = $pdo->query("
                SELECT lk.id_laporan, i.nama_barang
                FROM laporan_kerusakan lk
                JOIN inventaris i ON lk.id_barang = i.id_barang
                LEFT JOIN perbaikan pb ON lk.id_laporan = pb.id_laporan
                WHERE pb.id_perbaikan IS NULL
                ORDER BY lk.tanggal_laporan DESC
                LIMIT 2
            ")->fetchAll();
            foreach ($rusak as $row) {
                $items[] = [
                    'id' => 'rusak_' . $row['id_laporan'],
                    'title' => 'Kerusakan Belum Ditangani',
                    'desc' => $row['nama_barang'] . ' perlu perbaikan',
                    'url' => appUrl('pages/inventaris.php?tab=kerusakan'),
                    'tone' => 'danger',
                ];
            }
        }
    } catch (Throwable) {
        return [];
    }

    return $items;
}
