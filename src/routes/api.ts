import { Router } from 'express';
import { nextId, saveStore, store, type StatusPermintaan } from '../data/store.js';
import {
  currentUser,
  isEditorUser,
  isLoggedIn,
  requireEditor,
  requireLogin,
} from '../middleware/auth.js';
import {
  getNotifications,
  logActivity,
  mbStrimwidth,
  nowSql,
  pushNotification,
  statusBadge,
  todaySql,
  verifyCsrfMiddleware,
} from '../utils/helpers.js';

export const apiRouter = Router();

const PERMINTAAN_STATUSES: StatusPermintaan[] = [
  'Menunggu Persetujuan',
  'Sedang Ditinjau',
  'Memerlukan Perbaikan',
  'Disetujui',
  'Ditolak',
  'Selesai',
];

apiRouter.get(['/api/notifications', '/api/notifications.php'], (req, res) => {
  res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
  if (!isLoggedIn(req)) {
    return res.status(401).json({ error: 'Unauthorized' });
  }
  const user = currentUser(req);
  const uid = Number(user?.id_pengguna || 0);
  const isEditor = isEditorUser(req);

  if (req.query.action === 'mark_all_read') {
    for (const n of store.notifikasi_sistem) {
      if (isEditor) {
        if (
          n.target_role === 'Administrator' ||
          n.target_role === 'Pengelola Prodi' ||
          n.target_role === 'Dosen' ||
          n.id_pengguna_tujuan === uid
        ) {
          n.is_read = 1;
        }
      } else if (n.id_pengguna_tujuan === uid) {
        n.is_read = 1;
      }
    }
    saveStore();
    return res.json({ ok: true });
  }

  const items = getNotifications(user);
  const latestNotif = items.find((it) => Boolean(it.notif_id)) || null;

  return res.json({
    count: items.length,
    latest_notif: latestNotif,
    items,
  });
});

// Interactive quick status update: Permintaan Layanan (Admin, Pengelola Prodi, Dosen ONLY)
apiRouter.post('/api/status/permintaan', verifyCsrfMiddleware, requireEditor, (req, res) => {
  const user = currentUser(req)!;
  const uid = user.id_pengguna;
  const reqId = Number(req.body.id_permintaan || 0);
  const newStatus = String(req.body.status || '').trim() as StatusPermintaan;
  const catatanAdmin = String(req.body.catatan_admin || '').trim();

  if (reqId <= 0 || !PERMINTAAN_STATUSES.includes(newStatus)) {
    return res.status(400).json({ ok: false, error: 'ID pengajuan atau status tidak valid.' });
  }
  if ((newStatus === 'Ditolak' || newStatus === 'Memerlukan Perbaikan') && !catatanAdmin) {
    return res.status(400).json({
      ok: false,
      error: 'Berikan catatan/alasan saat menolak atau meminta perbaikan.',
    });
  }

  const existing = store.permintaan_layanan.find((p) => p.id_permintaan === reqId);
  if (!existing) {
    return res.status(404).json({ ok: false, error: 'Pengajuan tidak ditemukan.' });
  }

  const actionLabelMap: Record<StatusPermintaan, string> = {
    'Sedang Ditinjau': 'Mulai Meninjau',
    Disetujui: 'Disetujui (ACC)',
    'Memerlukan Perbaikan': 'Meminta Perbaikan',
    Ditolak: 'Menolak Pengajuan',
    Selesai: 'Menyelesaikan Pengajuan',
    'Menunggu Persetujuan': 'Mengembalikan ke Antrean',
  };
  const toneMap: Record<StatusPermintaan, 'info' | 'warning' | 'success' | 'danger'> = {
    Disetujui: 'success',
    Selesai: 'success',
    'Memerlukan Perbaikan': 'warning',
    Ditolak: 'danger',
    'Sedang Ditinjau': 'info',
    'Menunggu Persetujuan': 'info',
  };

  const oldStatus = existing.status;
  const ts = nowSql();
  existing.status = newStatus;
  if (catatanAdmin) existing.catatan_admin = catatanAdmin;
  existing.diproses_oleh = uid;
  existing.updated_at = ts;

  const riwayatEntry = {
    id_riwayat: nextId('riwayat_permintaan'),
    id_permintaan: reqId,
    id_aktor: uid,
    nama_aktor: user.nama_lengkap || user.username,
    aksi: actionLabelMap[newStatus] || 'Ubah Status',
    status_sebelum: oldStatus,
    status_sesudah: newStatus,
    catatan: catatanAdmin || `Status diperbarui oleh ${user.active_role}.`,
    created_at: ts,
  };
  store.riwayat_permintaan.push(riwayatEntry);

  pushNotification(
    existing.id_pengguna,
    null,
    `Keputusan Pengajuan #${reqId}: ${newStatus}`,
    `${existing.judul_permintaan}${catatanAdmin ? ' — ' + mbStrimwidth(catatanAdmin, 0, 70, '...') : ''}`,
    `pages/permintaan.php?detail=${reqId}`,
    toneMap[newStatus] || 'info'
  );
  logActivity(
    req,
    uid,
    user.nama_lengkap || 'Editor',
    user.active_role || 'Editor',
    actionLabelMap[newStatus] || 'Keputusan Pengajuan',
    `#${reqId} (${oldStatus} -> ${newStatus})`
  );
  saveStore();

  return res.json({
    ok: true,
    id: reqId,
    status: newStatus,
    badgeHtml: statusBadge(newStatus),
    updatedAt: ts,
    riwayatCount: store.riwayat_permintaan.filter((r) => r.id_permintaan === reqId).length,
    message: `Status pengajuan #${reqId} berhasil diubah menjadi ${newStatus}.`,
  });
});

