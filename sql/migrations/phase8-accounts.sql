-- WHAT IF? — Phase 8 migration: player accounts, play time, leaderboard, admin.
--
-- Run ONCE in cPanel > phpMyAdmin on an existing Phase 7 database (SQL tab,
-- paste this file). A NEW install can import sql/schema.sql instead, which
-- already contains every column and table below.
-- Back up the database first. This file changes the existing `users` table
-- and adds new tables. Existing rows keep their data: old accounts receive a
-- username player<id>, an email_key and default role/status.
--
-- Tables added: user_sessions, email_tokens, play_sessions, play_era_time,
-- play_time_hourly, endings_reached, user_eras, admin_log.
-- Indexes added: username, email_key, last_seen, created_at, leaderboard order.

-- ---------------------------------------------------------------- users ---
ALTER TABLE users
  ADD COLUMN email_key VARCHAR(190) NULL AFTER email,
  ADD COLUMN username VARCHAR(20) NULL AFTER display_name,
  ADD COLUMN role VARCHAR(16) NOT NULL DEFAULT 'user' AFTER password_hash,
  ADD COLUMN status VARCHAR(16) NOT NULL DEFAULT 'active' AFTER role,
  ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
  ADD COLUMN email_verified_at DATETIME NULL AFTER email_verified,
  ADD COLUMN leaderboard_opt_out TINYINT(1) NOT NULL DEFAULT 0 AFTER email_verified_at,
  ADD COLUMN google_sub VARCHAR(255) NULL AFTER leaderboard_opt_out,
  ADD COLUMN total_seconds BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER google_sub,
  ADD COLUMN runs_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER total_seconds,
  ADD COLUMN endings_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER runs_count,
  ADD COLUMN eras_finished TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER endings_count,
  ADD COLUMN leads_answered SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER eras_finished,
  ADD COLUMN last_seen DATETIME NULL AFTER leads_answered;

-- Canonical email: lower-case, +tag removed. Plus-aliases cannot make a second account.
UPDATE users
  SET email_key = LOWER(CONCAT(
        SUBSTRING_INDEX(SUBSTRING_INDEX(email, '@', 1), '+', 1),
        '@',
        SUBSTRING_INDEX(email, '@', -1)
      ))
  WHERE email_key IS NULL;

-- Old accounts had no username: give each one player<id>.
UPDATE users SET username = CONCAT('player', id) WHERE username IS NULL OR username = '';

ALTER TABLE users
  MODIFY COLUMN email_key VARCHAR(190) NOT NULL,
  MODIFY COLUMN username VARCHAR(20) NOT NULL,
  ADD UNIQUE KEY uniq_users_email_key (email_key),
  ADD UNIQUE KEY uniq_users_username (username),
  ADD UNIQUE KEY uniq_users_google (google_sub),
  ADD KEY idx_users_created (created_at),
  ADD KEY idx_users_last_seen (last_seen),
  ADD KEY idx_users_board (leaderboard_opt_out, status, endings_count, eras_finished, leads_answered, total_seconds);

-- ------------------------------------------------------- login sessions ---
CREATE TABLE IF NOT EXISTS user_sessions (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  session_hash  CHAR(64)        NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at    DATETIME        NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_user_sessions_hash (session_hash),
  KEY idx_user_sessions_user (user_id, last_seen_at),
  CONSTRAINT fk_user_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------- email verify / reset tokens ---
CREATE TABLE IF NOT EXISTS email_tokens (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  purpose       VARCHAR(16)     NOT NULL,
  token_hash    CHAR(64)        NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at    DATETIME        NOT NULL,
  used_at       DATETIME        NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_email_tokens_hash (token_hash),
  KEY idx_email_tokens_user (user_id, purpose),
  CONSTRAINT fk_email_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- play time ---
CREATE TABLE IF NOT EXISTS play_sessions (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id           BIGINT UNSIGNED NOT NULL,
  run_key           VARCHAR(48)     NOT NULL,
  started_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_heartbeat_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ended_at          DATETIME        NULL,
  seconds           INT UNSIGNED    NOT NULL DEFAULT 0,
  era_id            VARCHAR(16)     NULL,
  scenes_seen       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  leads_answered    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  endings_reached   TINYINT UNSIGNED  NOT NULL DEFAULT 0,
  run_time          INT UNSIGNED    NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_play_run (user_id, run_key),
  KEY idx_play_user_started (user_id, started_at),
  KEY idx_play_last_heartbeat (last_heartbeat_at),
  CONSTRAINT fk_play_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS play_era_time (
  user_id       BIGINT UNSIGNED NOT NULL,
  era_id        VARCHAR(16)     NOT NULL,
  seconds       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, era_id),
  CONSTRAINT fk_era_time_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS play_time_hourly (
  user_id       BIGINT UNSIGNED NOT NULL,
  hour_start    DATETIME        NOT NULL,
  seconds       INT UNSIGNED    NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, hour_start),
  KEY idx_hourly_hour (hour_start),
  CONSTRAINT fk_hourly_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------- endings and era progress ---
CREATE TABLE IF NOT EXISTS endings_reached (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id           BIGINT UNSIGNED NOT NULL,
  ending_id         VARCHAR(64)     NOT NULL,
  ending_type       VARCHAR(16)     NOT NULL,
  ending_title      VARCHAR(190)    NOT NULL,
  times_reached     INT UNSIGNED    NOT NULL DEFAULT 1,
  last_run_key      VARCHAR(48)     NULL,
  first_reached_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reached_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_endings_user (user_id, ending_id),
  KEY idx_endings_type (ending_type),
  CONSTRAINT fk_endings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_eras (
  user_id       BIGINT UNSIGNED NOT NULL,
  era_id        VARCHAR(16)     NOT NULL,
  finished_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, era_id),
  KEY idx_user_eras_era (era_id),
  CONSTRAINT fk_user_eras_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ admin log ---
CREATE TABLE IF NOT EXISTS admin_log (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id         BIGINT UNSIGNED NULL,
  admin_username   VARCHAR(40)     NOT NULL,
  action           VARCHAR(32)     NOT NULL,
  target_user_id   BIGINT UNSIGNED NULL,
  target_username  VARCHAR(40)     NULL,
  details          VARCHAR(255)    NULL,
  created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_admin_log_created (created_at),
  KEY idx_admin_log_target (target_user_id),
  CONSTRAINT fk_admin_log_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_admin_log_target FOREIGN KEY (target_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
