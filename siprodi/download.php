<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0 || !($pdo instanceof PDO)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$st = $pdo->prepare("SELECT id_permintaan, id_pengguna, lampiran_nama, lampiran_path FROM permintaan_layanan WHERE id_permintaan = ? LIMIT 1");
$st->execute([$id]);
$row = $st->fetch();

if (!$row || empty($row['lampiran_path'])) {
    http_response_code(404);
    exit('Lampiran tidak tersedia.');
}

$user = currentUser();
$isOwner = (int) ($row['id_pengguna'] ?? 0) === (int) ($user['id_pengguna'] ?? 0);
if (!$isOwner && !isAdminUser()) {
    http_response_code(403);
    exit('Anda tidak memiliki izin mengunduh dokumen ini.');
}

$baseUploads = realpath(__DIR__ . '/uploads');
$fullPath = realpath(__DIR__ . '/' . ltrim((string) $row['lampiran_path'], '/'));

if (!$baseUploads || !$fullPath || !str_starts_with($fullPath, $baseUploads) || !is_file($fullPath)) {
    http_response_code(404);
    exit('Berkas fisik tidak ditemukan di server.');
}

$downloadName = basename((string) ($row['lampiran_nama'] ?: basename($fullPath)));
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? (finfo_file($finfo, $fullPath) ?: 'application/octet-stream') : 'application/octet-stream';
if ($finfo) {
    finfo_close($finfo);
}

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
