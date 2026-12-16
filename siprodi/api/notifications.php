<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!isLoggedIn() || !($pdo instanceof PDO)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = currentUser();
$uid = (int) ($user['id_pengguna'] ?? 0);

if (($_GET['action'] ?? '') === 'mark_all_read') {
    if (isAdminUser()) {
        $pdo->prepare("UPDATE notifikasi_sistem SET is_read = 1 WHERE target_role IN ('Administrator','Pengelola Prodi') OR id_pengguna_tujuan = ?")
            ->execute([$uid]);
    } else {
        $pdo->prepare("UPDATE notifikasi_sistem SET is_read = 1 WHERE id_pengguna_tujuan = ?")
            ->execute([$uid]);
    }
    echo json_encode(['ok' => true]);
    exit;
}

$items = getNotifications($pdo, $user);

// Ambil notifikasi terbaru dari notifikasi_sistem untuk toast real-time
$latestNotif = null;
foreach ($items as $it) {
    if (!empty($it['notif_id'])) {
        $latestNotif = $it;
        break;
    }
}

echo json_encode([
    'count' => count($items),
    'latest_notif' => $latestNotif,
    'items' => $items,
], JSON_UNESCAPED_UNICODE);
