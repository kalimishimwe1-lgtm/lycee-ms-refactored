-- Migration 003: Ensure registration_code column is large enough for LYC/YEAR/XXXXXX format
-- Run after 002_admin_totp.sql

ALTER TABLE `registrations`
    MODIFY COLUMN `registration_code` VARCHAR(40) NOT NULL;

-- Index to speed up Reg Number lookups during student login
ALTER TABLE `registrations`
    ADD INDEX IF NOT EXISTS `idx_reg_code` (`registration_code`);
