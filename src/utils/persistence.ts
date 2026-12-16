import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '../..');
const dataDir = path.join(rootDir, 'data');
const uploadsDir = path.join(dataDir, 'uploads');
const dbFilePath = path.join(dataDir, 'siprodi_db.json');

export interface PersistedUploadMeta {
  key: string;
  fileName: string;
  originalName: string;
  mime: string;
}

export function getRootDir(): string {
  return rootDir;
}

export function ensureDataDirs(): void {
  if (!fs.existsSync(dataDir)) {
    fs.mkdirSync(dataDir, { recursive: true });
  }
  if (!fs.existsSync(uploadsDir)) {
    fs.mkdirSync(uploadsDir, { recursive: true });
  }
}

export function loadPersistedData(): Record<string, unknown> | null {
  try {
    ensureDataDirs();
    if (!fs.existsSync(dbFilePath)) {
      return null;
    }
    const raw = fs.readFileSync(dbFilePath, 'utf8');
    if (!raw.trim()) return null;
    return JSON.parse(raw) as Record<string, unknown>;
  } catch (err) {
    console.error('[SIPRODI persistence] Failed to load siprodi_db.json:', err);
    return null;
  }
}

export function hydrateUploadFromDisk(meta: PersistedUploadMeta): { name: string; mime: string; buffer: Buffer } | null {
  try {
    const safeName = path.basename(meta.fileName);
    const fullPath = path.join(uploadsDir, safeName);
    if (!fs.existsSync(fullPath)) return null;
    return {
      name: meta.originalName,
      mime: meta.mime,
      buffer: fs.readFileSync(fullPath),
    };
  } catch {
    return null;
  }
}

export function writeUploadToDisk(key: string, name: string, mime: string, buffer: Buffer): PersistedUploadMeta {
  ensureDataDirs();
  const safeFile = key.replace(/[^a-zA-Z0-9._-]/g, '_');
  const fullPath = path.join(uploadsDir, safeFile);
  fs.writeFileSync(fullPath, buffer);
  return {
    key,
    fileName: safeFile,
    originalName: name,
    mime,
  };
}

export function removeUploadFromDisk(key: string): void {
  try {
    const safeFile = key.replace(/[^a-zA-Z0-9._-]/g, '_');
    const fullPath = path.join(uploadsDir, safeFile);
    if (fs.existsSync(fullPath)) {
      fs.unlinkSync(fullPath);
    }
  } catch {
    // Ignore file cleanup error
  }
}

export function savePersistedData(payload: Record<string, unknown>): void {
  try {
    ensureDataDirs();
    const tmpPath = `${dbFilePath}.tmp`;
    fs.writeFileSync(tmpPath, JSON.stringify(payload, null, 2), 'utf8');
    fs.renameSync(tmpPath, dbFilePath);
  } catch (err) {
    console.error('[SIPRODI persistence] Failed to save siprodi_db.json:', err);
  }
}
