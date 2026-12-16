import crypto from 'node:crypto';
import bcrypt from 'bcryptjs';
import type { Request, Response, NextFunction } from 'express';
import { saveStore, store } from '../data/store.js';
import { logActivity, nowSql, setFlash, type FlashMessage } from '../utils/helpers.js';

export interface SessionUser {
  id_pengguna: number;
  username: string;
  nama_lengkap: string;
  email: string;
  nim: string | null;
  nidn: string | null;
  is_active: number;
  email_verified: boolean;
  roles: string[];
  active_role: string;
  auth_provider: 'password' | 'google';
}

declare module 'express-session' {
  interface SessionData {
    user?: SessionUser;
    csrf_token?: string;
    flash_messages?: FlashMessage[];
    pending_verify_url?: string;
    google_oauth_state?: string;
  }
}

export const REMEMBER_COOKIE_NAME = 'siprodi_remember';
const REMEMBER_SECRET = crypto
  .createHash('sha256')
  .update('siprodi|siprodi_auth_key_2026|' + (process.env.SESSION_SECRET || 'siprodi_node_secret'))
  .digest('hex');

export function isRequestHttps(req: Request): boolean {
  const xfProto = req.get('x-forwarded-proto');
  if (xfProto && xfProto.toLowerCase().includes('https')) return true;
  return req.secure;
}

export function currentUser(req: Request): SessionUser | null {
  return req.session?.user ?? null;
}

export function isLoggedIn(req: Request): boolean {
  return Boolean(req.session?.user?.id_pengguna);
}

export function userRoleNames(req: Request): string[] {
  return req.session?.user?.roles ?? [];
}

export function hasRole(req: Request, roles: string | string[]): boolean {
  const allowed = Array.isArray(roles) ? roles : [roles];
  const userRoles = userRoleNames(req);
  return allowed.some((r) => userRoles.includes(r));
}

export const EDITOR_ROLES = ['Administrator', 'Pengelola Prodi', 'Dosen'];

export function isAdminUser(req: Request): boolean {
  return hasRole(req, ['Administrator', 'Pengelola Prodi']);
}

export function isEditorUser(req: Request): boolean {
  return hasRole(req, EDITOR_ROLES);
}

export function isStaffUser(req: Request): boolean {
  return hasRole(req, ['Administrator', 'Pengelola Prodi', 'Dosen', 'Validator']);
}

export function fetchUserSessionPayload(idPengguna: number, authProvider: 'password' | 'google' = 'password'): SessionUser | null {
  const u = store.pengguna.find((x) => x.id_pengguna === idPengguna);
  if (!u) return null;

  const aa = store.akun_auth.find((x) => x.id_pengguna === u.id_pengguna);
  const mhs = u.nim ? store.mahasiswa.find((x) => x.nim === u.nim) : undefined;
  const dsn = u.nidn ? store.dosen.find((x) => x.nidn === u.nidn) : undefined;

  const namaLengkap = aa?.nama_tampilan || mhs?.nama || dsn?.nama || u.username;
  const email = aa?.email || mhs?.email || dsn?.email || `${u.username}@gmail.com`;
  const isActive = aa ? aa.is_active : 1;
  const emailVerified = Boolean(aa?.email_verified_at);

  const roleIds = store.pengguna_peran
    .filter((pp) => pp.id_pengguna === u.id_pengguna)
    .map((pp) => pp.id_peran);
  const roles = store.peran
    .filter((pr) => roleIds.includes(pr.id_peran))
    .sort((a, b) => a.id_peran - b.id_peran)
    .map((pr) => pr.nama_peran);

  const finalRoles = roles.length > 0 ? roles : ['Pengguna'];

  return {
    id_pengguna: u.id_pengguna,
    username: u.username,
    nama_lengkap: namaLengkap,
    email,
    nim: u.nim,
    nidn: u.nidn,
    is_active: isActive,
    email_verified: emailVerified,
    roles: finalRoles,
    active_role: finalRoles[0],
    auth_provider: authProvider,
  };
}

export function restoreRememberedUserMiddleware(req: Request, _res: Response, next: NextFunction): void {
  if (isLoggedIn(req)) {
    return next();
  }
  const raw = req.cookies?.[REMEMBER_COOKIE_NAME];
  if (typeof raw !== 'string' || !raw.includes('.')) {
    return next();
  }
  const [payloadB64, sig] = raw.split('.', 2);
  const expectedSig = crypto.createHmac('sha256', REMEMBER_SECRET).update(payloadB64).digest('hex');
  if (sig.length !== expectedSig.length || !crypto.timingSafeEqual(Buffer.from(expectedSig), Buffer.from(sig))) {
    return next();
  }
  try {
    const data = JSON.parse(Buffer.from(payloadB64, 'base64').toString('utf8'));
    if (!data || !data.uid || (data.exp || 0) < Math.floor(Date.now() / 1000)) {
      return next();
    }
    const payload = fetchUserSessionPayload(Number(data.uid));
    if (payload && payload.is_active === 1) {
      req.session.user = payload;
    }
  } catch {
    // Ignore malformed cookie
  }
  next();
}

export function requireLogin(req: Request, res: Response, next: NextFunction): void {
  if (!isLoggedIn(req)) {
    return res.redirect('/login.php');
  }
  next();
}

