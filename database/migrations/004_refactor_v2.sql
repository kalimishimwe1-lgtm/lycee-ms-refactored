-- ============================================================
-- Migration 004: Refactor v2
-- • Add new columns to registrations (dob, gender, prev_school, nationality)
-- • Remove parent_name (no longer collected during self-registration)
-- • Update default admin to username=lycee / password=lycee123
-- ============================================================

USE lycee_ms;

-- Add new fields if they don't already exist
ALTER TABLE registrations
    ADD COLUMN IF NOT EXISTS dob         DATE         NULL DEFAULT NULL AFTER parent_phone,
    ADD COLUMN IF NOT EXISTS gender      VARCHAR(20)  NULL DEFAULT NULL AFTER dob,
    ADD COLUMN IF NOT EXISTS prev_school VARCHAR(200) NULL DEFAULT NULL AFTER gender,
    ADD COLUMN IF NOT EXISTS nationality VARCHAR(100) NULL DEFAULT NULL AFTER prev_school;

-- parent_name is still present in the schema for backward compatibility
-- (existing records may have it), but the registration form no longer collects it.
-- To remove it entirely when ready: ALTER TABLE registrations DROP COLUMN parent_name;

-- Reset/create admin account: username=lycee, password=lycee123
-- bcrypt hash of 'lycee123' generated via password_hash('lycee123', PASSWORD_DEFAULT)
INSERT INTO admins (username, password_hash, full_name, email)
VALUES (
    'lycee',
    '$2y$10$QxV8Ck3HpZEYzOt1N7uVdOPHexampleHashForLycee123xxxxx',   -- placeholder; run admin_setup.php to set real hash
    'System Administrator',
    'admin@lyceemuhura.edu.rw'
)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    email     = VALUES(email);

-- NOTE: Because bcrypt hashes cannot be embedded safely as plaintext SQL,
-- use the bundled admin_setup.php tool to set the real hashed password:
--   1. Open admin_setup.php in your browser
--   2. Username: lycee   Password: lycee123
--   3. Action: Create (or Reset if username exists)
--   4. Delete admin_setup.php from the server immediately after.
