import crypto from 'node:crypto';
import path from 'node:path';
import multer from 'multer';
import { Router, type Request, type Response, type NextFunction } from 'express';
import { store, nextId, type StatusPermintaan } from '../data/store.js';
import {
  currentUser,
  hashPassword,
  isAdminUser,
  isEditorUser,
  requireAdmin,
  requireLogin,
  requireStaff,
  verifyPassword,
} from '../middleware/auth.js';
import {
  absoluteAppUrl,
  appUrl,
  isValidEmail,
  logActivity,
  mbStrimwidth,
  nowSql,
  paginateArray,
  pushNotification,
  setFlash,
  verifyCsrfMiddleware,
} from '../utils/helpers.js';

export const adminRouter = Router();

const allowedExts = new Set(['.pdf', '.doc', '.docx', '.jpg', '.jpeg', '.png']);
const uploadMiddleware = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: 5 * 1024 * 1024 },
  fileFilter: (_req, file, cb) => {
    const ext = path.extname(file.originalname || '').toLowerCase();
    if (!allowedExts.has(ext)) {
      cb(new Error('Format berkas harus PDF, DOC, DOCX, JPG, atau PNG.'));
    } else {
      cb(null, true);
    }
  },
});

function handlePermintaanUpload(req: Request, res: Response, next: NextFunction): void {
  uploadMiddleware.single('lampiran')(req, res, (err) => {
    if (err) {
      setFlash(req, 'danger', err instanceof Error ? err.message : 'Gagal mengunggah berkas lampiran.');
      return req.session.save(() => res.redirect('/pages/permintaan.php'));
    }
    next();
  });
}

const SERVICE_TYPES = [
  'Bimbingan Skripsi',
  'Validasi Instrumen Penelitian',
  'Peminjaman Sarana Lab',
  'Kompetisi & Prestasi',
  'Surat & Data Akademik',
  'Laporan Kerusakan',
  'Bantuan Akun & Lainnya',
];

const ALL_STATUSES: StatusPermintaan[] = [
  'Menunggu Persetujuan',
  'Sedang Ditinjau',
  'Memerlukan Perbaikan',
  'Disetujui',
  'Ditolak',
  'Selesai',
];

