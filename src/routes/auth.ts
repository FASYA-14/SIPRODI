import crypto from 'node:crypto';
import { Router } from 'express';
import { nextId, saveStore, store } from '../data/store.js';
import {
  attemptLogin,
  currentUser,
  fetchUserSessionPayload,
  hashPassword,
  isLoggedIn,
  logoutUser,
} from '../middleware/auth.js';
import {
  absoluteAppUrl,
  isValidEmail,
  logActivity,
  nowSql,
  pullFlashes,
  pushNotification,
  setFlash,
  verifyCsrfMiddleware,
} from '../utils/helpers.js';
import { getFirebaseConfig, verifyFirebaseIdToken } from '../utils/firebase.js';

export const authRouter = Router();

function isGoogleConfigured(): boolean {
  return Boolean(getFirebaseConfig()) || Boolean(store.googleOAuthConfig.client_id && store.googleOAuthConfig.client_secret);
}

function getGoogleRedirectUri(req: Parameters<typeof absoluteAppUrl>[0]): string {
  return store.googleOAuthConfig.redirect_uri || absoluteAppUrl(req, 'google_callback.php');
}

function makeUniqueUsername(email: string): string {
  const local = email.split('@')[0] || 'pengguna';
  const clean = local.replace(/[^a-zA-Z0-9_]/g, '_').replace(/^_+|_+$/g, '').slice(0, 22) || 'user';
  let candidate = clean.toLowerCase();
  let suffix = 1;
  while (store.pengguna.some((u) => u.username.toLowerCase() === candidate)) {
    candidate = `${clean.toLowerCase()}${suffix}`;
    suffix += 1;
  }
  return candidate;
}

authRouter.get(['/login', '/login.php'], (req, res) => {
  if (isLoggedIn(req)) {
    return res.redirect('/index.php');
  }
  const rememberedIdentifier = String(req.cookies?.siprodi_last_username || '');
  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));
  res.render('login', {
    errorMsg: null,
    rememberedIdentifier,
    googleConfigured: isGoogleConfigured(),
    firebaseReady: Boolean(getFirebaseConfig()),
    showGoogleSetup: req.query.google_setup !== undefined,
    redirectUri: getGoogleRedirectUri(req),
    prodiList,
    currentYear: new Date().getFullYear(),
    flashes: pullFlashes(req),
  });
});

authRouter.post(['/login', '/login.php'], verifyCsrfMiddleware, (req, res) => {
  if (isLoggedIn(req)) {
    return res.redirect('/index.php');
  }
  const identifier = String(req.body.username || '').trim();
  const password = String(req.body.password || '');
  const remember = Boolean(req.body.remember_me);

  let errorMsg: string | null = null;
  if (!identifier || !password) {
    errorMsg = 'Email atau username dan kata sandi wajib diisi.';
  } else {
    const result = attemptLogin(req, res, identifier, password, remember);
    if (result === 'OK') {
      setFlash(req, 'success', 'Selamat datang kembali di SIPRODI.');
      return req.session.save(() => res.redirect('/index.php'));
    }
    if (result === 'DISABLED') {
      errorMsg = 'Akun Anda sedang dinonaktifkan. Hubungi Administrator program studi.';
    } else {
      errorMsg = 'Email/username atau kata sandi tidak sesuai.';
    }
  }

  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));
  res.render('login', {
    errorMsg,
    rememberedIdentifier: identifier,
    googleConfigured: isGoogleConfigured(),
    firebaseReady: Boolean(getFirebaseConfig()),
    showGoogleSetup: false,
    redirectUri: getGoogleRedirectUri(req),
    prodiList,
    currentYear: new Date().getFullYear(),
    flashes: pullFlashes(req),
  });
});

