-- Run once on existing databases: mysql -u root lycee_ms < database/migrations/002_admin_totp.sql
-- Adds TOTP (authenticator app) support for administrators.

USE lycee_ms;

ALTER TABLE admins
    ADD COLUMN totp_secret VARCHAR(128) NULL DEFAULT NULL AFTER password_hash,
    ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER totp_secret,
    ADD COLUMN totp_recovery_hashes TEXT NULL DEFAULT NULL AFTER totp_enabled;
