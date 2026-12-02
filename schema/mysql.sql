-- talknook schema for MySQL 8.0 / MariaDB 11.4 (InfinityFree free plan)
-- Author: Vaibhav - https://github.com/thisisforlearn
-- License: GPL-3.0
-- All timestamps are Unix integers supplied by PHP. This keeps the schema
-- identical in behaviour across MySQL and SQLite smoke tests.

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(32) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  karma INT NOT NULL DEFAULT 0,
  role VARCHAR(16) NOT NULL DEFAULT 'user',
  bio VARCHAR(500) NOT NULL DEFAULT '',
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  session_version INT NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_users_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS communities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(48) NOT NULL UNIQUE,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  creator_id INT NOT NULL,
  members INT NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_communities_creator (creator_id),
  INDEX idx_communities_members (members DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderators (
  community_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (community_id, user_id),
  INDEX idx_moderators_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
  user_id INT NOT NULL,
  community_id INT NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, community_id),
  INDEX idx_subscriptions_community (community_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  community_id INT NOT NULL,
  user_id INT NOT NULL,
  title VARCHAR(300) NOT NULL,
  body TEXT,
  url VARCHAR(2048) DEFAULT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  kind VARCHAR(12) NOT NULL DEFAULT 'text',
  score INT NOT NULL DEFAULT 1,
  comment_count INT NOT NULL DEFAULT 0,
  is_removed TINYINT(1) NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_posts_hot (is_removed, created_at, score),
  INDEX idx_posts_community (community_id, created_at),
  INDEX idx_posts_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  parent_id INT DEFAULT NULL,
  body TEXT NOT NULL,
  score INT NOT NULL DEFAULT 1,
  is_removed TINYINT(1) NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_comments_post (post_id, parent_id, created_at),
  INDEX idx_comments_post_score (post_id, score DESC, created_at),
  INDEX idx_comments_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS votes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  target_type VARCHAR(10) NOT NULL,
  target_id INT NOT NULL,
  value TINYINT NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uniq_vote (user_id, target_type, target_id),
  INDEX idx_votes_target (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_posts (
  user_id INT NOT NULL,
  post_id INT NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, post_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hidden_posts (
  user_id INT NOT NULL,
  post_id INT NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, post_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_user_id INT NOT NULL,
  to_user_id INT NOT NULL,
  subject VARCHAR(200) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  read_at INT UNSIGNED DEFAULT NULL,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_messages_to (to_user_id, read_at, created_at),
  INDEX idx_messages_from (from_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(24) NOT NULL,
  text VARCHAR(300) NOT NULL,
  link VARCHAR(255) NOT NULL,
  read_at INT UNSIGNED DEFAULT NULL,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_notifications_user (user_id, read_at, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT NOT NULL,
  target_type VARCHAR(10) NOT NULL,
  target_id INT NOT NULL,
  reason VARCHAR(300) NOT NULL,
  community_id INT DEFAULT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'open',
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_reports_status (status, created_at),
  INDEX idx_reports_target (target_type, target_id),
  INDEX idx_reports_community (community_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(120) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_rate_bucket (bucket, created_at),
  INDEX idx_rate_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(64) PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