export function requireAdmin(req: Request, res: Response, next: NextFunction): void {
  if (!isLoggedIn(req)) {
    return res.redirect('/login.php');
  }
  if (!isAdminUser(req)) {
    setFlash(req, 'danger', 'Akses ditolak. Halaman ini khusus untuk Administrator / Pengelola Prodi.');
    return res.redirect('/index.php');
  }
  next();
}

export function requireStaff(req: Request, res: Response, next: NextFunction): void {
  if (!isLoggedIn(req)) {
    return res.redirect('/login.php');
  }
  if (!isStaffUser(req)) {
    setFlash(req, 'danger', 'Akses ditolak. Anda tidak memiliki kewenangan pada modul ini.');
    return res.redirect('/index.php');
  }
  next();
}

export function isJsonRequest(req: Request): boolean {
  return (
    req.originalUrl.startsWith('/api/') ||
    req.originalUrl.startsWith('/auth/firebase') ||
    req.is('application/json') === 'application/json' ||
    req.accepts(['html', 'json']) === 'json'
  );
}

export function requireEditor(req: Request, res: Response, next: NextFunction): void {
  if (!isLoggedIn(req)) {
    if (isJsonRequest(req)) {
      res.status(401).json({ ok: false, error: 'Sesi berakhir. Silakan masuk kembali.' });
      return;
    }
    return res.redirect('/login.php');
  }
  if (!isEditorUser(req)) {
    const msg = 'Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mengedit atau memproses status (Proses/Selesai).';
    if (isJsonRequest(req)) {
      res.status(403).json({ ok: false, error: msg });
      return;
    }
    setFlash(req, 'danger', msg);
    return res.redirect(req.get('referer') || '/index.php');
  }
  next();
}

export function verifyPassword(plain: string, stored: string): boolean {
  if (stored.startsWith('$2y$') || stored.startsWith('$2a$') || stored.startsWith('$2b$')) {
    const normalized = stored.startsWith('$2y$') ? '$2b$' + stored.slice(4) : stored;
    return bcrypt.compareSync(plain, normalized);
  }
  if (plain.length !== stored.length) return false;
  return crypto.timingSafeEqual(Buffer.from(plain), Buffer.from(stored));
}

export function hashPassword(plain: string): string {
  return bcrypt.hashSync(plain, 10);
}

export function attemptLogin(
  req: Request,
  res: Response,
  identifier: string,
  password: string,
  remember = false
): 'OK' | 'INVALID' | 'DISABLED' {
  const lowerId = identifier.toLowerCase();
  const user = store.pengguna.find((u) => {
    if (u.username === identifier) return true;
    const aa = store.akun_auth.find((a) => a.id_pengguna === u.id_pengguna);
    if (aa && aa.email.toLowerCase() === lowerId) return true;
    const m = u.nim ? store.mahasiswa.find((x) => x.nim === u.nim) : undefined;
    if (m && m.email && m.email.toLowerCase() === lowerId) return true;
    const d = u.nidn ? store.dosen.find((x) => x.nidn === u.nidn) : undefined;
    if (d && d.email && d.email.toLowerCase() === lowerId) return true;
    return false;
  });

  if (!user) return 'INVALID';

  const aa = store.akun_auth.find((a) => a.id_pengguna === user.id_pengguna);
  if (aa && aa.is_active !== 1) return 'DISABLED';

  if (!verifyPassword(password, user.password)) return 'INVALID';

  // Upgrade legacy plaintext password to bcrypt
  if (!user.password.startsWith('$2')) {
    user.password = hashPassword(password);
  }

  const payload = fetchUserSessionPayload(user.id_pengguna, 'password');
  if (!payload) return 'INVALID';

  if (aa) {
    aa.last_login_at = nowSql();
  }

  req.session.user = payload;
  logActivity(req, payload.id_pengguna, payload.nama_lengkap, payload.active_role, 'Login Sistem', 'Masuk menggunakan email/username');
  saveStore();

  const isHttps = isRequestHttps(req);
  if (remember) {
    const maxAgeMs = 7 * 86400 * 1000;
    const exp = Math.floor(Date.now() / 1000) + 7 * 86400;
    const b64 = Buffer.from(JSON.stringify({ uid: payload.id_pengguna, exp })).toString('base64');
    const sig = crypto.createHmac('sha256', REMEMBER_SECRET).update(b64).digest('hex');

    res.cookie(REMEMBER_COOKIE_NAME, `${b64}.${sig}`, {
      maxAge: maxAgeMs,
      path: '/',
      httpOnly: true,
      secure: isHttps,
      sameSite: isHttps ? 'none' : 'lax',
    });
    res.cookie('siprodi_last_username', payload.email, {
      maxAge: maxAgeMs,
      path: '/',
      secure: isHttps,
      sameSite: isHttps ? 'none' : 'lax',
    });
  } else {
    res.clearCookie(REMEMBER_COOKIE_NAME, { path: '/' });
  }

  return 'OK';
}

export function logoutUser(req: Request, res: Response): void {
  const u = currentUser(req);
  if (u) {
    logActivity(req, u.id_pengguna, u.nama_lengkap, u.active_role, 'Logout Sistem', 'Keluar dari sesi SIPRODI');
  }
  delete req.session.user;
  res.clearCookie(REMEMBER_COOKIE_NAME, { path: '/' });
}