authRouter.post('/auth/firebase', verifyCsrfMiddleware, async (req, res) => {
  try {
    const idToken = String(req.body.idToken || '');
    const mode = String(req.body.mode || 'login');
    const fbUser = await verifyFirebaseIdToken(idToken);

    const lowerEmail = fbUser.email.toLowerCase();

    // Locate existing user by firebase_uid or email across akun_auth / mahasiswa / dosen
    let existingAuth = store.akun_auth.find(
      (a) => a.firebase_uid === fbUser.uid || a.email.toLowerCase() === lowerEmail
    );
    let existingUser = existingAuth
      ? store.pengguna.find((u) => u.id_pengguna === existingAuth!.id_pengguna)
      : undefined;

    if (!existingUser) {
      const mhsMatch = store.mahasiswa.find((m) => (m.email || '').toLowerCase() === lowerEmail);
      const dsnMatch = store.dosen.find((d) => (d.email || '').toLowerCase() === lowerEmail);
      if (mhsMatch) {
        existingUser = store.pengguna.find((u) => u.nim === mhsMatch.nim);
      } else if (dsnMatch) {
        existingUser = store.pengguna.find((u) => u.nidn === dsnMatch.nidn);
      }
      if (existingUser) {
        existingAuth = store.akun_auth.find((a) => a.id_pengguna === existingUser!.id_pengguna);
      }
    }

    if (existingUser) {
      if (existingAuth && existingAuth.is_active !== 1) {
        return res.status(403).json({
          ok: false,
          error: 'Akun Anda sedang dinonaktifkan. Hubungi Administrator program studi.',
        });
      }

      const ts = nowSql();
      if (existingAuth) {
        existingAuth.firebase_uid = fbUser.uid;
        existingAuth.auth_provider = 'google';
        existingAuth.last_login_at = ts;
        if (!existingAuth.email_verified_at) {
          existingAuth.email_verified_at = ts;
          existingAuth.verification_token = null;
        }
        if (!existingAuth.nama_tampilan && fbUser.displayName) {
          existingAuth.nama_tampilan = fbUser.displayName;
        }
      } else {
        store.akun_auth.push({
          id_auth: nextId('akun_auth'),
          id_pengguna: existingUser.id_pengguna,
          email: lowerEmail,
          nama_tampilan: fbUser.displayName,
          email_verified_at: ts,
          verification_token: null,
          reset_token_hash: null,
          reset_expires_at: null,
          is_active: 1,
          last_login_at: ts,
          created_at: ts,
          firebase_uid: fbUser.uid,
          auth_provider: 'google',
        });
      }

      const payload = fetchUserSessionPayload(existingUser.id_pengguna, 'google');
      if (!payload) {
        return res.status(500).json({ ok: false, error: 'Gagal memuat sesi pengguna.' });
      }
      req.session.user = payload;
      delete req.session.pending_verify_url;
      logActivity(req, payload.id_pengguna, payload.nama_lengkap, payload.active_role, 'Login Google', `Email: ${lowerEmail}`);
      saveStore();
      setFlash(req, 'success', `Selamat datang, ${payload.nama_lengkap} (Masuk via Google).`);

      return req.session.save(() =>
        res.json({
          ok: true,
          redirect: '/index.php',
          user: payload,
          firebaseUid: fbUser.uid,
        })
      );
    }

    // New user via Google: register as Mahasiswa by default (never Administrator)
    const nama = String(req.body.nama || fbUser.displayName || lowerEmail.split('@')[0]).trim();
    const requestedRole = String(req.body.role_type || 'mahasiswa').toLowerCase();
    const roleType = mode === 'register' && requestedRole === 'dosen' ? 'dosen' : 'mahasiswa';
    const nomorInduk = String(req.body.nomor_induk || '').trim();
    const idProdi = Math.max(1, Number(req.body.id_prodi || 1));
    const angkatan = Number(req.body.angkatan || new Date().getFullYear());

    let nimRef: string | null = null;
    let nidnRef: string | null = null;
    let roleId = 2; // Mahasiswa default
    let roleLabel = 'Mahasiswa';

    if (roleType === 'dosen') {
      roleId = 3;
      roleLabel = 'Dosen';
      if (nomorInduk !== '') {
        const existingD = store.dosen.find((d) => d.nidn === nomorInduk);
        if (existingD) {
          nidnRef = existingD.nidn;
        } else {
          store.dosen.push({ nidn: nomorInduk, id_prodi: idProdi, nama, email: lowerEmail });
          nidnRef = nomorInduk;
        }
      }
    } else if (nomorInduk !== '') {
      const existingM = store.mahasiswa.find((m) => m.nim === nomorInduk);
      if (existingM) {
        nimRef = existingM.nim;
      } else {
        store.mahasiswa.push({ nim: nomorInduk, id_prodi: idProdi, nama, email: lowerEmail, angkatan });
        nimRef = nomorInduk;
      }
    }

    const newUid = nextId('pengguna');
    const username = makeUniqueUsername(lowerEmail);
    const ts = nowSql();

    store.pengguna.push({
      id_pengguna: newUid,
      username,
      password: hashPassword(crypto.randomBytes(24).toString('hex')),
      nim: nimRef,
      nidn: nidnRef,
    });

    store.akun_auth.push({
      id_auth: nextId('akun_auth'),
      id_pengguna: newUid,
      email: lowerEmail,
      nama_tampilan: nama,
      email_verified_at: ts,
      verification_token: null,
      reset_token_hash: null,
      reset_expires_at: null,
      is_active: 1,
      last_login_at: ts,
      created_at: ts,
      firebase_uid: fbUser.uid,
      auth_provider: 'google',
    });

    store.pengguna_peran.push({
      id_pengguna_peran: nextId('pengguna_peran'),
      id_pengguna: newUid,
      id_peran: roleId,
    });

    pushNotification(
      null,
      'Administrator',
      'Pendaftaran Google Baru',
      `${nama} (${lowerEmail}) mendaftar via Google sebagai ${roleLabel}.`,
      'pages/pengaturan.php',
      'info'
    );
    logActivity(req, newUid, nama, roleLabel, 'Registrasi Google', `Email: ${lowerEmail}`);
    saveStore();

    const payload = fetchUserSessionPayload(newUid, 'google');
    if (payload) {
      req.session.user = payload;
    }
    setFlash(req, 'success', `Akun Google (${lowerEmail}) berhasil didaftarkan sebagai ${roleLabel}.`);

    return req.session.save(() =>
      res.json({
        ok: true,
        redirect: '/index.php',
        user: payload,
        firebaseUid: fbUser.uid,
      })
    );
  } catch (err) {
    return res.status(400).json({
      ok: false,
      error: err instanceof Error ? err.message : 'Autentikasi Google gagal.',
    });
  }
});

