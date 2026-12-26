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
