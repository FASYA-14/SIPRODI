-- ============================================================================
-- SIPRODI: Pembuatan User MySQL Khusus (Non-Root)
-- Jalankan sebagai root/admin MySQL satu kali setelah mengimpor siprodi.sql
-- ============================================================================

CREATE USER IF NOT EXISTS 'siprodi_user'@'localhost' IDENTIFIED BY 'Siprodi#2026!';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON `siprodi`.* TO 'siprodi_user'@'localhost';
FLUSH PRIVILEGES;
