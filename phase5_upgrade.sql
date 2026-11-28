-- Run this ONLY if you already imported database.sql in an earlier phase.
-- (Select your hms database in phpMyAdmin first.)
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  username VARCHAR(50),
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, attempted_at)
);
