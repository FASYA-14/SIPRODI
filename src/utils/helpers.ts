import crypto from 'node:crypto';
import type { Request, Response, NextFunction } from 'express';
import { store, nextId } from '../data/store.js';
import type { SessionUser } from '../middleware/auth.js';

export function appUrl(path = ''): string {
  const clean = path.replace(/^\/+/, '');
  return clean === '' ? '/' : `/${clean}`;
}

export function absoluteAppUrl(req: Request, path = ''): string {
  const protoHeader = req.get('x-forwarded-proto');
  const proto = protoHeader ? protoHeader.split(',')[0].trim() : req.protocol || 'http';
  const host = req.get('host') || `localhost:${process.env.PORT || 3000}`;
  return `${proto}://${host}${appUrl(path)}`;
}

export function e(value: unknown): string {
  if (value === null || value === undefined) return '';
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

export function mbStrimwidth(str: string | null | undefined, start: number, width: number, trimMarker = '...'): string {
  const s = String(str ?? '');
  if (s.length <= start + width) {
    return s.slice(start);
  }
  const sliceLen = Math.max(0, width - trimMarker.length);
  return s.slice(start, start + sliceLen) + trimMarker;
}

function crc32(str: string): number {
  let crc = 0 ^ -1;
  for (let i = 0; i < str.length; i++) {
    let c = str.charCodeAt(i);
    for (let k = 0; k < 8; k++) {
      crc = (crc >>> 1) ^ ((crc ^ c) & 1 ? 0xedb88320 : 0);
      c >>>= 1;
    }
  }
  return (crc ^ -1) >>> 0;
}

export function userAvatar(name: string, subtitle?: string | null): string {
  const clean = (name || '').trim() || 'SP';
  const parts = clean.split(/\s+/);
  const first = parts[0] || 'S';
  const second = parts[1] || parts[0] || 'P';
  const initials = (first.slice(0, 1) + second.slice(0, 1)).toUpperCase();
  const palettes: Array<[string, string]> = [
    ['#EEF4FD', '#244B9B'],
    ['#ECFDF3', '#15803D'],
    ['#EFF6FF', '#1D4ED8'],
    ['#FFFBEB', '#B45309'],
    ['#F1F5F9', '#101C3A'],
  ];
  const idx = crc32(clean) % palettes.length;
  const [bg, fg] = palettes[idx];

  let html = '<div class="d-flex align-items-center gap-2">';
  html += `<span class="table-avatar" style="background:${bg};color:${fg};">${e(initials)}</span>`;
  html += '<div class="min-w-0">';
  html += `<div class="cell-primary text-truncate">${e(clean)}</div>`;
  if (subtitle !== undefined && subtitle !== null && subtitle !== '') {
    html += `<div class="cell-secondary text-truncate">${e(subtitle)}</div>`;
  }
  html += '</div></div>';
  return html;
}

export function nowSql(): string {
  const d = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

export function todaySql(): string {
  return nowSql().slice(0, 10);
}

export function formatTanggal(dateStr: string | null | undefined, withTime = false): string {
  if (!dateStr) return '-';
  const bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const normalized = String(dateStr).trim().replace(' ', 'T');
  const dt = new Date(normalized);
  if (Number.isNaN(dt.getTime())) {
    return e(dateStr);
  }
  const d = String(dt.getDate()).padStart(2, '0');
  const m = bulan[dt.getMonth() + 1] || 'Jan';
  const y = dt.getFullYear();
  let formatted = `${d} ${m} ${y}`;
  if (withTime) {
    const hh = String(dt.getHours()).padStart(2, '0');
    const mm = String(dt.getMinutes()).padStart(2, '0');
    formatted += ` · ${hh}:${mm}`;
  }
  return formatted;
}

export function statusBadge(status: string | null | undefined): string {
  const clean = String(status ?? '').trim();
  if (clean === '') {
    return '<span class="siprodi-badge badge-neutral"><span class="badge-dot"></span>-</span>';
  }
  const map: Record<string, string> = {
    Selesai: 'badge-success',
    Disetujui: 'badge-success',
    Layak: 'badge-success',
    Baik: 'badge-success',
    Dikembalikan: 'badge-success',
    Menang: 'badge-success',
    'Sudah Diperbaiki': 'badge-success',
    Aktif: 'badge-success',
    Terverifikasi: 'badge-success',

    Berjalan: 'badge-info',
    Diproses: 'badge-info',
    Proses: 'badge-info',
    'Sedang Ditinjau': 'badge-info',

    Diajukan: 'badge-warning',
    Menunggu: 'badge-warning',
    'Menunggu Persetujuan': 'badge-warning',
    'Memerlukan Perbaikan': 'badge-warning',
    Baru: 'badge-warning',
    Revisi: 'badge-warning',
    'Perlu Perbaikan': 'badge-warning',
    Belum: 'badge-warning',
    'Menunggu Perbaikan': 'badge-warning',

    Ditolak: 'badge-danger',
    'Tidak Layak': 'badge-danger',
    Rusak: 'badge-danger',
    Nonaktif: 'badge-danger',
  };
  const cls = map[clean] || 'badge-neutral';
  return `<span class="siprodi-badge ${cls}"><span class="badge-dot"></span>${e(clean)}</span>`;
}

export interface PaginationResult<T> {
  rows: T[];
  total: number;
  page: number;
  per_page: number;
  total_pages: number;
  from: number;
  to: number;
}

export function paginateArray<T>(items: T[], page = 1, perPage = 10): PaginationResult<T> {
  const total = items.length;
  const totalPages = Math.max(1, Math.ceil(total / perPage));
  const safePage = Math.min(Math.max(1, page), totalPages);
  const offset = (safePage - 1) * perPage;
  const rows = items.slice(offset, offset + perPage);
  return {
    rows,
    total,
    page: safePage,
    per_page: perPage,
    total_pages: totalPages,
    from: total > 0 ? offset + 1 : 0,
    to: Math.min(total, offset + rows.length),
  };
}

export function renderPagination<T>(meta: PaginationResult<T>, queryParams: Record<string, string | number | undefined> = {}): string {
  if (!meta.total) return '';
  const page = meta.page;
  const totalPages = meta.total_pages;

  const buildUrl = (p: number): string => {
    const qs = new URLSearchParams();
    for (const [k, v] of Object.entries(queryParams)) {
      if (k !== 'page' && v !== undefined && v !== null && String(v) !== '' && String(v) !== '0') {
        qs.set(k, String(v));
      } else if (k !== 'page' && (k === 'tab' || k === 'q' || k === 'status') && v !== undefined && v !== null && String(v) !== '') {
        qs.set(k, String(v));
      }
    }
    qs.set('page', String(p));
    return `?${qs.toString()}`;
  };

  let html = '<div class="table-pagination">';
  html += `<div class="pagination-info">Menampilkan <strong>${meta.from}–${meta.to}</strong> dari <strong>${meta.total}</strong> data</div>`;

  if (totalPages > 1) {
    html += '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
    const prevDisabled = page <= 1 ? ' disabled' : '';
    html += `<li class="page-item${prevDisabled}"><a class="page-link" href="${page > 1 ? e(buildUrl(page - 1)) : '#'}">&lsaquo;</a></li>`;

    const start = Math.max(1, page - 2);
    const end = Math.min(totalPages, page + 2);
    for (let i = start; i <= end; i++) {
      const active = i === page ? ' active' : '';
      html += `<li class="page-item${active}"><a class="page-link" href="${e(buildUrl(i))}">${i}</a></li>`;
    }

    const nextDisabled = page >= totalPages ? ' disabled' : '';
    html += `<li class="page-item${nextDisabled}"><a class="page-link" href="${page < totalPages ? e(buildUrl(page + 1)) : '#'}">&rsaquo;</a></li>`;
    html += '</ul></nav>';
  }
  html += '</div>';
  return html;
}

export function csrfToken(req: Request): string {
  if (!req.session.csrf_token) {
    req.session.csrf_token = crypto.randomBytes(32).toString('hex');
  }
  return req.session.csrf_token;
}

export function csrfField(req: Request): string {
  return `<input type="hidden" name="csrf_token" value="${e(csrfToken(req))}">`;
}

export function verifyCsrfMiddleware(req: Request, res: Response, next: NextFunction): void {
  if (req.method !== 'POST') {
    return next();
  }
  const headerToken = req.get('x-csrf-token') || '';
  const bodyToken = String((req.body && req.body.csrf_token) || '');
  const token = headerToken || bodyToken;
  const sessionToken = req.session.csrf_token || '';
  const expectsJson =
    req.originalUrl.startsWith('/api/') ||
    req.originalUrl.startsWith('/auth/firebase') ||
    req.is('application/json') === 'application/json';

  if (!token || !sessionToken || token.length !== sessionToken.length) {
    if (expectsJson) {
      res.status(403).json({ ok: false, error: 'Token keamanan formulir tidak valid atau sesi kedaluwarsa. Muat ulang halaman.' });
      return;
    }
    setFlash(req, 'danger', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
    return res.redirect(req.get('referer') || '/index.php');
  }
  const valid = crypto.timingSafeEqual(Buffer.from(sessionToken), Buffer.from(token));
  if (!valid) {
    if (expectsJson) {
      res.status(403).json({ ok: false, error: 'Token keamanan formulir tidak valid atau sesi kedaluwarsa. Muat ulang halaman.' });
      return;
    }
    setFlash(req, 'danger', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
    return res.redirect(req.get('referer') || '/index.php');
  }
  next();
}

export interface FlashMessage {
  type: 'success' | 'warning' | 'danger' | 'info';
  message: string;
}

export function setFlash(req: Request, type: FlashMessage['type'], message: string): void {
  if (!Array.isArray(req.session.flash_messages)) {
    req.session.flash_messages = [];
  }
  req.session.flash_messages.push({ type, message });
}

export function pullFlashes(req: Request): FlashMessage[] {
  const msgs = Array.isArray(req.session.flash_messages) ? [...req.session.flash_messages] : [];
  req.session.flash_messages = [];
  return msgs;
}

export function logActivity(
  req: Request | null,
  userId: number | null,
  namaAktor: string,
  peranAktor: string,
  aktivitas: string,
  detail: string | null = null
): void {
  const ip = req ? req.ip || '127.0.0.1' : '127.0.0.1';
  store.log_aktivitas.push({
    id_log: nextId('log_aktivitas'),
    id_pengguna: userId,
    nama_aktor: namaAktor,
    peran_aktor: peranAktor,
    aktivitas,
    detail,
    ip_address: ip,
    created_at: nowSql(),
  });
}

export function pushNotification(
  targetUserId: number | null,
  targetRole: string | null,
  judul: string,
  pesan: string,
  tautan: string,
  tone: 'info' | 'warning' | 'success' | 'danger' = 'info'
): void {
  store.notifikasi_sistem.push({
    id_notifikasi: nextId('notifikasi_sistem'),
    id_pengguna_tujuan: targetUserId,
    target_role: targetRole,
    judul,
    pesan,
    tautan,
    tone,
    is_read: 0,
    created_at: nowSql(),
  });
}

export interface NotificationItem {
  id: string;
  notif_id?: number;
  title: string;
  desc: string;
  url: string;
  tone: string;
  time?: string;
}

export function getNotifications(user: SessionUser | null): NotificationItem[] {
  const items: NotificationItem[] = [];
  const uid = Number(user?.id_pengguna ?? 0);
  const roles = user?.roles ?? [];
  const isAdmin = roles.includes('Administrator') || roles.includes('Pengelola Prodi');
  const isDosen = roles.includes('Dosen');
  const isEditor = isAdmin || isDosen;

  const systemNotifs = store.notifikasi_sistem
    .filter((n) => {
      if (n.is_read !== 0) return false;
      if (isAdmin) {
        return n.target_role === 'Administrator' || n.target_role === 'Pengelola Prodi' || n.target_role === 'Dosen' || n.id_pengguna_tujuan === uid;
      }
      if (isDosen) {
        return n.target_role === 'Dosen' || n.target_role === 'Administrator' || n.id_pengguna_tujuan === uid;
      }
      return n.id_pengguna_tujuan === uid;
    })
    .sort((a, b) => b.id_notifikasi - a.id_notifikasi)
    .slice(0, 8);

  for (const row of systemNotifs) {
    items.push({
      id: `ns_${row.id_notifikasi}`,
      notif_id: row.id_notifikasi,
      title: row.judul,
      desc: row.pesan,
      url: appUrl(row.tautan),
      tone: row.tone || 'info',
      time: row.created_at,
    });
  }

  if (isEditor) {
    const bookings = store.booking_bimbingan
      .filter((b) => b.status_booking === 'Menunggu' && (isAdmin || !user?.nidn || b.nidn === user.nidn))
      .sort((a, b) => a.waktu_booking.localeCompare(b.waktu_booking))
      .slice(0, 3);

    for (const b of bookings) {
      const sk = store.skripsi.find((s) => s.id_skripsi === b.id_skripsi);
      const mhs = sk ? store.mahasiswa.find((m) => m.nim === sk.nim) : undefined;
      items.push({
        id: `book_${b.id_booking}`,
        title: 'Booking Bimbingan Menunggu',
        desc: `${mhs?.nama || 'Mahasiswa'} · ${formatTanggal(b.waktu_booking, true)}`,
        url: appUrl('pages/skripsi.php?tab=booking'),
        tone: 'info',
      });
    }
  }

  if (isAdmin) {
    const repairedIds = new Set(store.perbaikan.map((p) => p.id_laporan));
    const rusak = store.laporan_kerusakan
      .filter((lk) => !repairedIds.has(lk.id_laporan))
      .sort((a, b) => b.tanggal_laporan.localeCompare(a.tanggal_laporan))
      .slice(0, 2);

    for (const r of rusak) {
      const barang = store.inventaris.find((i) => i.id_barang === r.id_barang);
      items.push({
        id: `rusak_${r.id_laporan}`,
        title: 'Kerusakan Belum Ditangani',
        desc: `${barang?.nama_barang || 'Barang'} perlu perbaikan`,
        url: appUrl('pages/inventaris.php?tab=kerusakan'),
        tone: 'danger',
      });
    }
  }

  return items;
}

export function isValidEmail(email: string): boolean {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

export function resolveMahasiswaInput(opts: {
  nim?: unknown;
  nama?: unknown;
  defaultNama?: string | null;
  defaultEmail?: string | null;
}): { nim: string; nama: string } {
  const nimRaw = String(opts.nim ?? '').trim();
  const namaRaw = String(opts.nama ?? '').trim();
  const byNim = nimRaw !== '' && nimRaw !== '-' ? store.mahasiswa.find((m) => m.nim === nimRaw) : undefined;
  const byNama =
    !byNim && namaRaw !== ''
      ? store.mahasiswa.find((m) => m.nama.toLowerCase() === namaRaw.toLowerCase())
      : undefined;

  const finalNama = namaRaw || byNim?.nama || byNama?.nama || String(opts.defaultNama ?? '').trim();
  const finalNim = nimRaw && nimRaw !== '-' ? nimRaw : byNama?.nim || (finalNama ? '-' : '');

  if (finalNim !== '' && finalNim !== '-' && !byNim && finalNama !== '') {
    store.mahasiswa.push({
      nim: finalNim,
      id_prodi: store.prodi[0]?.id_prodi || 1,
      nama: finalNama,
      email: opts.defaultEmail || null,
      angkatan: new Date().getFullYear(),
    });
  }

  return {
    nim: finalNim,
    nama: finalNama || finalNim,
  };
}