authRouter.get(['/register', '/register.php'], (req, res) => {
  if (isLoggedIn(req)) {
    return res.redirect('/index.php');
  }
  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));
  res.render('register', {
    errorMsg: null,
    prodiList,
    currentYear: new Date().getFullYear(),
    firebaseReady: Boolean(getFirebaseConfig()),
  });
});

authRouter.post(['/register', '/register.php'], verifyCsrfMiddleware, (req, res) => {
  if (isLoggedIn(req)) {
    return res.redirect('/index.php');
  }

  const nama = String(req.body.nama || '').trim();
  const email = String(req.body.email || '').trim().toLowerCase();
  const username = String(req.body.username || '').trim();
  const password = String(req.body.password || '');
  const roleType = String(req.body.role_type || 'mahasiswa');
  const nomorInduk = String(req.body.nomor_induk || '').trim();
  const idProdi = Number(req.body.id_prodi || 1);
  const angkatan = Number(req.body.angkatan || new Date().getFullYear());

  let errorMsg: string | null = null;
  try {
    if (!nama || !email || !username || password.length < 6) {
      throw new Error('Nama, email, username wajib diisi dan kata sandi minimal 6 karakter.');
    }
    if (!isValidEmail(email)) {
      throw new Error('Format alamat email tidak valid.');
    }
    if (store.pengguna.some((u) => u.username === username)) {
      throw new Error('Username sudah terdaftar. Gunakan username lain.');
    }
    const emailUsed =
      store.akun_auth.some((a) => a.email.toLowerCase() === email) ||
      store.mahasiswa.some((m) => (m.email || '').toLowerCase() === email) ||
      store.dosen.some((d) => (d.email || '').toLowerCase() === email);
    if (emailUsed) {
      throw new Error('Alamat email sudah digunakan oleh akun lain.');
    }

    let nimRef: string | null = null;
    let nidnRef: string | null = null;
    let roleId = 2;

    if (roleType === 'dosen') {
      roleId = 3;
      if (nomorInduk !== '') {
        const existingD = store.dosen.find((d) => d.nidn === nomorInduk);
        if (existingD) {
          nidnRef = existingD.nidn;
        } else {
          store.dosen.push({ nidn: nomorInduk, id_prodi: idProdi, nama, email });
          nidnRef = nomorInduk;
        }
      }
    } else if (nomorInduk !== '') {
      const existingM = store.mahasiswa.find((m) => m.nim === nomorInduk);
      if (existingM) {
        nimRef = existingM.nim;
      } else {
        store.mahasiswa.push({ nim: nomorInduk, id_prodi: idProdi, nama, email, angkatan });
        nimRef = nomorInduk;
      }
    }

    const newUid = nextId('pengguna');
    store.pengguna.push({
      id_pengguna: newUid,
      username,
      password: hashPassword(password),
      nim: nimRef,
      nidn: nidnRef,
    });

    const verifyToken = crypto.randomBytes(24).toString('hex');
    store.akun_auth.push({
      id_auth: nextId('akun_auth'),
      id_pengguna: newUid,
      email,
      nama_tampilan: nama,
      email_verified_at: null,
      verification_token: verifyToken,
      reset_token_hash: null,
      reset_expires_at: null,
      is_active: 1,
      last_login_at: nowSql(),
      created_at: nowSql(),
    });

    store.pengguna_peran.push({
      id_pengguna_peran: nextId('pengguna_peran'),
      id_pengguna: newUid,
      id_peran: roleId,
    });

    const roleLabel = roleType === 'dosen' ? 'Dosen' : 'Mahasiswa';
    pushNotification(
      null,
      'Administrator',
      'Pendaftaran Akun Baru',
      `${nama} (${email}) mendaftar sebagai ${roleLabel}.`,
      'pages/pengaturan.php',
      'info'
    );
    logActivity(req, newUid, nama, roleLabel, 'Registrasi Akun', `Email: ${email}`);

    const verifyUrl = absoluteAppUrl(req, `verify_email.php?token=${encodeURIComponent(verifyToken)}`);
    const payload = fetchUserSessionPayload(newUid);
    if (payload) {
      req.session.user = payload;
    }
    req.session.pending_verify_url = verifyUrl;
    setFlash(req, 'success', 'Akun berhasil dibuat! Verifikasi email tersedia di dashboard profil Anda.');
    return req.session.save(() => res.redirect('/index.php'));
  } catch (err) {
    errorMsg = err instanceof Error ? err.message : 'Registrasi gagal.';
  }

  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));
  res.render('register', {
    errorMsg,
    prodiList,
    currentYear: new Date().getFullYear(),
    firebaseReady: Boolean(getFirebaseConfig()),
  });
});

