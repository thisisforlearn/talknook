-- talknook schema for SQLite (local smoke tests only).
-- Kept behaviourally identical to schema/mysql.sql.

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username VARCHAR(32) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  karma INTEGER NOT NULL DEFAULT 0,
  role VARCHAR(16) NOT NULL DEFAULT 'user',
  bio VARCHAR(500) NOT NULL DEFAULT '',
  must_change_password INTEGER NOT NULL DEFAULT 0,
  session_version INTEGER NOT NULL DEFAULT 0,
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_users_created ON users(created_at);

CREATE TABLE IF NOT EXISTS communities (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug VARCHAR(48) NOT NULL UNIQUE,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  creator_id INTEGER NOT NULL,
  members INTEGER NOT NULL DEFAULT 0,
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_communities_creator ON communities(creator_id);

CREATE TABLE IF NOT EXISTS moderators (
  community_id INTEGER NOT NULL,
  user_id INTEGER NOT NULL,
  created_at INTEGER UNSIGNED NOT NULL,
  PRIMARY KEY (community_id, user_id)
);
CREATE INDEX IF NOT EXISTS idx_moderators_user ON moderators(user_id);

CREATE TABLE IF NOT EXISTS subscriptions (
  user_id INTEGER NOT NULL,
  community_id INTEGER NOT NULL,
  created_at INTEGER UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, community_id)
);
CREATE INDEX IF NOT EXISTS idx_subscriptions_community ON subscriptions(community_id);

CREATE TABLE IF NOT EXISTS posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  community_id INTEGER NOT NULL,
  user_id INTEGER NOT NULL,
  title VARCHAR(300) NOT NULL,
  body TEXT,
  url VARCHAR(2048) DEFAULT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  kind VARCHAR(12) NOT NULL DEFAULT 'text',
  score INTEGER NOT NULL DEFAULT 1,
  comment_count INTEGER NOT NULL DEFAULT 0,
  is_removed INTEGER NOT NULL DEFAULT 0,
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_posts_hot ON posts(is_removed, created_at, score);
CREATE INDEX IF NOT EXISTS idx_posts_community ON posts(community_id, created_at);
CREATE INDEX IF NOT EXISTS idx_posts_user ON posts(user_id, created_at);

CREATE TABLE IF NOT EXISTS comments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  post_id INTEGER NOT NULL,
  user_id INTEGER NOT NULL,
  parent_id INTEGER DEFAULT NULL,
  body TEXT NOT NULL,
  score INTEGER NOT NULL DEFAULT 1,
  is_removed INTEGER NOT NULL DEFAULT 0,
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_comments_post ON comments(post_id, parent_id, created_at);
CREATE INDEX IF NOT EXISTS idx_comments_post_score ON comments(post_id, score DESC, created_at);
CREATE INDEX IF NOT EXISTS idx_comments_user ON comments(user_id, created_at);

CREATE TABLE IF NOT EXISTS votes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  target_type VARCHAR(10) NOT NULL,
  target_id INTEGER NOT NULL,
  value INTEGER NOT NULL,
  created_at INTEGER UNSIGNED NOT NULL,
  UNIQUE (user_id, target_type, target_id)
);
CREATE INDEX IF NOT EXISTS idx_votes_target ON votes(target_type, target_id);

CREATE TABLE IF NOT EXISTS saved_posts (
  user_id INTEGER NOT NULL,
  post_id INTEGER NOT NULL,
  created_at INTEGER UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, post_id)
);

CREATE TABLE IF NOT EXISTS hidden_posts (
  user_id INTEGER NOT NULL,
  post_id INTEGER NOT NULL,
  created_at INTEGER UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, post_id)
);

CREATE TABLE IF NOT EXISTS messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  from_user_id INTEGER NOT NULL,
  to_user_id INTEGER NOT NULL,
  subject VARCHAR(200) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  read_at INTEGER UNSIGNED DEFAULT NULL,
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_messages_to ON messages(to_user_id, read_at, created_at);
CREATE INDEX IF NOT EXISTS idx_messages_from ON messages(from_user_id, created_at);

CREATE TABLE IF NOT EXISTS notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  type VARCHAR(24) NOT NULL,
  text VARCHAR(300) NOT NULL,
  link VARCHAR(255) NOT NULL,
  read_at INTEGER UNSIGNED DEFAULT NULL,
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id, read_at, created_at);

CREATE TABLE IF NOT EXISTS reports (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reporter_id INTEGER NOT NULL,
  target_type VARCHAR(10) NOT NULL,
  target_id INTEGER NOT NULL,
  reason VARCHAR(300) NOT NULL,
  community_id INTEGER DEFAULT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'open',
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_reports_status ON reports(status, created_at);
CREATE INDEX IF NOT EXISTS idx_reports_target ON reports(target_type, target_id);
CREATE INDEX IF NOT EXISTS idx_reports_community ON reports(community_id, status);

CREATE TABLE IF NOT EXISTS rate_limits (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  bucket VARCHAR(120) NOT NULL,
  created_at INTEGER UNSIGNED NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_rate_bucket ON rate_limits(bucket, created_at);
CREATE INDEX IF NOT EXISTS idx_rate_created ON rate_limits(created_at);

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(64) PRIMARY KEY,
  setting_value TEXT NOT NULL
);
