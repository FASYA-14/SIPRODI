<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
requireLogin();

$user = currentUser();
$uid = (int) ($user['id_pengguna'] ?? 0);
$isAdmin = isAdminUser();

$serviceTypes = [
    'Bimbingan Skripsi',
    'Validasi Instrumen Penelitian',
    'Peminjaman Sarana Lab',
    'Kompetisi & Prestasi',
    'Surat & Data Akademik',
    'Laporan Kerusakan',
    'Bantuan Akun & Lainnya',
];

$allStatuses = [
    'Menunggu Persetujuan',
    'Sedang Ditinjau',
    'Memerlukan Perbaikan',
    'Disetujui',
    'Ditolak',
    'Selesai',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'create_request') {
            $jenis = trim((string) ($_POST['jenis_layanan'] ?? ''));
            $judul = trim((string) ($_POST['judul_permintaan'] ?? ''));
            $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

            if ($jenis === '' || $judul === '' || $deskripsi === '') {
                throw new RuntimeException('Jenis layanan, judul pengajuan, dan deskripsi wajib diisi.');
            }

            $uploaded = isset($_FILES['lampiran']) ? handleDocumentUpload($_FILES['lampiran'], 'permintaan') : null;

            $pdo->beginTransaction();
            $pdo->prepare("
                INSERT INTO permintaan_layanan
                (id_pengguna, nama_pemohon, email_pemohon, jenis_layanan, judul_permintaan, deskripsi, lampiran_nama, lampiran_path, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Persetujuan')
            ")->execute([
                $uid,
                $user['nama_lengkap'] ?? $user['username'],
                $user['email'] ?? '',
                $jenis,
                $judul,
                $deskripsi,
                $uploaded['nama'] ?? null,
                $uploaded['path'] ?? null,
            ]);
            $newId = (int) $pdo->lastInsertId();

            $pdo->prepare("
                INSERT INTO riwayat_permintaan (id_permintaan, id_aktor, nama_aktor, aksi, status_sebelum, status_sesudah, catatan)
                VALUES (?, ?, ?, 'Mengirim Pengajuan', NULL, 'Menunggu Persetujuan', ?)
            ")->execute([$newId, $uid, $user['nama_lengkap'] ?? $user['username'], 'Pengajuan dikirim oleh pengguna.']);

            pushNotification(
                $pdo,
                null,
                'Administrator',
                'Pengajuan Baru: ' . $jenis,
                ($user['nama_lengkap'] ?? 'Pengguna') . ' — ' . mb_strimwidth($judul, 0, 70, '...'),
                'pages/permintaan.php?detail=' . $newId,
                'warning'
            );
            logActivity($pdo, $uid, (string) ($user['nama_lengkap'] ?? 'User'), (string) ($user['active_role'] ?? 'Pengguna'), 'Mengirim Pengajuan', "#{$newId} {$judul}");
            $pdo->commit();

            // Kirim notifikasi email ke Admin jika SMTP aktif
            $smtpCfg = getSmtpConfig();
            if (!empty($smtpCfg['admin_notify_email'])) {
                sendSiprodiEmailTemplate(
                    $smtpCfg['admin_notify_email'],
                    "[SIPRODI] Pengajuan Baru #{$newId}: {$judul}",
                    'Pengajuan Layanan Baru dari Pengguna',
                    '<p><strong>Pemohon:</strong> ' . e($user['nama_lengkap'] ?? '') . ' (' . e($user['email'] ?? '') . ')</p>'
                    . '<p><strong>Layanan:</strong> ' . e($jenis) . '</p>'
                    . '<p><strong>Judul:</strong> ' . e($judul) . '</p>'
                    . '<p>' . nl2br(e($deskripsi)) . '</p>',
                    absoluteAppUrl('pages/permintaan.php?detail=' . $newId),
                    'Tinjau Pengajuan di Dashboard'
                );
            }

            setFlash('success', 'Pengajuan berhasil dikirim ke database dan Administrator telah dinotifikasi.');
        } elseif ($action === 'resubmit_request') {
            $reqId = (int) ($_POST['id_permintaan'] ?? 0);
            $judul = trim((string) ($_POST['judul_permintaan'] ?? ''));
            $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
            $catatanRevisi = trim((string) ($_POST['catatan_revisi'] ?? 'Perbaikan telah dilengkapi.'));

            $stOwn = $pdo->prepare("SELECT * FROM permintaan_layanan WHERE id_permintaan = ? AND id_pengguna = ? LIMIT 1");
            $stOwn->execute([$reqId, $uid]);
            $existing = $stOwn->fetch();
            if (!$existing) {
                throw new RuntimeException('Pengajuan tidak ditemukan atau bukan milik Anda.');
            }
            if (!in_array($existing['status'], ['Memerlukan Perbaikan', 'Ditolak'], true)) {
                throw new RuntimeException('Pengajuan ulang hanya tersedia jika status Memerlukan Perbaikan atau Ditolak.');
            }

            $uploaded = isset($_FILES['lampiran']) ? handleDocumentUpload($_FILES['lampiran'], 'permintaan') : null;
            $lampNama = $uploaded['nama'] ?? $existing['lampiran_nama'];
            $lampPath = $uploaded['path'] ?? $existing['lampiran_path'];

            $pdo->beginTransaction();
            $pdo->prepare("
                UPDATE permintaan_layanan
                SET judul_permintaan = ?, deskripsi = ?, lampiran_nama = ?, lampiran_path = ?, status = 'Menunggu Persetujuan'
                WHERE id_permintaan = ?
            ")->execute([$judul ?: $existing['judul_permintaan'], $deskripsi ?: $existing['deskripsi'], $lampNama, $lampPath, $reqId]);

            $pdo->prepare("
                INSERT INTO riwayat_permintaan (id_permintaan, id_aktor, nama_aktor, aksi, status_sebelum, status_sesudah, catatan)
                VALUES (?, ?, ?, 'Pengajuan Ulang / Perbaikan', ?, 'Menunggu Persetujuan', ?)
            ")->execute([$reqId, $uid, $user['nama_lengkap'] ?? $user['username'], $existing['status'], $catatanRevisi]);

            pushNotification(
                $pdo,
                null,
                'Administrator',
                'Perbaikan Pengajuan #' . $reqId,
                ($user['nama_lengkap'] ?? 'Pengguna') . ' mengajukan ulang: ' . mb_strimwidth($judul ?: $existing['judul_permintaan'], 0, 60, '...'),
                'pages/permintaan.php?detail=' . $reqId,
                'info'
            );
            logActivity($pdo, $uid, (string) ($user['nama_lengkap'] ?? 'User'), (string) ($user['active_role'] ?? 'Pengguna'), 'Ajukan Ulang Permintaan', "#{$reqId}");
            $pdo->commit();

            setFlash('success', 'Perbaikan pengajuan berhasil dikirim ulang untuk ditinjau Administrator.');
        } elseif ($action === 'admin_decision') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang berwenang mengambil keputusan pengajuan.');
            }

            $reqId = (int) ($_POST['id_permintaan'] ?? 0);
            $newStatus = (string) ($_POST['status'] ?? 'Sedang Ditinjau');
            $catatanAdmin = trim((string) ($_POST['catatan_admin'] ?? ''));

            if (!in_array($newStatus, $allStatuses, true)) {
                throw new RuntimeException('Status keputusan tidak valid.');
            }
            if (in_array($newStatus, ['Ditolak', 'Memerlukan Perbaikan'], true) && $catatanAdmin === '') {
                throw new RuntimeException('Berikan catatan/alasan saat menolak atau meminta perbaikan.');
            }

            $stOld = $pdo->prepare("SELECT * FROM permintaan_layanan WHERE id_permintaan = ? LIMIT 1");
            $stOld->execute([$reqId]);
            $existing = $stOld->fetch();
            if (!$existing) {
                throw new RuntimeException('Pengajuan tidak ditemukan.');
            }

            $actionLabelMap = [
                'Sedang Ditinjau' => 'Mulai Meninjau',
                'Disetujui' => 'Disetujui (ACC)',
                'Memerlukan Perbaikan' => 'Meminta Perbaikan',
                'Ditolak' => 'Menolak Pengajuan',
                'Selesai' => 'Menyelesaikan Pengajuan',
                'Menunggu Persetujuan' => 'Mengembalikan ke Antrean',
            ];
            $toneMap = [
                'Disetujui' => 'success',
                'Selesai' => 'success',
                'Memerlukan Perbaikan' => 'warning',
                'Ditolak' => 'danger',
                'Sedang Ditinjau' => 'info',
            ];

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE permintaan_layanan SET status = ?, catatan_admin = ?, diproses_oleh = ? WHERE id_permintaan = ?")
                ->execute([$newStatus, $catatanAdmin ?: null, $uid, $reqId]);

            $pdo->prepare("
                INSERT INTO riwayat_permintaan (id_permintaan, id_aktor, nama_aktor, aksi, status_sebelum, status_sesudah, catatan)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $reqId,
                $uid,
                $user['nama_lengkap'] ?? $user['username'],
                $actionLabelMap[$newStatus] ?? 'Ubah Status',
                $existing['status'],
                $newStatus,
                $catatanAdmin ?: 'Status diperbarui oleh Administrator.',
            ]);

            pushNotification(
                $pdo,
                (int) $existing['id_pengguna'],
                null,
                'Keputusan Pengajuan #' . $reqId . ': ' . $newStatus,
                $existing['judul_permintaan'] . ($catatanAdmin !== '' ? ' — ' . mb_strimwidth($catatanAdmin, 0, 70, '...') : ''),
                'pages/permintaan.php?detail=' . $reqId,
                $toneMap[$newStatus] ?? 'info'
            );
            logActivity(
                $pdo,
                $uid,
                (string) ($user['nama_lengkap'] ?? 'Admin'),
                (string) ($user['active_role'] ?? 'Administrator'),
                $actionLabelMap[$newStatus] ?? 'Keputusan Pengajuan',
                "#{$reqId} ({$existing['status']} -> {$newStatus})"
            );
            $pdo->commit();

            // Kirim notifikasi email ke pengguna
            if (!empty($existing['email_pemohon'])) {
                sendSiprodiEmailTemplate(
                    $existing['email_pemohon'],
                    "[SIPRODI] Status Pengajuan #{$reqId}: {$newStatus}",
                    "Pembaruan Status Pengajuan: {$newStatus}",
                    '<p>Halo <strong>' . e($existing['nama_pemohon']) . '</strong>,</p>'
                    . '<p>Pengajuan Anda <strong>"' . e($existing['judul_permintaan']) . '"</strong> kini berstatus <strong>' . e($newStatus) . '</strong>.</p>'
                    . ($catatanAdmin !== '' ? '<p><strong>Catatan Administrator:</strong><br>' . nl2br(e($catatanAdmin)) . '</p>' : ''),
                    absoluteAppUrl('pages/permintaan.php?detail=' . $reqId),
                    'Lihat Detail Pengajuan'
                );
            }

            setFlash('success', "Status pengajuan #{$reqId} diperbarui menjadi {$newStatus} & pengguna telah dinotifikasi.");
        } elseif ($action === 'delete') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang dapat menghapus pengajuan.');
            }
            $reqId = (int) ($_POST['id'] ?? 0);
            $stOld = $pdo->prepare("SELECT lampiran_path, judul_permintaan FROM permintaan_layanan WHERE id_permintaan = ? LIMIT 1");
            $stOld->execute([$reqId]);
            $old = $stOld->fetch();
            $pdo->prepare("DELETE FROM permintaan_layanan WHERE id_permintaan = ?")->execute([$reqId]);
            if ($old && !empty($old['lampiran_path'])) {
                $fileFull = realpath(__DIR__ . '/../' . ltrim((string) $old['lampiran_path'], '/'));
                $uploadsRoot = realpath(__DIR__ . '/../uploads');
                if ($fileFull && $uploadsRoot && str_starts_with($fileFull, $uploadsRoot) && is_file($fileFull)) {
                    @unlink($fileFull);
                }
            }
            logActivity($pdo, $uid, (string) ($user['nama_lengkap'] ?? 'Admin'), (string) ($user['active_role'] ?? 'Administrator'), 'Menghapus Pengajuan', "#{$reqId}");
            setFlash('success', 'Data pengajuan berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', $ex->getMessage());
    }

    redirect('pages/permintaan.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterJenis = trim((string) ($_GET['jenis'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$detailId = (int) ($_GET['detail'] ?? 0);

$where = [];
$params = [];
if (!$isAdmin) {
    $where[] = "pl.id_pengguna = ?";
    $params[] = $uid;
}
if ($q !== '') {
    $where[] = "(pl.nama_pemohon LIKE ? OR pl.email_pemohon LIKE ? OR pl.judul_permintaan LIKE ? OR pl.deskripsi LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($filterStatus !== '') {
    $where[] = "pl.status = ?";
    $params[] = $filterStatus;
}
if ($filterJenis !== '') {
    $where[] = "pl.jenis_layanan = ?";
    $params[] = $filterJenis;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM permintaan_layanan pl {$whereSql}",
    "SELECT pl.*,
            (SELECT COUNT(*) FROM riwayat_permintaan rp WHERE rp.id_permintaan = pl.id_permintaan) AS jml_riwayat
     FROM permintaan_layanan pl
     {$whereSql}
     ORDER BY FIELD(pl.status, 'Menunggu Persetujuan', 'Memerlukan Perbaikan', 'Sedang Ditinjau', 'Disetujui', 'Selesai', 'Ditolak'), pl.updated_at DESC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

// Hitung ringkasan status
$scopeSql = $isAdmin ? '' : 'WHERE id_pengguna = ' . $uid;
$statusCounts = $pdo->query("SELECT status, COUNT(*) FROM permintaan_layanan {$scopeSql} GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

// Ambil detail pengajuan beserta riwayat proses jika ada ?detail=ID (atau untuk modal JS)
$riwayatMap = [];
if (!empty($rows)) {
    $ids = array_map(static fn($r) => (int) $r['id_permintaan'], $rows);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stRiw = $pdo->prepare("SELECT * FROM riwayat_permintaan WHERE id_permintaan IN ({$placeholders}) ORDER BY created_at DESC, id_riwayat DESC");
    $stRiw->execute($ids);
    foreach ($stRiw->fetchAll() as $rw) {
        $riwayatMap[(int) $rw['id_permintaan']][] = $rw;
    }
}

$pageTitle = $isAdmin ? 'Pusat Persetujuan & Pengajuan' : 'Pengajuan Layanan Saya';
$activePage = 'permintaan';
$breadcrumbs = [
    ['label' => $isAdmin ? 'Administrator' : 'Layanan', 'url' => null],
    ['label' => 'Pengajuan & Permintaan', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline"><?= $isAdmin ? 'Administrator / Pusat Kendali Pengajuan' : 'Portal Pengguna / Layanan & Pengajuan' ?></div>
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
    <p class="page-subtitle">
      <?= $isAdmin
        ? 'Terima pengajuan pengguna, periksa lampiran dokumen, berikan ACC/Penolakan/Minta Perbaikan, dan pantau riwayat proses.'
        : 'Ajukan layanan akademik dengan lampiran dokumen, pantau status persetujuan, baca tanggapan admin, atau ajukan perbaikan.' ?>
    </p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#sendRequestModal">
      <i data-lucide="plus" style="width:16px;height:16px;"></i> Kirim Pengajuan Baru
    </button>
  </div>
</div>

<!-- Status Tabs -->
<div class="siprodi-tabs">
  <a href="permintaan.php" class="siprodi-tab <?= $filterStatus === '' ? 'active' : '' ?>">Semua (<?= array_sum(array_map('intval', $statusCounts)) ?>)</a>
  <?php foreach ($allStatuses as $st): ?>
    <a href="?status=<?= urlencode($st) ?>" class="siprodi-tab <?= $filterStatus === $st ? 'active' : '' ?>">
      <?= e($st) ?> (<?= (int) ($statusCounts[$st] ?? 0) ?>)
    </a>
  <?php endforeach; ?>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <?php if ($filterStatus !== ''): ?>
      <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
    <?php endif; ?>
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari pemohon, judul, atau isi...">
      </div>
      <select name="jenis" class="form-select" style="width:auto;min-width:190px;">
        <option value="">Semua Jenis Layanan</option>
        <?php foreach ($serviceTypes as $sv): ?>
          <option value="<?= e($sv) ?>" <?= $filterJenis === $sv ? 'selected' : '' ?>><?= e($sv) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterStatus !== '' || $filterJenis !== ''): ?>
        <a href="permintaan.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> pengajuan</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="inbox" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Pengajuan</div>
      <div class="empty-state-desc">Belum ada pengajuan yang sesuai dengan filter saat ini.</div>
      <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#sendRequestModal">Buat Pengajuan</button>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>ID &amp; Waktu</th>
            <th>Pemohon</th>
            <th>Layanan &amp; Judul</th>
            <th>Lampiran</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $pid = (int) $r['id_permintaan'];
            $r['riwayat'] = $riwayatMap[$pid] ?? [];
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums">
                <div class="fw-semibold">#<?= $pid ?></div>
                <div class="cell-secondary"><?= formatTanggal($r['created_at'], true) ?></div>
              </td>
              <td><?= userAvatar($r['nama_pemohon'], $r['email_pemohon']) ?></td>
              <td style="max-width:310px;">
                <span class="badge bg-light text-dark border mb-1"><?= e($r['jenis_layanan']) ?></span>
                <div class="cell-primary"><?= e($r['judul_permintaan']) ?></div>
                <?php if (!empty($r['catatan_admin'])): ?>
                  <div class="cell-secondary text-truncate" title="<?= e($r['catatan_admin']) ?>">Catatan Admin: <?= e($r['catatan_admin']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($r['lampiran_path'])): ?>
                  <a href="<?= e(appUrl('download.php?id=' . $pid)) ?>" class="btn btn-siprodi-outline btn-sm py-1 px-2" style="font-size:12px;">
                    <i data-lucide="paperclip" style="width:13px;height:13px;"></i>
                    <span class="text-truncate" style="max-width:110px;"><?= e($r['lampiran_nama']) ?></span>
                  </a>
                <?php else: ?>
                  <span class="text-secondary" style="font-size:12px;">Tidak ada</span>
                <?php endif; ?>
              </td>
              <td>
                <?= statusBadge($r['status']) ?>
                <div class="cell-secondary"><?= (int) $r['jml_riwayat'] ?> riwayat proses</div>
              </td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openDetailModal(<?= $jsonRow ?>)'>
                        <i data-lucide="eye" style="width:14px;height:14px;"></i> Detail &amp; Riwayat
                      </button>
                    </li>
                    <?php if ($isAdmin): ?>
                      <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-primary" onclick='openDecisionModal(<?= $jsonRow ?>, "Disetujui")'>
                          <i data-lucide="check-circle-2" style="width:14px;height:14px;"></i> Proses / ACC / Tolak
                        </button>
                      </li>
                      <li><hr class="dropdown-divider"></li>
                      <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                                data-confirm-delete data-action="delete" data-id="<?= $pid ?>" data-label="<?= e($r['judul_permintaan']) ?>">
                          <i data-lucide="trash-2" style="width:14px;height:14px;"></i> Hapus
                        </button>
                      </li>
                    <?php elseif (in_array($r['status'], ['Memerlukan Perbaikan', 'Ditolak'], true)): ?>
                      <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-warning" onclick='openResubmitModal(<?= $jsonRow ?>)'>
                          <i data-lucide="refresh-cw" style="width:14px;height:14px;"></i> Perbaiki &amp; Ajukan Ulang
                        </button>
                      </li>
                    <?php endif; ?>
                  </ul>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pagination, ['q' => $q, 'status' => $filterStatus, 'jenis' => $filterJenis]) ?>
  <?php endif; ?>
</div>

<!-- Modal Kirim Pengajuan Baru (User & Admin) -->
<div class="modal fade" id="sendRequestModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Kirim Pengajuan Layanan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" enctype="multipart/form-data" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create_request">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Pilih Layanan</label>
            <select name="jenis_layanan" class="form-select" required>
              <?php foreach ($serviceTypes as $sv): ?>
                <option value="<?= e($sv) ?>"><?= e($sv) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Judul Pengajuan</label>
            <input type="text" name="judul_permintaan" class="form-control" placeholder="Contoh: Pengajuan Validasi Instrumen Bab 3" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Deskripsi Lengkap</label>
            <textarea name="deskripsi" class="form-control" rows="4" placeholder="Jelaskan keperluan dan detail pengajuan Anda..." required></textarea>
          </div>
          <div>
            <label class="form-label">Lampirkan Dokumen (Opsional · PDF, DOC, DOCX, JPG, PNG · Maks. 5 MB)</label>
            <input type="file" name="lampiran" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Kirim Pengajuan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Perbaikan & Ajukan Ulang (Pengguna) -->
<div class="modal fade" id="resubmitModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Perbaiki &amp; Ajukan Ulang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" enctype="multipart/form-data" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="resubmit_request">
        <input type="hidden" name="id_permintaan" id="rs_id" value="0">
        <div class="modal-body">
          <div class="alert alert-warning py-2 px-3 mb-3" style="font-size:12.5px;" id="rs_admin_note"></div>
          <div class="mb-3">
            <label class="form-label">Judul Pengajuan</label>
            <input type="text" name="judul_permintaan" id="rs_judul" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Deskripsi yang Diperbarui</label>
            <textarea name="deskripsi" id="rs_deskripsi" class="form-control" rows="3" required></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Unggah Dokumen Revisi (Kosongkan jika tetap)</label>
            <input type="file" name="lampiran" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
          </div>
          <div>
            <label class="form-label">Ringkasan Perbaikan</label>
            <input type="text" name="catatan_revisi" class="form-control" value="Dokumen dan rincian telah diperbaiki." required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Ajukan Ulang</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Keputusan Administrator (ACC / Tinjau / Perbaikan / Tolak / Selesai) -->
<div class="modal fade" id="decisionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Keputusan Administrator</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="admin_decision">
        <input type="hidden" name="id_permintaan" id="dc_id" value="0">
        <div class="modal-body">
          <div class="p-3 rounded-3 border bg-light mb-3" style="font-size:13px;">
            <div class="fw-bold" id="dc_pemohon"></div>
            <div class="text-secondary" id="dc_judul"></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Status Keputusan</label>
            <select name="status" id="dc_status" class="form-select" required>
              <?php foreach ($allStatuses as $st): ?>
                <option value="<?= e($st) ?>"><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Catatan / Alasan Keputusan</label>
            <textarea name="catatan_admin" id="dc_catatan" class="form-control" rows="3" placeholder="Wajib diisi bila meminta perbaikan atau menolak..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan Keputusan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Detail & Riwayat Proses Pengajuan -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail &amp; Riwayat Pengajuan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" id="detailModalBody"></div>
      <div class="modal-footer" id="detailModalFooter">
        <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
$downloadBase = appUrl('download.php?id=');
$isAdminJs = $isAdmin ? 'true' : 'false';
$extraScripts = <<<HTML
<script>
const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
const decisionModal = new bootstrap.Modal(document.getElementById('decisionModal'));
const resubmitModal = new bootstrap.Modal(document.getElementById('resubmitModal'));

function openDecisionModal(row, defaultStatus = 'Disetujui') {
  document.getElementById('dc_id').value = row.id_permintaan;
  document.getElementById('dc_pemohon').textContent = row.nama_pemohon + ' (' + row.email_pemohon + ')';
  document.getElementById('dc_judul').textContent = row.jenis_layanan + ' — ' + row.judul_permintaan;
  document.getElementById('dc_status').value = row.status === 'Menunggu Persetujuan' ? defaultStatus : row.status;
  document.getElementById('dc_catatan').value = row.catatan_admin || '';
  decisionModal.show();
}

function openResubmitModal(row) {
  document.getElementById('rs_id').value = row.id_permintaan;
  document.getElementById('rs_judul').value = row.judul_permintaan;
  document.getElementById('rs_deskripsi').value = row.deskripsi;
  document.getElementById('rs_admin_note').innerHTML = '<strong>Catatan Admin:</strong> ' + escapeHtml(row.catatan_admin || 'Silakan perbaiki pengajuan Anda.');
  resubmitModal.show();
}

function openDetailModal(row) {
  const riwayatHtml = (row.riwayat || []).map((rw) => `
    <div class="timeline-item">
      <span class="timeline-marker"></span>
      <div class="min-w-0 flex-grow-1">
        <div class="d-flex justify-content-between gap-2">
          <strong style="font-size:13px;">\${escapeHtml(rw.aksi)} &rarr; \${escapeHtml(rw.status_sesudah)}</strong>
          <span class="text-secondary" style="font-size:11.5px;">\${escapeHtml(rw.created_at)}</span>
        </div>
        <div class="text-secondary" style="font-size:12px;">Oleh \${escapeHtml(rw.nama_aktor)}\${rw.catatan ? ' · ' + escapeHtml(rw.catatan) : ''}</div>
      </div>
    </div>
  `).join('') || '<div class="text-secondary" style="font-size:13px;">Belum ada riwayat proses.</div>';

  const fileHtml = row.lampiran_path
    ? `<a href="{$downloadBase}\${row.id_permintaan}" class="btn btn-siprodi-outline btn-sm mt-2">Unduh Lampiran: \${escapeHtml(row.lampiran_nama)}</a>`
    : '<div class="text-secondary mt-1" style="font-size:12.5px;">Tidak ada dokumen lampiran.</div>';

  document.getElementById('detailModalBody').innerHTML = `
    <div class="p-3 rounded-3 border bg-light mb-3">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <span class="badge bg-white text-dark border mb-1">\${escapeHtml(row.jenis_layanan)}</span>
          <h6 class="fw-bold mb-1">\${escapeHtml(row.judul_permintaan)}</h6>
          <div class="text-secondary" style="font-size:12.5px;">Pemohon: \${escapeHtml(row.nama_pemohon)} (\${escapeHtml(row.email_pemohon)})</div>
        </div>
        <span class="siprodi-badge badge-info">\${escapeHtml(row.status)}</span>
      </div>
    </div>
    <div class="mb-3">
      <div class="fw-semibold mb-1" style="font-size:13px;">Deskripsi Pengajuan</div>
      <p class="mb-0 text-secondary" style="white-space:pre-line;font-size:13.5px;">\${escapeHtml(row.deskripsi)}</p>
      \${fileHtml}
    </div>
    \${row.catatan_admin ? \`<div class="p-3 rounded-3 border mb-3" style="background:var(--warning-soft);"><div class="fw-semibold" style="font-size:12.5px;">Tanggapan Administrator</div><div style="font-size:13px;">\${escapeHtml(row.catatan_admin)}</div></div>\` : ''}
    <div>
      <div class="fw-semibold mb-2" style="font-size:13px;">Riwayat Proses</div>
      <div class="timeline-list">\${riwayatHtml}</div>
    </div>
  `;

  const footer = document.getElementById('detailModalFooter');
  if ({$isAdminJs}) {
    footer.innerHTML = `
      <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Tutup</button>
      <button type="button" class="btn btn-siprodi-primary" onclick='detailModal.hide();openDecisionModal(\${JSON.stringify(row)}, "Disetujui")'>Proses Keputusan</button>
    `;
  }
  detailModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