authRouter.get(['/forgot_password', '/forgot_password.php'], (_req, res) => {
  res.render('forgot_password', {
    errorMsg: null,
    statusMessage: null,
    devResetLink: null,
  });
});

authRouter.post(['/forgot_password', '/forgot_password.php'], verifyCsrfMiddleware, (req, res) => {
  const email = String(req.body.email || '').trim().toLowerCase();
  let errorMsg: string | null = null;
  let statusMessage: string | null = null;
  let devResetLink: string | null = null;

  if (!email || !isValidEmail(email)) {
    errorMsg = 'Masukkan alamat email yang valid.';
  } else {
    const aa = store.akun_auth.find((a) => a.email.toLowerCase() === email);
    if (aa) {
      const rawToken = crypto.randomBytes(32).toString('hex');
      const tokenHash = crypto.createHash('sha256').update(rawToken).digest('hex');
      aa.reset_token_hash = tokenHash;
      const expDate = new Date(Date.now() + 3600 * 1000);
      aa.reset_expires_at = expDate.toISOString();

      const resetUrl = absoluteAppUrl(req, `reset_password.php?token=${encodeURIComponent(rawToken)}`);
      logActivity(req, aa.id_pengguna, aa.nama_tampilan || aa.email, 'Pengguna', 'Permintaan Reset Password', 'Meminta tautan reset sandi via email');
      devResetLink = resetUrl;
    }
    statusMessage = 'Jika email terdaftar di SIPRODI, tautan pengaturan ulang kata sandi telah diproses.';
  }

  res.render('forgot_password', { errorMsg, statusMessage, devResetLink });
});

authRouter.get(['/reset_password', '/reset_password.php'], (req, res) => {
  const token = String(req.query.token || '').trim();
  const tokenHash = token ? crypto.createHash('sha256').update(token).digest('hex') : '';
  const aa = tokenHash
    ? store.akun_auth.find(
        (a) => a.reset_token_hash === tokenHash && a.reset_expires_at && new Date(a.reset_expires_at).getTime() > Date.now()
      )
    : undefined;

  res.render('reset_password', {
    token,
    errorMsg: null,
    account: aa ? { email: aa.email, nama: aa.nama_tampilan || aa.email } : null,
  });
});