// Interactive quick status update: Skripsi / Booking / Revisi (Admin, Pengelola Prodi, Dosen ONLY)
apiRouter.post('/api/status/skripsi', verifyCsrfMiddleware, requireEditor, (req, res) => {
  const user = currentUser(req)!;
  const target = String(req.body.target || 'skripsi');
  const id = Number(req.body.id || 0);
  const status = String(req.body.status || '').trim();

  if (target === 'skripsi') {
    const allowed = ['Diajukan', 'Berjalan', 'Revisi', 'Selesai'];
    if (!allowed.includes(status)) return res.status(400).json({ ok: false, error: 'Status skripsi tidak valid.' });
    const sk = store.skripsi.find((s) => s.id_skripsi === id);
    if (!sk) return res.status(404).json({ ok: false, error: 'Data skripsi tidak ditemukan.' });
    const oldStatus = sk.status;
    sk.status = status as 'Diajukan' | 'Berjalan' | 'Revisi' | 'Selesai';
    logActivity(req, user.id_pengguna, user.nama_lengkap, user.active_role, 'Ubah Status Skripsi', `#${id} (${oldStatus} -> ${status})`);
    saveStore();
    return res.json({ ok: true, id, status, badgeHtml: statusBadge(status), message: `Status skripsi diperbarui menjadi ${status}.` });
  }

  if (target === 'booking') {
    const allowed = ['Menunggu', 'Disetujui', 'Ditolak', 'Selesai'];
    if (!allowed.includes(status)) return res.status(400).json({ ok: false, error: 'Status booking tidak valid.' });
    const bk = store.booking_bimbingan.find((b) => b.id_booking === id);
    if (!bk) return res.status(404).json({ ok: false, error: 'Data booking tidak ditemukan.' });
    const oldStatus = bk.status_booking;
    bk.status_booking = status as 'Menunggu' | 'Disetujui' | 'Ditolak' | 'Selesai';
    logActivity(req, user.id_pengguna, user.nama_lengkap, user.active_role, 'Ubah Status Booking Bimbingan', `#${id} (${oldStatus} -> ${status})`);
    saveStore();
    return res.json({ ok: true, id, status, badgeHtml: statusBadge(status), message: `Status booking diperbarui menjadi ${status}.` });
  }

  if (target === 'revisi') {
    const allowed = ['Belum', 'Proses', 'Selesai'];
    if (!allowed.includes(status)) return res.status(400).json({ ok: false, error: 'Status revisi tidak valid.' });
    const rv = store.revisi_skripsi.find((r) => r.id_revisi === id);
    if (!rv) return res.status(404).json({ ok: false, error: 'Data revisi tidak ditemukan.' });
    const oldStatus = rv.status_revisi;
    rv.status_revisi = status as 'Belum' | 'Proses' | 'Selesai';
    logActivity(req, user.id_pengguna, user.nama_lengkap, user.active_role, 'Ubah Status Revisi Skripsi', `#${id} (${oldStatus} -> ${status})`);
    saveStore();
    return res.json({ ok: true, id, status, badgeHtml: statusBadge(status), message: `Status revisi diperbarui menjadi ${status}.` });
  }

  return res.status(400).json({ ok: false, error: 'Target pembaruan tidak dikenali.' });
});

