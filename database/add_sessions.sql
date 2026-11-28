-- Run once in your hosted database (needed for logins on Vercel).
CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  KEY sessions_last_activity (last_activity)
) ENGINE=InnoDB;