authRouter.post(['/reset_password', '/reset_password.php'], verifyCsrfMiddleware, (req, res) => {
  const token = String(req.body.token || '').trim();
  const tokenHash = token ? crypto.createHash('sha256').update(token).digest('hex') : '';
  const aa = tokenHash
    ? store.akun_auth.find(
        (a) => a.reset_token_hash === tokenHash && a.reset_expires_at && new Date(a.reset_expires_at).getTime() > Date.now()
      )
    : undefined;

  const pass1 = String(req.body.password || '');
  const pass2 = String(req.body.password_confirm || '');
  let errorMsg: string | null = null;

  if (!aa) {
    errorMsg = 'Token reset kata sandi tidak valid atau sudah kedaluwarsa.';
  } else if (pass1.length < 6) {
    errorMsg = 'Kata sandi baru minimal 6 karakter.';
  } else if (pass1 !== pass2) {
    errorMsg = 'Konfirmasi kata sandi tidak cocok.';
  } else {
    const user = store.pengguna.find((u) => u.id_pengguna === aa.id_pengguna);
    if (user) {
      user.password = hashPassword(pass1);
    }
    aa.reset_token_hash = null;
    aa.reset_expires_at = null;
    logActivity(req, aa.id_pengguna, aa.nama_tampilan || aa.email, 'Pengguna', 'Reset Password Berhasil', 'Kata sandi diatur ulang melalui token');
    setFlash(req, 'success', 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.');
    return req.session.save(() => res.redirect('/login.php'));
  }

  res.render('reset_password', {
    token,
    errorMsg,
    account: aa ? { email: aa.email, nama: aa.nama_tampilan || aa.email } : null,
  });
});

authRouter.get(['/verify_email', '/verify_email.php'], (req, res) => {
  const token = String(req.query.token || '').trim();
  if (!token) {
    setFlash(req, 'danger', 'Token verifikasi email tidak ditemukan.');
    return res.redirect('/login.php');
  }
  const aa = store.akun_auth.find((a) => a.verification_token === token);
  if (!aa) {
    setFlash(req, 'warning', 'Tautan verifikasi tidak valid atau email sudah terverifikasi sebelumnya.');
    return res.redirect(isLoggedIn(req) ? '/index.php' : '/login.php');
  }
  aa.email_verified_at = nowSql();
  aa.verification_token = null;

  const u = currentUser(req);
  if (u && u.id_pengguna === aa.id_pengguna) {
    u.email_verified = true;
    delete req.session.pending_verify_url;
  }

  logActivity(req, aa.id_pengguna, aa.nama_tampilan || aa.email, 'Pengguna', 'Verifikasi Email', `Email ${aa.email} berhasil diverifikasi`);
  setFlash(req, 'success', `Email (${aa.email}) berhasil diverifikasi.`);
  return req.session.save(() => res.redirect(isLoggedIn(req) ? '/index.php' : '/login.php'));
});

authRouter.get(['/google_login', '/google_login.php'], (req, res) => {
  if (isLoggedIn(req)) {
    return res.redirect('/index.php');
  }
  if (getFirebaseConfig() && !(store.googleOAuthConfig.client_id && store.googleOAuthConfig.client_secret)) {
    setFlash(req, 'info', 'Silakan klik tombol "Masuk dengan Google" pada halaman ini untuk autentikasi Google.');
    return req.session.save(() => res.redirect('/login.php'));
  }
  if (!isGoogleConfigured()) {
    setFlash(req, 'warning', 'Google OAuth Client ID & Secret belum dikonfigurasi. Ikuti panduan Google Cloud Console di bawah.');
    return req.session.save(() => res.redirect('/login.php?google_setup=1'));
  }
  const state = crypto.randomBytes(24).toString('hex');
  req.session.google_oauth_state = state;
  const params = new URLSearchParams({
    client_id: store.googleOAuthConfig.client_id,
    redirect_uri: getGoogleRedirectUri(req),
    response_type: 'code',
    scope: 'openid email profile',
    state,
    prompt: 'select_account',
  });
  return req.session.save(() => res.redirect(`https://accounts.google.com/o/oauth2/v2/auth?${params.toString()}`));
});

authRouter.get(['/google_callback', '/google_callback.php'], (req, res) => {
  setFlash(req, 'warning', 'Autentikasi Google OAuth memerlukan kredensial OAuth Google Cloud Console yang valid.');
  return req.session.save(() => res.redirect('/login.php'));
});

authRouter.get(['/logout', '/logout.php'], (req, res) => {
  logoutUser(req, res);
  req.session.save(() => {
    setFlash(req, 'success', 'Anda telah keluar dari sistem SIPRODI.');
    req.session.save(() => res.redirect('/login.php'));
  });
});

authRouter.get(['/setup', '/setup.php'], (_req, res) => {
  res.redirect('/login.php');
});
