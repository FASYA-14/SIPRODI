import fs from 'node:fs';
import path from 'node:path';
import { getRootDir } from './persistence.js';

export interface FirebaseClientConfig {
  projectId: string;
  appId: string;
  apiKey: string;
  authDomain: string;
  firestoreDatabaseId?: string;
  storageBucket?: string;
  messagingSenderId?: string;
}

export interface VerifiedFirebaseUser {
  uid: string;
  email: string;
  emailVerified: boolean;
  displayName: string;
  photoUrl: string | null;
}

let cachedConfig: FirebaseClientConfig | null = null;

export function getFirebaseConfig(): FirebaseClientConfig | null {
  if (cachedConfig) return cachedConfig;
  try {
    const cfgPath = path.join(getRootDir(), 'firebase-applet-config.json');
    if (!fs.existsSync(cfgPath)) return null;
    const raw = JSON.parse(fs.readFileSync(cfgPath, 'utf8')) as Record<string, unknown>;
    if (!raw.apiKey || !raw.projectId || !raw.authDomain) return null;
    cachedConfig = {
      projectId: String(raw.projectId),
      appId: String(raw.appId || ''),
      apiKey: String(raw.apiKey),
      authDomain: String(raw.authDomain),
      firestoreDatabaseId: raw.firestoreDatabaseId ? String(raw.firestoreDatabaseId) : undefined,
      storageBucket: raw.storageBucket ? String(raw.storageBucket) : undefined,
      messagingSenderId: raw.messagingSenderId ? String(raw.messagingSenderId) : undefined,
    };
    return cachedConfig;
  } catch (err) {
    console.error('[SIPRODI firebase] Failed to load firebase-applet-config.json:', err);
    return null;
  }
}

export async function verifyFirebaseIdToken(idToken: string): Promise<VerifiedFirebaseUser> {
  const cfg = getFirebaseConfig();
  if (!cfg) {
    throw new Error('Konfigurasi Firebase belum tersedia di server.');
  }
  const cleanToken = idToken.trim();
  if (!cleanToken) {
    throw new Error('Token autentikasi Google tidak boleh kosong.');
  }

  const endpoint = `https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=${encodeURIComponent(cfg.apiKey)}`;
  const resp = await fetch(endpoint, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ idToken: cleanToken }),
  });

  const data = (await resp.json().catch(() => ({}))) as {
    users?: Array<{
      localId?: string;
      email?: string;
      emailVerified?: boolean;
      displayName?: string;
      photoUrl?: string;
    }>;
    error?: { message?: string };
  };

  if (!resp.ok || !Array.isArray(data.users) || data.users.length === 0) {
    const msg = data.error?.message || 'Token Google tidak valid atau telah kedaluwarsa.';
    throw new Error(msg);
  }

  const user = data.users[0];
  const email = String(user.email || '').trim().toLowerCase();
  if (!user.localId || !email) {
    throw new Error('Akun Google tidak menyertakan alamat email yang valid.');
  }
  if (!user.emailVerified) {
    throw new Error('Email akun Google belum terverifikasi. Gunakan akun Google yang sudah terverifikasi.');
  }

  return {
    uid: String(user.localId),
    email,
    emailVerified: Boolean(user.emailVerified),
    displayName: String(user.displayName || email.split('@')[0]),
    photoUrl: user.photoUrl ? String(user.photoUrl) : null,
  };
}
