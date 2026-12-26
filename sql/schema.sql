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
--    password_hash() digest (bcrypt or argon2, PHP default).
CREATE TABLE IF NOT EXISTS users (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(190)    NOT NULL,
  display_name  VARCHAR(60)     NOT NULL,
  password_hash VARCHAR(255)    NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_users_email (email)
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
