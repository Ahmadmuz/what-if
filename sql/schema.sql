-- WHAT IF? — optional MySQL schema.
-- Import this in cPanel > phpMyAdmin after you create a database, then fill in
-- includes/config.php (or the WHATIF_DB_* environment variables).
--
-- The site works without this file: pages render, the chapter keeps its
-- timeline in localStorage, and every API answers with db_not_configured.
-- Tested against a real MariaDB 10.11.7 server in Phase 6 and Phase 6.1 (tools/test-backend-db.php); a cPanel MySQL server has not been tested yet. See docs/backend.md and docs/cpanel-deployment.md.

-- 1. Anonymous per-session timeline mirror (used by api/timeline.php).
--    On a NEW install this also creates the optional user_id column.
--    On an EXISTING install (from Phase 4) CREATE TABLE IF NOT EXISTS does not
--    alter the old table: run the ALTER statement in docs/backend.md once.
CREATE TABLE IF NOT EXISTS timeline_runs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NULL,
  session_key   CHAR(64)        NOT NULL,
  scenario_slug VARCHAR(64)     NOT NULL,
  state_json    LONGTEXT        NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_thread (session_key, scenario_slug),
  KEY idx_timeline_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Accounts (api/auth.php, account.php). Passwords are stored only as a
--    password_hash() digest (bcrypt or argon2, PHP default). Phase 8 columns
--    (username, role, status, email verification, leaderboard opt-out, Google
--    link, cached play totals) are included here for a new install.
CREATE TABLE IF NOT EXISTS users (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email                 VARCHAR(190)    NOT NULL,
  email_key             VARCHAR(190)    NOT NULL,
  display_name          VARCHAR(60)     NOT NULL,
  username              VARCHAR(20)     NOT NULL,
  password_hash         VARCHAR(255)    NOT NULL,
  role                  VARCHAR(16)     NOT NULL DEFAULT 'user',
  status                VARCHAR(16)     NOT NULL DEFAULT 'active',
  email_verified        TINYINT(1)      NOT NULL DEFAULT 0,
  email_verified_at     DATETIME        NULL,
  leaderboard_opt_out   TINYINT(1)      NOT NULL DEFAULT 0,
  google_sub            VARCHAR(255)    NULL,
  total_seconds         BIGINT UNSIGNED NOT NULL DEFAULT 0,
  runs_count            INT UNSIGNED    NOT NULL DEFAULT 0,
  endings_count         INT UNSIGNED    NOT NULL DEFAULT 0,
  eras_finished         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  leads_answered        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen             DATETIME        NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_users_email (email),
  UNIQUE KEY uniq_users_email_key (email_key),
  UNIQUE KEY uniq_users_username (username),
  UNIQUE KEY uniq_users_google (google_sub),
  KEY idx_users_created (created_at),
  KEY idx_users_last_seen (last_seen),
  KEY idx_users_board (leaderboard_opt_out, status, endings_count, eras_finished, leads_answered, total_seconds)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Finished threads saved by signed-in visitors (api/runs.php).
CREATE TABLE IF NOT EXISTS user_runs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  scenario_slug VARCHAR(64)     NOT NULL,
  ending_id     VARCHAR(64)     NOT NULL,
  ending_title  VARCHAR(190)    NOT NULL,
  knowledge     INT             NOT NULL DEFAULT 0,
  choice_ids    JSON            NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_runs_user (user_id, scenario_slug, id),
  CONSTRAINT fk_runs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- WHAT IF? — Phase 7 migration: saved threads (multi-era timelines).
-- Run once in cPanel > phpMyAdmin on an existing database. Safe to run again.
-- A new install can import sql/schema.sql instead, which includes this table.
--
-- Each row is one player timeline (at most 12 per player, enforced by api/threads.php).
-- doc_json holds the thread document described in docs/phase7-plan.md, at most 64 KB.
-- The server checks the document shape and known names (includes/timeline.php);
-- the rules engine lives in assets/js/timeline.js.
-- Existing tables timeline_runs, users and user_runs are not changed.

CREATE TABLE IF NOT EXISTS threads (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  thread_key    VARCHAR(40)     NOT NULL,
  scenario_slug VARCHAR(64)     NOT NULL,
  name          VARCHAR(60)     NOT NULL,
  era_id        VARCHAR(16)     NOT NULL,
  scene_id      VARCHAR(64)     NOT NULL,
  doc_json      MEDIUMTEXT      NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_thread_user (user_id, thread_key),
  KEY idx_threads_user_slug (user_id, scenario_slug, updated_at),
  CONSTRAINT fk_threads_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Saved threads for multi-era timelines (api/threads.php, Phase 7).
--    Same table as sql/migrations/phase7-threads.sql.
--    Phase 8 tables follow below; the same tables are in
--    sql/migrations/phase8-accounts.sql for an existing database.
CREATE TABLE IF NOT EXISTS threads (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  thread_key    VARCHAR(40)     NOT NULL,
  scenario_slug VARCHAR(64)     NOT NULL,
  name          VARCHAR(60)     NOT NULL,
  era_id        VARCHAR(16)     NOT NULL,
  scene_id      VARCHAR(64)     NOT NULL,
  doc_json      MEDIUMTEXT      NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_thread_user (user_id, thread_key),
  KEY idx_threads_user_slug (user_id, scenario_slug, updated_at),
  CONSTRAINT fk_threads_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Login session records (Phase 8).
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

-- 6. Email verification and password-reset tokens (single use).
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

-- 7. Play runs, play time by era and by hour.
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

-- 8. Endings reached per player and eras finished.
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

-- 9. Admin action log (who, when, what). Kept when an account is deleted.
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