// Interactive quick status update: Peminjaman Sarana (Admin, Pengelola Prodi, Dosen ONLY)
apiRouter.post('/api/status/peminjaman', verifyCsrfMiddleware, requireEditor, (req, res) => {
  const user = currentUser(req)!;
  const id = Number(req.body.id_peminjaman || 0);
  const status = String(req.body.status_peminjaman || '').trim();
  const allowed = ['Diajukan', 'Disetujui', 'Ditolak', 'Dikembalikan'];
  if (!allowed.includes(status)) {
    return res.status(400).json({ ok: false, error: 'Status peminjaman tidak valid.' });
  }
  const p = store.peminjaman.find((x) => x.id_peminjaman === id);
  if (!p) return res.status(404).json({ ok: false, error: 'Data peminjaman tidak ditemukan.' });

  const oldStatus = p.status_peminjaman;
  p.status_peminjaman = status as 'Diajukan' | 'Disetujui' | 'Ditolak' | 'Dikembalikan';

  let tanggalKembali: string | null = null;
  if (status === 'Dikembalikan') {
    const existingReturn = store.pengembalian.find((k) => k.id_peminjaman === id);
    if (!existingReturn) {
      tanggalKembali = todaySql();
      store.pengembalian.push({
        id_pengembalian: nextId('pengembalian'),
        id_peminjaman: id,
        tanggal_kembali: tanggalKembali,
      });
    } else {
      tanggalKembali = existingReturn.tanggal_kembali;
    }
  }

  logActivity(req, user.id_pengguna, user.nama_lengkap, user.active_role, 'Ubah Status Peminjaman', `#${id} (${oldStatus} -> ${status})`);
  saveStore();
  return res.json({
    ok: true,
    id,
    status,
    badgeHtml: statusBadge(status),
    tanggalKembali,
    message: `Status peminjaman diperbarui menjadi ${status}.`,
  });
});

// Interactive quick status update: Validasi Penelitian (Admin, Pengelola Prodi, Dosen ONLY)
apiRouter.post('/api/status/validasi', verifyCsrfMiddleware, requireEditor, (req, res) => {
  const user = currentUser(req)!;
  const id = Number(req.body.id_pengajuan || 0);
  const status = String(req.body.status || '').trim();
  const allowed = ['Diajukan', 'Diproses', 'Disetujui', 'Ditolak'];
  if (!allowed.includes(status)) {
    return res.status(400).json({ ok: false, error: 'Status validasi tidak valid.' });
  }
  const pv = store.pengajuan_validasi.find((x) => x.id_pengajuan === id);
  if (!pv) return res.status(404).json({ ok: false, error: 'Pengajuan validasi tidak ditemukan.' });

  const oldStatus = pv.status;
  pv.status = status as 'Diajukan' | 'Diproses' | 'Disetujui' | 'Ditolak';
  logActivity(req, user.id_pengguna, user.nama_lengkap, user.active_role, 'Ubah Status Validasi', `#${id} (${oldStatus} -> ${status})`);
  saveStore();
  return res.json({
    ok: true,
    id,
    status,
    badgeHtml: statusBadge(status),
    message: `Status validasi diperbarui menjadi ${status}.`,
  });
});

apiRouter.get(['/download', '/download.php'], requireLogin, (req, res) => {
  const id = Number(req.query.id || 0);
  if (id <= 0) {
    return res.status(404).send('Berkas tidak ditemukan.');
  }
  const row = store.permintaan_layanan.find((p) => p.id_permintaan === id);
  if (!row || !row.lampiran_path) {
    return res.status(404).send('Lampiran tidak tersedia.');
  }
  const user = currentUser(req);
  const isOwner = row.id_pengguna === Number(user?.id_pengguna || 0);
  if (!isOwner && !isEditorUser(req)) {
    return res.status(403).send('Anda tidak memiliki izin mengunduh dokumen ini.');
  }
  const fileEntry = store.uploads.get(row.lampiran_path);
  if (!fileEntry) {
    return res.status(404).send('Berkas fisik tidak ditemukan di server.');
  }

  const downloadName = (row.lampiran_nama || fileEntry.name || 'lampiran').replace(/"/g, '');
  res.setHeader('Content-Type', fileEntry.mime || 'application/octet-stream');
  res.setHeader('Content-Disposition', `attachment; filename="${downloadName}"`);
  res.setHeader('Content-Length', String(fileEntry.buffer.length));
  res.setHeader('X-Content-Type-Options', 'nosniff');
  return res.send(fileEntry.buffer);
});