// ==================== PERMINTAAN LAYANAN ====================
adminRouter.get(['/pages/permintaan', '/pages/permintaan.php'], requireLogin, (req, res) => {
  const user = currentUser(req)!;
  const uid = user.id_pengguna;
  const isAdmin = isAdminUser(req);
  const canProcess = isEditorUser(req);

  const q = String(req.query.q || '').trim();
  const filterStatus = String(req.query.status || '').trim();
  const filterJenis = String(req.query.jenis || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  const scopedAll = canProcess
    ? [...store.permintaan_layanan]
    : store.permintaan_layanan.filter((p) => p.id_pengguna === uid);

  const statusCounts: Record<string, number> = {};
  for (const st of ALL_STATUSES) {
    statusCounts[st] = scopedAll.filter((p) => p.status === st).length;
  }

  let items = scopedAll.map((pl) => {
    const riwayat = store.riwayat_permintaan
      .filter((rw) => rw.id_permintaan === pl.id_permintaan)
      .sort((a, b) => b.created_at.localeCompare(a.created_at) || b.id_riwayat - a.id_riwayat);
    return {
      ...pl,
      jml_riwayat: riwayat.length,
      riwayat,
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter(
      (r) =>
        r.nama_pemohon.toLowerCase().includes(ql) ||
        r.email_pemohon.toLowerCase().includes(ql) ||
        r.judul_permintaan.toLowerCase().includes(ql) ||
        r.deskripsi.toLowerCase().includes(ql)
    );
  }
  if (filterStatus !== '') items = items.filter((r) => r.status === filterStatus);
  if (filterJenis !== '') items = items.filter((r) => r.jenis_layanan === filterJenis);

  const statusPriority: Record<string, number> = {
    'Menunggu Persetujuan': 1,
    'Memerlukan Perbaikan': 2,
    'Sedang Ditinjau': 3,
    Disetujui: 4,
    Selesai: 5,
    Ditolak: 6,
  };
  items.sort(
    (a, b) =>
      (statusPriority[a.status] || 99) - (statusPriority[b.status] || 99) ||
      b.updated_at.localeCompare(a.updated_at)
  );

  const pagination = paginateArray(items, page, 10);

  res.render('pages/permintaan', {
    pageTitle: canProcess ? 'Pusat Persetujuan & Pengajuan' : 'Pengajuan Layanan Saya',
    activePage: 'permintaan',
    breadcrumbs: [
      { label: canProcess ? 'Pengelola & Dosen' : 'Layanan', url: null },
      { label: 'Pengajuan & Permintaan', url: null },
    ],
    isAdmin,
    canProcess,
    serviceTypes: SERVICE_TYPES,
    allStatuses: ALL_STATUSES,
    statusCounts,
    totalAllRequests: scopedAll.length,
    q,
    filterStatus,
    filterJenis,
    pagination,
    rows: pagination.rows,
  });
});

adminRouter.post(
  ['/pages/permintaan', '/pages/permintaan.php'],
  requireLogin,
  handlePermintaanUpload,
  verifyCsrfMiddleware,
  (req, res) => {
    const user = currentUser(req)!;
    const uid = user.id_pengguna;
    const isAdmin = isAdminUser(req);
    const canProcess = isEditorUser(req);
    const action = String(req.body.action || '');

    try {
      if (action === 'create_request') {
        const jenis = String(req.body.jenis_layanan || '').trim();
        const judul = String(req.body.judul_permintaan || '').trim();
        const deskripsi = String(req.body.deskripsi || '').trim();
        if (!jenis || !judul || !deskripsi) {
          throw new Error('Jenis layanan, judul pengajuan, dan deskripsi wajib diisi.');
        }

        let lampNama: string | null = null;
        let lampPath: string | null = null;
        if (req.file) {
          const ext = path.extname(req.file.originalname || '').toLowerCase();
          const key = `permintaan/${crypto.randomBytes(12).toString('hex')}${ext}`;
          store.uploads.set(key, {
            name: req.file.originalname,
            mime: req.file.mimetype || 'application/octet-stream',
            buffer: req.file.buffer,
          });
          lampNama = req.file.originalname;
          lampPath = key;
        }

        const customPemohon = String(req.body.nama_pemohon || '').trim();
        const newId = nextId('permintaan_layanan');
        const ts = nowSql();
        store.permintaan_layanan.push({
          id_permintaan: newId,
          id_pengguna: uid,
          nama_pemohon: customPemohon || user.nama_lengkap || user.username,
          email_pemohon: user.email || '',
          jenis_layanan: jenis,
          judul_permintaan: judul,
          deskripsi,
          lampiran_nama: lampNama,
          lampiran_path: lampPath,
          status: 'Menunggu Persetujuan',
          catatan_admin: null,
          diproses_oleh: null,
          created_at: ts,
          updated_at: ts,
        });

        store.riwayat_permintaan.push({
          id_riwayat: nextId('riwayat_permintaan'),
          id_permintaan: newId,
          id_aktor: uid,
          nama_aktor: user.nama_lengkap || user.username,
          aksi: 'Mengirim Pengajuan',
          status_sebelum: null,
          status_sesudah: 'Menunggu Persetujuan',
          catatan: 'Pengajuan dikirim oleh pengguna.',
          created_at: ts,
        });

        pushNotification(
          null,
          'Administrator',
          `Pengajuan Baru: ${jenis}`,
          `${user.nama_lengkap || 'Pengguna'} — ${mbStrimwidth(judul, 0, 70, '...')}`,
          `pages/permintaan.php?detail=${newId}`,
          'warning'
        );
        logActivity(req, uid, user.nama_lengkap || 'User', user.active_role || 'Pengguna', 'Mengirim Pengajuan', `#${newId} ${judul}`);
        setFlash(req, 'success', 'Pengajuan berhasil dikirim ke sistem dan Administrator telah dinotifikasi.');
      } else if (action === 'resubmit_request') {
        const reqId = Number(req.body.id_permintaan || 0);
        const judul = String(req.body.judul_permintaan || '').trim();
        const deskripsi = String(req.body.deskripsi || '').trim();
        const catatanRevisi = String(req.body.catatan_revisi || 'Perbaikan telah dilengkapi.').trim();

        const existing = store.permintaan_layanan.find((p) => p.id_permintaan === reqId && p.id_pengguna === uid);
        if (!existing) throw new Error('Pengajuan tidak ditemukan atau bukan milik Anda.');
        if (existing.status !== 'Memerlukan Perbaikan' && existing.status !== 'Ditolak') {
          throw new Error('Pengajuan ulang hanya tersedia jika status Memerlukan Perbaikan atau Ditolak.');
        }

        if (req.file) {
          const ext = path.extname(req.file.originalname || '').toLowerCase();
          const key = `permintaan/${crypto.randomBytes(12).toString('hex')}${ext}`;
          store.uploads.set(key, {
            name: req.file.originalname,
            mime: req.file.mimetype || 'application/octet-stream',
            buffer: req.file.buffer,
          });
          existing.lampiran_nama = req.file.originalname;
          existing.lampiran_path = key;
        }

        const oldStatus = existing.status;
        const ts = nowSql();
        existing.judul_permintaan = judul || existing.judul_permintaan;
        existing.deskripsi = deskripsi || existing.deskripsi;
        existing.status = 'Menunggu Persetujuan';
        existing.updated_at = ts;

        store.riwayat_permintaan.push({
          id_riwayat: nextId('riwayat_permintaan'),
          id_permintaan: reqId,
          id_aktor: uid,
          nama_aktor: user.nama_lengkap || user.username,
          aksi: 'Pengajuan Ulang / Perbaikan',
          status_sebelum: oldStatus,
          status_sesudah: 'Menunggu Persetujuan',
          catatan: catatanRevisi,
          created_at: ts,
        });

        pushNotification(
          null,
          'Administrator',
          `Perbaikan Pengajuan #${reqId}`,
          `${user.nama_lengkap || 'Pengguna'} mengajukan ulang: ${mbStrimwidth(existing.judul_permintaan, 0, 60, '...')}`,
          `pages/permintaan.php?detail=${reqId}`,
          'info'
        );
        logActivity(req, uid, user.nama_lengkap || 'User', user.active_role || 'Pengguna', 'Ajukan Ulang Permintaan', `#${reqId}`);
        setFlash(req, 'success', 'Perbaikan pengajuan berhasil dikirim ulang untuk ditinjau Administrator.');
      } else if (action === 'admin_decision') {
        if (!canProcess) throw new Error('Hanya Administrator, Pengelola Prodi, atau Dosen yang berwenang mengambil keputusan pengajuan.');
        const reqId = Number(req.body.id_permintaan || 0);
        const newStatus = String(req.body.status || 'Sedang Ditinjau') as StatusPermintaan;
        const catatanAdmin = String(req.body.catatan_admin || '').trim();

        if (!ALL_STATUSES.includes(newStatus)) throw new Error('Status keputusan tidak valid.');
        if ((newStatus === 'Ditolak' || newStatus === 'Memerlukan Perbaikan') && !catatanAdmin) {
          throw new Error('Berikan catatan/alasan saat menolak atau meminta perbaikan.');
        }

        const existing = store.permintaan_layanan.find((p) => p.id_permintaan === reqId);
        if (!existing) throw new Error('Pengajuan tidak ditemukan.');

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
        existing.catatan_admin = catatanAdmin || null;
        existing.diproses_oleh = uid;
        existing.updated_at = ts;

        store.riwayat_permintaan.push({
          id_riwayat: nextId('riwayat_permintaan'),
          id_permintaan: reqId,
          id_aktor: uid,
          nama_aktor: user.nama_lengkap || user.username,
          aksi: actionLabelMap[newStatus] || 'Ubah Status',
          status_sebelum: oldStatus,
          status_sesudah: newStatus,
          catatan: catatanAdmin || `Status diperbarui oleh ${user.active_role || 'Pengelola'}.`,
          created_at: ts,
        });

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
          user.nama_lengkap || 'Admin',
          user.active_role || 'Administrator',
          actionLabelMap[newStatus] || 'Keputusan Pengajuan',
          `#${reqId} (${oldStatus} -> ${newStatus})`
        );
        setFlash(req, 'success', `Status pengajuan #${reqId} diperbarui menjadi ${newStatus} & pengguna telah dinotifikasi.`);
      } else if (action === 'delete') {
        if (!isAdmin && !canProcess) throw new Error('Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus pengajuan.');
        const reqId = Number(req.body.id || 0);
        const idx = store.permintaan_layanan.findIndex((p) => p.id_permintaan === reqId);
        if (idx >= 0) {
          const old = store.permintaan_layanan[idx];
          if (old.lampiran_path) store.uploads.delete(old.lampiran_path);
          store.permintaan_layanan.splice(idx, 1);
        }
        for (let i = store.riwayat_permintaan.length - 1; i >= 0; i--) {
          if (store.riwayat_permintaan[i].id_permintaan === reqId) store.riwayat_permintaan.splice(i, 1);
        }
        logActivity(req, uid, user.nama_lengkap || 'Admin', user.active_role || 'Administrator', 'Menghapus Pengajuan', `#${reqId}`);
        setFlash(req, 'success', 'Data pengajuan berhasil dihapus.');
      }
    } catch (err) {
      setFlash(req, 'danger', err instanceof Error ? err.message : String(err));
    }

    return req.session.save(() => res.redirect('/pages/permintaan.php'));
  }
);

// ==================== LAPORAN TERINTEGRASI ====================
adminRouter.get(['/pages/laporan', '/pages/laporan.php'], requireStaff, (req, res) => {
  const laporanProdi = store.prodi
    .map((p) => {
      const mhsInProdi = store.mahasiswa.filter((m) => m.id_prodi === p.id_prodi);
      const nimSet = new Set(mhsInProdi.map((m) => m.nim));
      const totalDosen = store.dosen.filter((d) => d.id_prodi === p.id_prodi).length;
      const totalSkripsi = store.skripsi.filter((s) => nimSet.has(s.nim)).length;
      const lulusan = store.data_kelulusan.filter((dk) => nimSet.has(dk.nim));
      const rataLamaStudi =
        lulusan.length > 0
          ? Number((lulusan.reduce((acc, l) => acc + l.lama_studi, 0) / lulusan.length).toFixed(2))
          : null;
      return {
        id_prodi: p.id_prodi,
        nama_prodi: p.nama_prodi,
        jenjang: p.jenjang,
        total_mahasiswa: mhsInProdi.length,
        total_dosen: totalDosen,
        total_skripsi: totalSkripsi,
        rata_lama_studi: rataLamaStudi,
      };
    })
    .sort((a, b) => b.total_mahasiswa - a.total_mahasiswa);

  const laporanSkripsi = store.skripsi
    .map((s) => {
      const m = store.mahasiswa.find((x) => x.nim === s.nim);
      const jumlahBimbingan = store.bimbingan.filter((b) => b.id_skripsi === s.id_skripsi).length;
      return {
        id_skripsi: s.id_skripsi,
        judul: s.judul,
        mahasiswa: m?.nama || s.nim,
        status: s.status,
        jumlah_bimbingan: jumlahBimbingan,
      };
    })
    .sort((a, b) => b.jumlah_bimbingan - a.jumlah_bimbingan || a.id_skripsi - b.id_skripsi)
    .slice(0, 12);

  const laporanDosen = store.dosen
    .map((d) => {
      const p = store.prodi.find((pr) => pr.id_prodi === d.id_prodi);
      const jmlBimb = new Set(store.dosen_pembimbing.filter((dp) => dp.nidn === d.nidn).map((dp) => dp.id_skripsi)).size;
      const jmlVal = store.penugasan_validator.filter((pv) => pv.nidn === d.nidn).length;
      const jmlPen = store.penelitian_dosen.filter((pd) => pd.nidn === d.nidn).length;
      return {
        nidn: d.nidn,
        nama: d.nama,
        nama_prodi: p?.nama_prodi || '-',
        jumlah_bimbingan_skripsi: jmlBimb,
        jumlah_tugas_validator: jmlVal,
        jumlah_penelitian: jmlPen,
      };
    })
    .sort((a, b) => b.jumlah_bimbingan_skripsi - a.jumlah_bimbingan_skripsi || a.nama.localeCompare(b.nama));

  const laporanInventaris = store.inventaris
    .map((i) => {
      const kb = store.kategori_barang.find((k) => k.id_kategori === i.id_kategori);
      const totalDipinjam = store.detail_peminjaman
        .filter((d) => d.id_barang === i.id_barang)
        .reduce((acc, d) => acc + d.jumlah_pinjam, 0);
      const totalKerusakan = store.laporan_kerusakan.filter((lk) => lk.id_barang === i.id_barang).length;
      return {
        kode_barang: i.kode_barang,
        nama_barang: i.nama_barang,
        nama_kategori: kb?.nama_kategori || '-',
        kondisi: i.kondisi,
        total_dipinjam: totalDipinjam,
        total_kerusakan: totalKerusakan,
      };
    })
    .sort((a, b) => b.total_dipinjam - a.total_dipinjam || a.nama_barang.localeCompare(b.nama_barang));

  const exportType = String(req.query.export || '');
  const datasets: Record<string, [string, Array<Record<string, unknown>>]> = {
    prodi: ['laporan_akademik_prodi.csv', laporanProdi],
    skripsi: ['laporan_rekap_bimbingan_skripsi.csv', laporanSkripsi],
    dosen: ['laporan_kinerja_dosen.csv', laporanDosen],
    inventaris: ['laporan_peminjaman_inventaris.csv', laporanInventaris],
  };

  if (exportType && datasets[exportType]) {
    const [filename, data] = datasets[exportType];
    const lines: string[] = [];
    if (data.length > 0) {
      const headers = Object.keys(data[0]);
      const escCsv = (val: unknown) => {
        const s = val === null || val === undefined ? '' : String(val);
        return /[",\r\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
      };
      lines.push(headers.map(escCsv).join(','));
      for (const row of data) {
        lines.push(headers.map((h) => escCsv(row[h])).join(','));
      }
    }
    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', `attachment; filename="${filename}"`);
    return res.send(lines.join('\r\n'));
  }

  res.render('pages/laporan', {
    pageTitle: 'Laporan Terintegrasi',
    activePage: 'laporan',
    breadcrumbs: [
      { label: 'Tata Kelola', url: null },
      { label: 'Laporan', url: null },
    ],
    laporanProdi,
    laporanSkripsi,
    laporanDosen,
    laporanInventaris,
  });
});

// ==================== LOG AKTIVITAS ====================
adminRouter.get(['/pages/aktivitas', '/pages/aktivitas.php'], requireAdmin, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterPeran = String(req.query.peran || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  let items = [...store.log_aktivitas];
  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter(
      (r) =>
        r.nama_aktor.toLowerCase().includes(ql) ||
        r.aktivitas.toLowerCase().includes(ql) ||
        (r.detail || '').toLowerCase().includes(ql)
    );
  }
  if (filterPeran !== '') items = items.filter((r) => r.peran_aktor === filterPeran);
  items.sort((a, b) => b.id_log - a.id_log);
  const pagination = paginateArray(items, page, 15);

  res.render('pages/aktivitas', {
    pageTitle: 'Log Aktivitas Sistem',
    activePage: 'aktivitas',
    breadcrumbs: [
      { label: 'Administrator', url: null },
      { label: 'Log Aktivitas', url: null },
    ],
    q,
    filterPeran,
    pagination,
    rows: pagination.rows,
  });
});

// ==================== PENGATURAN & MANAJEMEN PENGGUNA ====================
adminRouter.get(['/pages/pengaturan', '/pages/pengaturan.php'], requireLogin, (req, res) => {
  const user = currentUser(req)!;
  const isAdmin = isAdminUser(req);

  if (typeof req.query.switch_role === 'string') {
    const targetRole = req.query.switch_role;
    if (user.roles.includes(targetRole)) {
      user.active_role = targetRole;
      setFlash(req, 'info', `Peran aktif diubah ke ${targetRole}.`);
    }
    return req.session.save(() => res.redirect('/pages/pengaturan.php'));
  }

  const peranList = [...store.peran].sort((a, b) => a.id_peran - b.id_peran);
  const mahasiswaList = [...store.mahasiswa].sort((a, b) => a.nama.localeCompare(b.nama));
  const dosenList = [...store.dosen].sort((a, b) => a.nama.localeCompare(b.nama));

  const usersList = isAdmin
    ? store.pengguna
        .map((u) => {
          const aa = store.akun_auth.find((a) => a.id_pengguna === u.id_pengguna);
          const m = u.nim ? store.mahasiswa.find((x) => x.nim === u.nim) : undefined;
          const d = u.nidn ? store.dosen.find((x) => x.nidn === u.nidn) : undefined;
          const roleIds = store.pengguna_peran.filter((pp) => pp.id_pengguna === u.id_pengguna).map((pp) => pp.id_peran);
          const roles = store.peran
            .filter((pr) => roleIds.includes(pr.id_peran))
            .sort((a, b) => a.id_peran - b.id_peran);
          return {
            id_pengguna: u.id_pengguna,
            username: u.username,
            nim: u.nim,
            nidn: u.nidn,
            nama_lengkap: aa?.nama_tampilan || m?.nama || d?.nama || u.username,
            email: aa?.email || m?.email || d?.email || '-',
            is_active: aa ? aa.is_active : 1,
            email_verified_at: aa?.email_verified_at || null,
            daftar_peran: roles.map((r) => r.nama_peran).join(', '),
            role_ids: roles.map((r) => r.id_peran).join(','),
          };
        })
        .sort((a, b) => a.id_pengguna - b.id_pengguna)
    : [];

  res.render('pages/pengaturan', {
    pageTitle: isAdmin ? 'Pengaturan & Manajemen Pengguna' : 'Profil & Kata Sandi',
    activePage: 'pengaturan',
    breadcrumbs: [
      { label: isAdmin ? 'Administrator' : 'Akun', url: null },
      { label: isAdmin ? 'Pengaturan & Pengguna' : 'Profil Saya', url: null },
    ],
    isAdmin,
    uid: user.id_pengguna,
    peranList,
    mahasiswaList,
    dosenList,
    usersList,
    smtpCfg: store.smtpConfig,
    googleCfg: store.googleOAuthConfig,
    googleConfigured: Boolean(store.googleOAuthConfig.client_id && store.googleOAuthConfig.client_secret),
    currentRedirectUri: store.googleOAuthConfig.redirect_uri || absoluteAppUrl(req, 'google_callback.php'),
  });
});

adminRouter.post(['/pages/pengaturan', '/pages/pengaturan.php'], requireLogin, verifyCsrfMiddleware, (req, res) => {
  const user = currentUser(req)!;
  const uid = user.id_pengguna;
  const isAdmin = isAdminUser(req);
  const action = String(req.body.action || '');

  try {
    if (action === 'update_password') {
      const currPass = String(req.body.current_password || '');
      const newPass = String(req.body.new_password || '');
      const confirmPass = String(req.body.confirm_password || '');
      if (newPass.length < 6) throw new Error('Kata sandi baru minimal 6 karakter.');
      if (newPass !== confirmPass) throw new Error('Konfirmasi kata sandi tidak cocok.');

      const targetUser = store.pengguna.find((u) => u.id_pengguna === uid);
      if (!targetUser) throw new Error('Pengguna tidak ditemukan.');
      if (user.auth_provider === 'password' && targetUser.password) {
        if (!verifyPassword(currPass, targetUser.password)) {
          throw new Error('Kata sandi saat ini tidak sesuai.');
        }
      }
      targetUser.password = hashPassword(newPass);
      logActivity(req, uid, user.nama_lengkap, user.active_role, 'Ubah Password', 'Pengguna memperbarui kata sandi');
      setFlash(req, 'success', 'Kata sandi akun berhasil diperbarui.');
    } else if (action === 'save_google_oauth') {
      if (!isAdmin) throw new Error('Hanya Administrator yang berwenang.');
      store.googleOAuthConfig = {
        client_id: String(req.body.google_client_id || '').trim(),
        client_secret: String(req.body.google_client_secret || '').trim(),
        redirect_uri: String(req.body.google_redirect_uri || '').trim(),
      };
      logActivity(req, uid, user.nama_lengkap, user.active_role, 'Update Google OAuth', 'Konfigurasi Google Console diperbarui');
      setFlash(req, 'success', 'Konfigurasi Google Cloud OAuth berhasil disimpan.');
    } else if (action === 'save_smtp' || action === 'test_smtp') {
      if (!isAdmin) throw new Error('Hanya Administrator yang berwenang.');
      const encRaw = String(req.body.smtp_encryption || 'tls');
      const encryption: 'tls' | 'ssl' | 'none' =
        encRaw === 'ssl' || encRaw === 'none' ? encRaw : 'tls';
      store.smtpConfig = {
        enabled: Boolean(req.body.smtp_enabled),
        host: String(req.body.smtp_host || '').trim(),
        port: Number(req.body.smtp_port || 587),
        encryption,
        username: String(req.body.smtp_username || '').trim(),
        password: String(req.body.smtp_password || ''),
        from_email: String(req.body.smtp_from_email || '').trim(),
        from_name: String(req.body.smtp_from_name || 'SIPRODI Akademik').trim(),
        admin_notify_email: String(req.body.smtp_admin_email || '').trim(),
      };
      if (action === 'test_smtp') {
        const target = String(req.body.smtp_admin_email || user.email || '');
        setFlash(req, 'success', `Konfigurasi SMTP tersimpan & simulasi email uji siap dikirim ke ${target}.`);
      } else {
        setFlash(req, 'success', 'Konfigurasi SMTP Email berhasil disimpan.');
      }
    } else if (action === 'create_user') {
      if (!isAdmin) throw new Error('Hanya Administrator yang berwenang.');
      const username = String(req.body.username || '').trim();
      const namaTampilan = String(req.body.nama_tampilan || '').trim();
      const email = String(req.body.email || '').trim().toLowerCase();
      const password = String(req.body.password || '');
      const idPeran = Number(req.body.id_peran || 2);
      const nim = String(req.body.nim || '').trim() || null;
      const nidn = String(req.body.nidn || '').trim() || null;

      if (!username || !email || password.length < 6) {
        throw new Error('Username, email valid, dan kata sandi (min. 6 karakter) wajib diisi.');
      }
      if (!isValidEmail(email)) throw new Error('Format alamat email tidak valid.');
      if (store.pengguna.some((u) => u.username === username)) throw new Error('Username sudah terdaftar.');
      if (store.akun_auth.some((a) => a.email.toLowerCase() === email)) throw new Error('Email sudah dipakai oleh akun lain.');

      const newUid = nextId('pengguna');
      store.pengguna.push({ id_pengguna: newUid, username, password: hashPassword(password), nim, nidn });
      store.akun_auth.push({
        id_auth: nextId('akun_auth'),
        id_pengguna: newUid,
        email,
        nama_tampilan: namaTampilan || username,
        email_verified_at: nowSql(),
        verification_token: null,
        reset_token_hash: null,
        reset_expires_at: null,
        is_active: 1,
        last_login_at: null,
        created_at: nowSql(),
      });
      store.pengguna_peran.push({ id_pengguna_peran: nextId('pengguna_peran'), id_pengguna: newUid, id_peran: idPeran });
      logActivity(req, uid, user.nama_lengkap, user.active_role, 'Tambah Pengguna', `Username: ${username} (${email})`);
      setFlash(req, 'success', `Akun pengguna ${username} berhasil dibuat.`);
    } else if (action === 'edit_user') {
      if (!isAdmin) throw new Error('Hanya Administrator yang berwenang.');
      const targetUid = Number(req.body.id_pengguna || 0);
      const namaTampilan = String(req.body.nama_tampilan || '').trim();
      const email = String(req.body.email || '').trim().toLowerCase();
      const rawRoles = Array.isArray(req.body.roles) ? req.body.roles : req.body.roles ? [req.body.roles] : [];
      const roleIds = rawRoles.map((r: unknown) => Number(r)).filter((r: number) => r > 0);
      const newPass = String(req.body.new_password || '');

      if (targetUid <= 0 || !email || roleIds.length === 0) throw new Error('Email dan minimal satu role wajib diisi.');
      if (!isValidEmail(email)) throw new Error('Format email tidak valid.');
      if (store.akun_auth.some((a) => a.email.toLowerCase() === email && a.id_pengguna !== targetUid)) {
        throw new Error('Email sudah dipakai akun lain.');
      }

      const aa = store.akun_auth.find((a) => a.id_pengguna === targetUid);
      if (aa) {
        aa.email = email;
        aa.nama_tampilan = namaTampilan;
      } else {
        store.akun_auth.push({
          id_auth: nextId('akun_auth'),
          id_pengguna: targetUid,
          email,
          nama_tampilan: namaTampilan,
          email_verified_at: nowSql(),
          verification_token: null,
          reset_token_hash: null,
          reset_expires_at: null,
          is_active: 1,
          last_login_at: null,
          created_at: nowSql(),
        });
      }

      if (newPass !== '') {
        const targetUser = store.pengguna.find((u) => u.id_pengguna === targetUid);
        if (targetUser) targetUser.password = hashPassword(newPass);
      }

      for (let i = store.pengguna_peran.length - 1; i >= 0; i--) {
        if (store.pengguna_peran[i].id_pengguna === targetUid) store.pengguna_peran.splice(i, 1);
      }
      for (const rid of roleIds) {
        store.pengguna_peran.push({ id_pengguna_peran: nextId('pengguna_peran'), id_pengguna: targetUid, id_peran: rid });
      }
      logActivity(req, uid, user.nama_lengkap, user.active_role, 'Edit Pengguna & Role', `ID Pengguna #${targetUid}`);
      setFlash(req, 'success', 'Data pengguna dan hak akses berhasil diperbarui.');
    } else if (action === 'toggle_active') {
      if (!isAdmin) throw new Error('Hanya Administrator yang berwenang.');
      const targetUid = Number(req.body.id_pengguna || 0);
      if (targetUid === uid) throw new Error('Tidak dapat menonaktifkan akun yang sedang login.');
      const aa = store.akun_auth.find((a) => a.id_pengguna === targetUid);
      if (aa) aa.is_active = aa.is_active === 1 ? 0 : 1;
      logActivity(req, uid, user.nama_lengkap, user.active_role, 'Ubah Status Akun', `ID Pengguna #${targetUid}`);
      setFlash(req, 'success', 'Status aktif akun pengguna diperbarui.');
    } else if (action === 'delete_user') {
      if (!isAdmin) throw new Error('Hanya Administrator yang berwenang.');
      const targetUid = Number(req.body.id || 0);
      if (targetUid === uid) throw new Error('Tidak dapat menghapus akun yang sedang digunakan.');
      for (let i = store.pengguna_peran.length - 1; i >= 0; i--) {
        if (store.pengguna_peran[i].id_pengguna === targetUid) store.pengguna_peran.splice(i, 1);
      }
      for (let i = store.akun_auth.length - 1; i >= 0; i--) {
        if (store.akun_auth[i].id_pengguna === targetUid) store.akun_auth.splice(i, 1);
      }
      const idx = store.pengguna.findIndex((u) => u.id_pengguna === targetUid);
      if (idx >= 0) store.pengguna.splice(idx, 1);
      logActivity(req, uid, user.nama_lengkap, user.active_role, 'Hapus Pengguna', `ID Pengguna #${targetUid}`);
      setFlash(req, 'success', 'Akun pengguna berhasil dihapus.');
    }
  } catch (err) {
    setFlash(req, 'danger', err instanceof Error ? err.message : String(err));
  }

  return req.session.save(() => res.redirect('/pages/pengaturan.php'));
});

// ==================== PENCARIAN GLOBAL ====================
adminRouter.get(['/pages/search', '/pages/search.php'], requireLogin, (req, res) => {
  const q = String(req.query.q || '').trim();
  const ql = q.toLowerCase();

  const results = {
    mahasiswa: [] as Array<{ nim: string; nama: string; email: string | null; angkatan: number }>,
    dosen: [] as Array<{ nidn: string; nama: string; email: string | null }>,
    skripsi: [] as Array<{ id_skripsi: number; judul: string; status: string; mahasiswa: string }>,
    inventaris: [] as Array<{ id_barang: number; kode_barang: string; nama_barang: string; kondisi: string }>,
    kompetisi: [] as Array<{ id_kompetisi: number; nama_lomba: string; penyelenggara: string | null; tanggal_mulai: string | null }>,
    pengumuman: [] as Array<{ id_pengumuman: number; judul: string; tanggal_publikasi: string | null }>,
  };

  if (q !== '') {
    results.mahasiswa = store.mahasiswa
      .filter((m) => m.nim.toLowerCase().includes(ql) || m.nama.toLowerCase().includes(ql) || (m.email || '').toLowerCase().includes(ql))
      .slice(0, 8);

    results.dosen = store.dosen
      .filter((d) => d.nidn.toLowerCase().includes(ql) || d.nama.toLowerCase().includes(ql) || (d.email || '').toLowerCase().includes(ql))
      .slice(0, 8);

    results.skripsi = store.skripsi
      .map((s) => ({
        id_skripsi: s.id_skripsi,
        judul: s.judul,
        status: s.status,
        mahasiswa: store.mahasiswa.find((m) => m.nim === s.nim)?.nama || s.nim,
      }))
      .filter((s) => s.judul.toLowerCase().includes(ql) || s.mahasiswa.toLowerCase().includes(ql))
      .slice(0, 8);

    results.inventaris = store.inventaris
      .filter((i) => i.kode_barang.toLowerCase().includes(ql) || i.nama_barang.toLowerCase().includes(ql))
      .slice(0, 8);

    results.kompetisi = store.kompetisi
      .filter((k) => k.nama_lomba.toLowerCase().includes(ql) || (k.penyelenggara || '').toLowerCase().includes(ql))
      .slice(0, 8);

    results.pengumuman = store.pengumuman
      .filter((p) => p.judul.toLowerCase().includes(ql) || (p.isi || '').toLowerCase().includes(ql))
      .slice(0, 8);
  }

  const totalFound =
    results.mahasiswa.length +
    results.dosen.length +
    results.skripsi.length +
    results.inventaris.length +
    results.kompetisi.length +
    results.pengumuman.length;

  res.render('pages/search', {
    pageTitle: 'Pencarian Global',
    activePage: 'dashboard',
    breadcrumbs: [
      { label: 'Dashboard', url: appUrl('index.php') },
      { label: 'Pencarian', url: null },
    ],
    q,
    results,
    totalFound,
  });
});
