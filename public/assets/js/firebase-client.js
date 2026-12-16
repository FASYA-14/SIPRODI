import { initializeApp, getApps } from 'https://www.gstatic.com/firebasejs/11.4.0/firebase-app.js';
import {
  getAuth,
  GoogleAuthProvider,
  signInWithPopup,
  signOut,
  onAuthStateChanged,
} from 'https://www.gstatic.com/firebasejs/11.4.0/firebase-auth.js';
import {
  getFirestore,
  doc,
  getDoc,
  getDocFromServer,
  setDoc,
  serverTimestamp,
} from 'https://www.gstatic.com/firebasejs/11.4.0/firebase-firestore.js';

const OperationType = {
  CREATE: 'create',
  UPDATE: 'update',
  DELETE: 'delete',
  LIST: 'list',
  GET: 'get',
  WRITE: 'write',
};

let cachedState = null;

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  if (meta) return meta.getAttribute('content') || '';
  const hidden = document.querySelector('input[name="csrf_token"]');
  return hidden ? hidden.value : '';
}

function handleFirestoreError(error, operationType, path) {
  const auth = cachedState?.auth || null;
  const errInfo = {
    error: error instanceof Error ? error.message : String(error),
    authInfo: {
      userId: auth?.currentUser?.uid,
      email: auth?.currentUser?.email,
      emailVerified: auth?.currentUser?.emailVerified,
      isAnonymous: auth?.currentUser?.isAnonymous,
      tenantId: auth?.currentUser?.tenantId,
      providerInfo: (auth?.currentUser?.providerData || []).map((p) => ({
        providerId: p.providerId,
        displayName: p.displayName,
        email: p.email,
        photoUrl: p.photoURL,
      })),
    },
    operationType,
    path,
  };
  console.error('Firestore Error:', JSON.stringify(errInfo));
  throw new Error(JSON.stringify(errInfo));
}

async function initFirebase() {
  if (cachedState) return cachedState;
  const res = await fetch('/firebase-applet-config.json', { credentials: 'same-origin' });
  if (!res.ok) {
    throw new Error('Konfigurasi Firebase belum tersedia.');
  }
  const cfg = await res.json();
  const app = getApps().length > 0 ? getApps()[0] : initializeApp(cfg);
  const auth = getAuth(app);
  const db = cfg.firestoreDatabaseId
    ? getFirestore(app, cfg.firestoreDatabaseId)
    : getFirestore(app);
  const provider = new GoogleAuthProvider();
  provider.setCustomParameters({ prompt: 'select_account' });
  cachedState = { app, auth, db, provider, cfg };
  return cachedState;
}

async function testConnection() {
  try {
    const { db, auth } = await initFirebase();
    if (!auth.currentUser) return;
    await getDocFromServer(doc(db, 'test', 'connection'));
  } catch (err) {
    if (err instanceof Error && err.message.includes('the client is offline')) {
      console.error('Koneksi Firestore offline atau konfigurasi Firebase perlu diperiksa.');
    }
  }
}

