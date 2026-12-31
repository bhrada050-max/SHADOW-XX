-- SHADOW-X database compatibility migration
-- Take a database backup before running this file.
-- Run once against the same database used by app/config/database.php.

DELIMITER //
CREATE PROCEDURE shadowx_apply_migration()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'password_hash'
    ) THEN
        ALTER TABLE registrations ADD COLUMN password_hash VARCHAR(255) NULL AFTER username;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'city'
    ) THEN
        ALTER TABLE registrations ADD COLUMN city VARCHAR(100) NULL AFTER consent_privacy;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'neighborhood'
    ) THEN
        ALTER TABLE registrations ADD COLUMN neighborhood VARCHAR(100) NULL AFTER city;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'location_consent'
    ) THEN
        ALTER TABLE registrations ADD COLUMN location_consent TINYINT(1) NOT NULL DEFAULT 0;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'registration_ip'
    ) THEN
        ALTER TABLE registrations ADD COLUMN registration_ip VARCHAR(45) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'gps_lat_approx'
    ) THEN
        ALTER TABLE registrations ADD COLUMN gps_lat_approx DECIMAL(5,2) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'gps_lon_approx'
    ) THEN
        ALTER TABLE registrations ADD COLUMN gps_lon_approx DECIMAL(5,2) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'gps_address'
    ) THEN
        ALTER TABLE registrations ADD COLUMN gps_address VARCHAR(500) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'invited_by_registration_id'
    ) THEN
        ALTER TABLE registrations ADD COLUMN invited_by_registration_id BIGINT UNSIGNED NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'bio'
    ) THEN
        ALTER TABLE registrations ADD COLUMN bio VARCHAR(240) NULL AFTER neighborhood;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'approved_at'
    ) THEN
        ALTER TABLE registrations ADD COLUMN approved_at DATETIME NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = 'location_expires_at'
    ) THEN
        ALTER TABLE registrations ADD COLUMN location_expires_at DATETIME NULL;
    END IF;

    CREATE TABLE IF NOT EXISTS collaborator_access_tokens (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        registration_id BIGINT UNSIGNED NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_access_tokens_registration (registration_id),
        INDEX idx_access_tokens_expiry (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS location_access_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        actor_user_id BIGINT UNSIGNED NOT NULL,
        registration_id BIGINT UNSIGNED NOT NULL,
        action_name VARCHAR(40) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_location_logs_created (created_at),
        INDEX idx_location_logs_registration (registration_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS collaborator_invites (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        inviter_registration_id BIGINT UNSIGNED NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_collab_invites_inviter (inviter_registration_id),
        INDEX idx_collab_invites_expiry (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS public_reports (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        report_number VARCHAR(40) NOT NULL UNIQUE,
        country VARCHAR(100) NOT NULL,
        contact_phone VARCHAR(40) NULL,
        contact_email VARCHAR(190) NULL,
        title VARCHAR(200) NOT NULL,
        description TEXT NOT NULL,
        evidence_link VARCHAR(1000) NULL,
        consent TINYINT(1) NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        reviewed_at TIMESTAMP NULL DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_public_reports_status_created (status, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
END//
DELIMITER ;

CALL shadowx_apply_migration();
DROP PROCEDURE shadowx_apply_migration;


-- Daily automatic cleanup. The MySQL Event Scheduler must be enabled by the host.
CREATE EVENT IF NOT EXISTS shadowx_purge_expired_location_data
ON SCHEDULE EVERY 1 DAY
DO
  UPDATE registrations
  SET location_consent = 0,
      registration_ip = NULL,
      gps_lat_approx = NULL,
      gps_lon_approx = NULL,
      gps_address = NULL,
      location_expires_at = NULL
  WHERE location_expires_at IS NOT NULL
    AND location_expires_at <= NOW();


-- Shared rooms: each account owns one room with a shareable, non-secret room code.
CREATE TABLE IF NOT EXISTS collaboration_teams (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  owner_registration_id BIGINT UNSIGNED NOT NULL UNIQUE,
  room_code CHAR(10) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_teams_room_code (room_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A join request is always reviewed by the room owner.
CREATE TABLE IF NOT EXISTS team_join_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  team_id BIGINT UNSIGNED NOT NULL,
  registration_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  INDEX idx_team_requests_owner_queue (team_id, status, created_at),
  INDEX idx_team_requests_member (registration_id, status),
  UNIQUE KEY uq_team_request_once (team_id, registration_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Approved membership lasts 60 days; members may leave at any time.
CREATE TABLE IF NOT EXISTS team_memberships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  team_id BIGINT UNSIGNED NOT NULL,
  registration_id BIGINT UNSIGNED NOT NULL,
  status ENUM('active','left','expired') NOT NULL DEFAULT 'active',
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  left_at DATETIME NULL,
  UNIQUE KEY uq_team_member (team_id, registration_id),
  INDEX idx_team_members_active (team_id, status, expires_at),
  INDEX idx_membership_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
