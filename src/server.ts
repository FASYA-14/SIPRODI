import path from 'node:path';
import { fileURLToPath } from 'node:url';
import express from 'express';
import cookieParser from 'cookie-parser';
import session from 'express-session';
import { initStore, saveStore, store } from './data/store.js';
import {
  currentUser,
  isAdminUser,
  isEditorUser,
  isRequestHttps,
  isStaffUser,
  restoreRememberedUserMiddleware,
} from './middleware/auth.js';
import {
  appUrl,
  csrfField,
  csrfToken,
  e,
  formatTanggal,
  getNotifications,
  mbStrimwidth,
  pullFlashes,
  renderPagination,
  statusBadge,
  userAvatar,
} from './utils/helpers.js';
import { getFirebaseConfig } from './utils/firebase.js';
import { authRouter } from './routes/auth.js';
import { apiRouter } from './routes/api.js';
import { dashboardRouter } from './routes/dashboard.js';
import { academicRouter } from './routes/academic.js';
import { sarprasRouter } from './routes/sarpras.js';
import { adminRouter } from './routes/admin.js';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');

initStore();

const app = express();
const PORT = Number(process.env.PORT || 3000);

app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(rootDir, 'views'));

app.use(express.static(path.join(rootDir, 'public')));
app.use(cookieParser());
app.use(express.urlencoded({ extended: true }));
app.use(express.json());

// Safe public Firebase Web SDK configuration endpoint
app.get('/firebase-applet-config.json', (_req, res) => {
  const cfg = getFirebaseConfig();
  if (!cfg) {
    return res.status(404).json({ error: 'Firebase configuration not found' });
  }
  res.setHeader('Cache-Control', 'no-store');
  return res.json(cfg);
});

app.use(
  session({
    name: 'SIPRODI_SESSID',
    secret: process.env.SESSION_SECRET || 'siprodi_session_secret_2026',
    resave: false,
    saveUninitialized: false,
    proxy: true,
    cookie: {
      httpOnly: true,
      maxAge: 7 * 24 * 60 * 60 * 1000,
    },
  })
);

// Dynamic cookie attributes so both HTTPS AI Studio iframe (SameSite=None; Secure) and http://localhost work cleanly
app.use((req, _res, next) => {
  const isHttps = isRequestHttps(req);
  if (req.session?.cookie) {
    req.session.cookie.sameSite = isHttps ? 'none' : 'lax';
    req.session.cookie.secure = isHttps;
  }
  next();
});

app.use(restoreRememberedUserMiddleware);

// Auto-persist store after any successful mutating request
app.use((req, res, next) => {
  if (req.method !== 'GET' && req.method !== 'HEAD' && req.method !== 'OPTIONS') {
    res.on('finish', () => {
      if (res.statusCode < 400) {
        saveStore();
      }
    });
  }
  next();
});

// Inject shared helpers & user navigation context into all EJS templates
app.use((req, res, next) => {
  const user = currentUser(req);
  const isAdmin = isAdminUser(req);
  const isStaff = isStaffUser(req);
  const canEdit = isEditorUser(req);
  const pendingPermintaanCount = canEdit
    ? store.permintaan_layanan.filter(
        (p) => p.status === 'Menunggu Persetujuan' || p.status === 'Memerlukan Perbaikan'
      ).length
    : 0;
  const notifications = user ? getNotifications(user) : [];

  res.locals.appUrl = appUrl;
  res.locals.e = e;
  res.locals.mbStrimwidth = mbStrimwidth;
  res.locals.userAvatar = userAvatar;
  res.locals.formatTanggal = formatTanggal;
  res.locals.statusBadge = statusBadge;
  res.locals.renderPagination = renderPagination;
  res.locals.csrfToken = () => csrfToken(req);
  res.locals.csrfField = () => csrfField(req);
  res.locals.currentUser = user;
  res.locals.user = user || {
    id_pengguna: 0,
    username: 'guest',
    nama_lengkap: 'Pengguna SIPRODI',
    email: 'siprodi@upi.edu',
    roles: ['Pengguna'],
    active_role: 'Pengguna',
    email_verified: false,
    auth_provider: 'password',
  };
  res.locals.isAdminNav = isAdmin;
  res.locals.isStaffNav = isStaff;
  res.locals.canEdit = canEdit;
  res.locals.pendingPermintaanCount = pendingPermintaanCount;
  res.locals.notifications = notifications;
  res.locals.notifCount = notifications.length;
  res.locals.searchQuery = String(req.query.q || '').trim();
  res.locals.pendingVerifyUrl = req.session?.pending_verify_url || null;
  res.locals.pullFlashes = () => pullFlashes(req);
  res.locals.extraScripts = '';
  next();
});

app.use(authRouter);
app.use(apiRouter);
app.use(dashboardRouter);
app.use(academicRouter);
app.use(sarprasRouter);
app.use(adminRouter);

// Fallback 404 -> redirect to dashboard or login
app.use((req, res) => {
  if (req.session?.user) {
    return res.redirect('/index.php');
  }
  return res.redirect('/login.php');
});

app.listen(PORT, '0.0.0.0', () => {
  console.log(`SIPRODI Express server listening on http://0.0.0.0:${PORT}`);
});
