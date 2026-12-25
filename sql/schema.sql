-- WHAT IF? — optional MySQL schema (only needed to save timelines on the server).
-- Import this in cPanel > phpMyAdmin after you create a database.
-- Then fill in includes/config.php with the database name, user and password.

CREATE TABLE IF NOT EXISTS timeline_runs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  session_key   CHAR(64)        NOT NULL,
  scenario_slug VARCHAR(64)     NOT NULL,
  state_json    LONGTEXT        NOT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_thread (session_key, scenario_slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