async function syncUserProfileToFirestore(userInfo) {
  if (!userInfo) return;
  try {
    const { db, auth } = await initFirebase();
    const fbUser = auth.currentUser;
    if (!fbUser || !fbUser.emailVerified) return;

    const ref = doc(db, 'users', fbUser.uid);
    let snap;
    try {
      snap = await getDoc(ref);
    } catch (err) {
      handleFirestoreError(err, OperationType.GET, `users/${fbUser.uid}`);
      return;
    }

    const allowedRoles = ['Mahasiswa', 'Dosen', 'Pengelola Prodi', 'Administrator'];
    const safeRole = allowedRoles.includes(userInfo.active_role) ? userInfo.active_role : 'Mahasiswa';

    if (!snap.exists()) {
      const payload = {
        uid: fbUser.uid,
        email: fbUser.email || userInfo.email,
        displayName: userInfo.nama_lengkap || fbUser.displayName || 'Pengguna SIPRODI',
        role: safeRole,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      };
      if (userInfo.nim) payload.nim = String(userInfo.nim).slice(0, 32);
      if (userInfo.nidn) payload.nidn = String(userInfo.nidn).slice(0, 32);
      try {
        await setDoc(ref, payload);
      } catch (err) {
        handleFirestoreError(err, OperationType.CREATE, `users/${fbUser.uid}`);
      }
    } else {
      const existing = snap.data();
      const syncedRole = safeRole === 'Mahasiswa' ? 'Mahasiswa' : existing.role;
      const updatePayload = {
        uid: existing.uid,
        email: existing.email,
        displayName: userInfo.nama_lengkap || existing.displayName,
        role: syncedRole,
        createdAt: existing.createdAt,
        updatedAt: serverTimestamp(),
      };
      if (userInfo.nim) updatePayload.nim = String(userInfo.nim).slice(0, 32);
      if (userInfo.nidn) updatePayload.nidn = String(userInfo.nidn).slice(0, 32);
      if (existing.idProdi) updatePayload.idProdi = existing.idProdi;
      try {
        await setDoc(ref, updatePayload);
      } catch (err) {
        handleFirestoreError(err, OperationType.UPDATE, `users/${fbUser.uid}`);
      }
    }
  } catch (_) {
    // Non-blocking background sync; server session remains authoritative
  }
}

async function postGoogleTokenToServer(idToken, extra = {}) {
  const res = await fetch('/auth/firebase', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': getCsrfToken(),
      Accept: 'application/json',
    },
    body: JSON.stringify({
      idToken,
      ...extra,
    }),
  });
  const data = await res.json();
  if (!res.ok && !data.needsRoleSelection) {
    throw new Error(data.error || 'Autentikasi Google gagal.');
  }
  return data;
}

let pendingGoogleIdToken = null;

async function signInWithGoogle(options = {}) {
  const { auth, provider } = await initFirebase();
  const cred = await signInWithPopup(auth, provider);
  const idToken = await cred.user.getIdToken();
  pendingGoogleIdToken = idToken;
  const result = await postGoogleTokenToServer(idToken, options);
  if (result.ok && result.user) {
    await testConnection();
    await syncUserProfileToFirestore(result.user);
  }
  return result;
}

async function completePendingGoogleRegistration(extra = {}) {
  const { auth } = await initFirebase();
  let idToken = pendingGoogleIdToken;
  if (!idToken && auth.currentUser) {
    idToken = await auth.currentUser.getIdToken(true);
  }
  if (!idToken) {
    throw new Error('Sesi popup Google tidak ditemukan. Silakan klik tombol Masuk dengan Google kembali.');
  }
  const result = await postGoogleTokenToServer(idToken, {
    ...extra,
    confirmRegister: true,
    mode: 'register',
  });
  if (result.ok && result.user) {
    await testConnection();
    await syncUserProfileToFirestore(result.user);
  }
  return result;
}

async function signOutFirebase() {
  try {
    const { auth } = await initFirebase();
    if (auth.currentUser) {
      await signOut(auth);
    }
  } catch (_) {
    // Ignore client signout failures
  }
}

window.siprodiFirebase = {
  OperationType,
  initFirebase,
  testConnection,
  signInWithGoogle,
  completePendingGoogleRegistration,
  syncUserProfileToFirestore,
  signOutFirebase,
};

// Automatically verify Firestore connection & sync profile when signed into Google on app pages
document.addEventListener('DOMContentLoaded', async () => {
  if (window.SIPRODI_CURRENT_USER && window.SIPRODI_CURRENT_USER.auth_provider === 'google') {
    try {
      const { auth } = await initFirebase();
      onAuthStateChanged(auth, (fbUser) => {
        if (fbUser) {
          testConnection();
          syncUserProfileToFirestore(window.SIPRODI_CURRENT_USER);
        }
      });
    } catch (_) {
      // Ignore silent background sync errors
    }
  }
});
