<?php
/**
 * talknook - data access layer.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 *
 * Every query uses prepared statements. LIMIT/OFFSET values are cast to int
 * before interpolation because MySQL native prepares cannot bind them.
 */

declare(strict_types=1);

final class Store
{
    /** Dialect-safe INSERT IGNORE for MySQL / SQLite. */
    private static function insertIgnore(string $sql, array $params): void
    {
        if (Database::driver() === 'mysql') {
            $sql = preg_replace('/^INSERT OR IGNORE\b/', 'INSERT IGNORE', $sql) ?? $sql;
        }
        Database::run($sql, $params);
    }

    /* ------------------------------ users ------------------------------ */

    public static function user(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function userByUsername(string $username): ?array
    {
        return Database::one('SELECT * FROM users WHERE username = ?', [$username]);
    }

    public static function userByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function createUser(array $data): int
    {
        Database::run(
            'INSERT INTO users (username, email, password_hash, karma, role, bio, must_change_password, session_version, created_at) VALUES (?, ?, ?, 0, ?, ?, ?, 0, ?)',
            [
                $data['username'], $data['email'], $data['password_hash'], $data['role'], $data['bio'],
                !empty($data['must_change_password']) ? 1 : 0, $data['created_at'],
            ]
        );
        return (int)Database::pdo()->lastInsertId();
    }

    public static function updatePasswordHash(int $id, string $hash, bool $bumpSession = true): void
    {
        if ($bumpSession) {
            Database::run(
                'UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1 WHERE id = ?',
                [$hash, $id]
            );
        } else {
            Database::run(
                'UPDATE users SET password_hash = ? WHERE id = ?',
                [$hash, $id]
            );
        }
    }

    public static function updateProfile(int $id, string $bio): void
    {
        Database::run('UPDATE users SET bio = ? WHERE id = ?', [mb_substr($bio, 0, 500), $id]);
    }

    public static function setUserRole(int $id, string $role): bool
    {
        if (!in_array($role, ['user', 'moderator', 'admin'], true)) {
            return false;
        }
        $pdo = Database::pdo();
        $managed = !$pdo->inTransaction();
        if ($managed) {
            if (Database::driver() === 'sqlite') {
                $pdo->exec('BEGIN IMMEDIATE');
            } else {
                $pdo->beginTransaction();
            }
        }
        try {
            $target = Database::one('SELECT id, role FROM users WHERE id = ?' . (Database::driver() === 'mysql' ? ' FOR UPDATE' : ''), [$id]);
            if ($target === null) {
                if ($managed) { $pdo->rollBack(); }
                return false;
            }
            if ((string)$target['role'] === 'admin' && $role !== 'admin') {
                $adminCount = (int)Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin'" . (Database::driver() === 'mysql' ? ' FOR UPDATE' : ''));
                if ($adminCount <= 1) {
                    if ($managed) { $pdo->rollBack(); }
                    return false;
                }
            }
            Database::run('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
            if ($managed) { $pdo->commit(); }
            return true;
        } catch (Throwable $e) {
            if ($managed && $pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    public static function allUsers(int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        return Database::all('SELECT id, username, email, role, karma, created_at FROM users ORDER BY id DESC LIMIT ' . $limit);
    }

    /* --------------------------- rate limiting -------------------------- */

    public static function rateLimit(string $bucket, int $limit, int $windowSeconds): bool
    {
        $now = now();
        $cutoff = $now - $windowSeconds;
        Database::run('DELETE FROM rate_limits WHERE bucket = ? AND created_at <= ?', [$bucket, $cutoff]);
        if (random_int(1, 100) === 1) {
            Database::run('DELETE FROM rate_limits WHERE created_at < ?', [$now - 86400]);
        }
        $count = (int)Database::value(
            'SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > ?',
            [$bucket, $cutoff]
        );
        if ($count >= $limit) {
            return false;
        }
        Database::run('INSERT INTO rate_limits (bucket, created_at) VALUES (?, ?)', [$bucket, $now]);
        return true;
    }

    /* --------------------------- communities ---------------------------- */

    public static function communities(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        return Database::all(
            'SELECT c.* FROM communities c ORDER BY c.members DESC, c.created_at ASC LIMIT ' . $limit
        );
    }

    public static function communityBySlug(string $slug): ?array
    {
        return Database::one('SELECT * FROM communities WHERE slug = ?', [$slug]);
    }

    public static function communityById(int $id): ?array
    {
        return Database::one('SELECT * FROM communities WHERE id = ?', [$id]);
    }

    public static function createCommunity(array $data): int
    {
        Database::run(
            'INSERT INTO communities (slug, title, description, creator_id, created_at) VALUES (?, ?, ?, ?, ?)',
            [$data['slug'], $data['title'], $data['description'], $data['creator_id'], $data['created_at']]
        );
        $id = (int)Database::pdo()->lastInsertId();
        self::addModerator($id, (int)$data['creator_id']);
        return $id;
    }

    public static function isModerator(int $communityId, int $userId): bool
    {
        return Database::value(
            'SELECT 1 FROM moderators WHERE community_id = ? AND user_id = ?',
            [$communityId, $userId]
        ) !== false;
    }

    public static function addModerator(int $communityId, int $userId): void
    {
        self::insertIgnore(
            'INSERT OR IGNORE INTO moderators (community_id, user_id, created_at) VALUES (?, ?, ?)',
            [$communityId, $userId, now()]
        );
    }

    public static function subscribe(int $communityId, int $userId, bool $on): void
    {
        if ($on) {
            $existed = Database::value(
                'SELECT 1 FROM subscriptions WHERE user_id = ? AND community_id = ?',
                [$userId, $communityId]
            ) !== false;
            self::insertIgnore(
                'INSERT OR IGNORE INTO subscriptions (user_id, community_id, created_at) VALUES (?, ?, ?)',
                [$userId, $communityId, now()]
            );
            if (!$existed) {
                Database::run('UPDATE communities SET members = members + 1 WHERE id = ?', [$communityId]);
            }
        } else {
            $existed = Database::value(
                'SELECT 1 FROM subscriptions WHERE user_id = ? AND community_id = ?',
                [$userId, $communityId]
            ) !== false;
            Database::run('DELETE FROM subscriptions WHERE user_id = ? AND community_id = ?', [$userId, $communityId]);
            if ($existed) {
                Database::run('UPDATE communities SET members = CASE WHEN members > 0 THEN members - 1 ELSE 0 END WHERE id = ?', [$communityId]);
            }
        }
    }

    public static function isSubscribed(int $communityId, int $userId): bool
    {
        return Database::value(
            'SELECT 1 FROM subscriptions WHERE user_id = ? AND community_id = ?',
            [$userId, $communityId]
        ) !== false;
    }

    /* ------------------------------- feed ------------------------------- */

    public static function feed(string $sort, ?int $communityId, ?int $userId, int $limit, int $offset, ?int $viewerId = null): array
    {
        $where = ['p.is_removed = 0'];
        $params = [];

        if ($communityId !== null) {
            $where[] = 'p.community_id = ?';
            $params[] = $communityId;
        }
        if ($userId !== null) {
            $where[] = 'p.user_id = ?';
            $params[] = $userId;
        }
        if ($viewerId !== null) {
            $where[] = 'NOT EXISTS (SELECT 1 FROM hidden_posts h WHERE h.user_id = ? AND h.post_id = p.id)';
            $params[] = $viewerId;
        }

        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $select = 'p.id, p.community_id, p.user_id, p.title, SUBSTR(p.body, 1, 320) AS body, p.url, p.image_path, p.kind, p.score, p.comment_count, p.is_removed, p.created_at, c.slug AS community_slug, c.title AS community_title, u.username AS author';
        $joins = ' JOIN communities c ON c.id = p.community_id JOIN users u ON u.id = p.user_id ';

        if ($viewerId !== null) {
            $select .= ', v.value AS my_vote, CASE WHEN sp.post_id IS NULL THEN 0 ELSE 1 END AS saved';
            $joins .= " LEFT JOIN votes v ON v.user_id = ? AND v.target_type = 'post' AND v.target_id = p.id";
            $joins .= ' LEFT JOIN saved_posts sp ON sp.user_id = ? AND sp.post_id = p.id';
        } else {
            $select .= ', NULL AS my_vote, 0 AS saved';
        }

        $tailParams = $viewerId !== null ? [$viewerId, $viewerId] : [];

        if ($sort === 'hot') {
            // Bound the candidate set with the created_at index, then sort only those rows.
            $candidate = 'SELECT p.id FROM posts p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.created_at DESC LIMIT 500';
            $order = '(p.score + 1.0) / ((((' . now() . ' - p.created_at) / 3600.0) + 2.0)) DESC, p.created_at DESC';
            $sql = 'SELECT ' . $select . ' FROM (' . $candidate . ') cand JOIN posts p ON p.id = cand.id'
                . $joins . ' ORDER BY ' . $order . ' LIMIT ' . $limit . ' OFFSET ' . $offset;
            return Database::all($sql, array_merge($params, $tailParams));
        }

        $order = $sort === 'top' ? 'p.score DESC, p.created_at DESC' : 'p.created_at DESC';
        $sql = 'SELECT ' . $select . ' FROM posts p' . $joins
            . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT ' . $limit . ' OFFSET ' . $offset;

        return Database::all($sql, array_merge($tailParams, $params));
    }

    public static function feedCount(?int $communityId, ?int $userId, ?int $viewerId = null, bool $hotCap = false): int
    {
        $where = ['p.is_removed = 0'];
        $params = [];
        if ($communityId !== null) {
            $where[] = 'p.community_id = ?';
            $params[] = $communityId;
        }
        if ($userId !== null) {
            $where[] = 'p.user_id = ?';
            $params[] = $userId;
        }

        if ($viewerId !== null) {
            $sql = 'SELECT COUNT(*) FROM posts p
                 LEFT JOIN hidden_posts h ON h.user_id = ? AND h.post_id = p.id
                 WHERE h.post_id IS NULL AND ' . implode(' AND ', $where);
            $countParams = array_merge([$viewerId], $params);
        } else {
            $sql = 'SELECT COUNT(*) FROM posts p WHERE ' . implode(' AND ', $where);
            $countParams = $params;
        }

        if ($hotCap) {
            $inner = str_replace('SELECT COUNT(*) FROM', 'SELECT 1 FROM', $sql) . ' ORDER BY p.created_at DESC LIMIT 500';
            return (int)Database::value('SELECT COUNT(*) FROM (' . $inner . ') c', $countParams);
        }
        return (int)Database::value($sql, $countParams);
    }

    public static function post(int $id): ?array
    {
        return Database::one(
            'SELECT p.*, c.slug AS community_slug, c.title AS community_title, u.username AS author
             FROM posts p
             JOIN communities c ON c.id = p.community_id
             JOIN users u ON u.id = p.user_id
             WHERE p.id = ?',
            [$id]
        );
    }

    public static function createPost(array $data): int
    {
        Database::run(
            'INSERT INTO posts (community_id, user_id, title, body, url, image_path, kind, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['community_id'], $data['user_id'], $data['title'], $data['body'],
                $data['url'], $data['image_path'], $data['kind'], $data['created_at'],
            ]
        );
        return (int)Database::pdo()->lastInsertId();
    }

    public static function setPostRemoved(int $id, bool $removed): void
    {
        Database::run('UPDATE posts SET is_removed = ? WHERE id = ?', [$removed ? 1 : 0, $id]);
    }

    /* ------------------------------ comments ---------------------------- */

    public static function comments(int $postId, int $limit = 300): array
    {
        $limit = max(1, min(500, $limit));
        return Database::all(
            'SELECT co.*, u.username, u.karma
             FROM comments co JOIN users u ON u.id = co.user_id
             WHERE co.post_id = ? ORDER BY co.parent_id ASC, co.score DESC, co.created_at ASC LIMIT ' . $limit,
            [$postId]
        );
    }

    /** One query for every vote the viewer cast on a set of comments. */
    public static function userVotes(int $userId, string $type, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
        if ($ids === [] || !in_array($type, ['post', 'comment'], true)) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::all(
            'SELECT target_id, value FROM votes WHERE user_id = ? AND target_type = ? AND target_id IN (' . $marks . ')',
            array_merge([$userId, $type], $ids)
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['target_id']] = (int)$row['value'];
        }
        return $map;
    }

    public static function comment(int $id): ?array
    {
        return Database::one('SELECT * FROM comments WHERE id = ?', [$id]);
    }

    public static function createComment(array $data): int
    {
        Database::run(
            'INSERT INTO comments (post_id, user_id, parent_id, body, created_at) VALUES (?, ?, ?, ?, ?)',
            [$data['post_id'], $data['user_id'], $data['parent_id'], $data['body'], $data['created_at']]
        );
        $id = (int)Database::pdo()->lastInsertId();
        Database::run('UPDATE posts SET comment_count = comment_count + 1 WHERE id = ?', [$data['post_id']]);
        return $id;
    }

    public static function setCommentRemoved(int $id, bool $removed): void
    {
        $comment = self::comment($id);
        if ($comment === null) {
            return;
        }
        $wasRemoved = (int)$comment['is_removed'] === 1;
        if ($wasRemoved === $removed) {
            return;
        }
        Database::run('UPDATE comments SET is_removed = ? WHERE id = ?', [$removed ? 1 : 0, $id]);
        $delta = $removed ? -1 : 1;
        Database::run(
            'UPDATE posts SET comment_count = CASE WHEN comment_count + ? > 0 THEN comment_count + ? ELSE 0 END WHERE id = ?',
            [$delta, $delta, (int)$comment['post_id']]
        );
    }

    /* -------------------------------- votes ----------------------------- */

    public static function userVote(int $userId, string $type, int $targetId): int
    {
        $value = Database::value(
            'SELECT value FROM votes WHERE user_id = ? AND target_type = ? AND target_id = ?',
            [$userId, $type, $targetId]
        );
        return $value === false ? 0 : (int)$value;
    }

    public static function vote(int $userId, string $type, int $targetId, int $value): void
    {
        if (!in_array($type, ['post', 'comment'], true) || !in_array($value, [-1, 1], true)) {
            return;
        }

        $pdo = Database::pdo();
        if (Database::driver() === 'sqlite') {
            $pdo->exec('BEGIN IMMEDIATE');
        } else {
            $pdo->beginTransaction();
        }
        try {
            $table = $type === 'post' ? 'posts' : 'comments';
            $lock = Database::driver() === 'mysql' ? ' FOR UPDATE' : '';
            $target = Database::one('SELECT user_id AS uid, is_removed FROM ' . $table . ' WHERE id = ?' . $lock, [$targetId]);
            if ($target === null || (int)$target['is_removed'] === 1) {
                $pdo->rollBack();
                return;
            }

            $voteLock = Database::driver() === 'mysql' ? ' FOR UPDATE' : '';
            $existing = Database::value(
                'SELECT value FROM votes WHERE user_id = ? AND target_type = ? AND target_id = ?' . $voteLock,
                [$userId, $type, $targetId]
            );

            $delta = 0;
            if ($existing === false) {
                Database::run(
                    'INSERT INTO votes (user_id, target_type, target_id, value, created_at) VALUES (?, ?, ?, ?, ?)',
                    [$userId, $type, $targetId, $value, now()]
                );
                $delta = $value;
            } elseif ((int)$existing === $value) {
                Database::run(
                    'DELETE FROM votes WHERE user_id = ? AND target_type = ? AND target_id = ?',
                    [$userId, $type, $targetId]
                );
                $delta = -$value;
            } else {
                Database::run(
                    'UPDATE votes SET value = ? WHERE user_id = ? AND target_type = ? AND target_id = ?',
                    [$value, $userId, $type, $targetId]
                );
                $delta = $value - (int)$existing;
            }

            if ($delta !== 0) {
                Database::run('UPDATE ' . $table . ' SET score = score + ? WHERE id = ?', [$delta, $targetId]);
                Database::run('UPDATE users SET karma = karma + ? WHERE id = ?', [$delta, (int)$target['uid']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /* -------------------------- saved / hidden -------------------------- */

    public static function toggleSave(int $userId, int $postId): bool
    {
        $exists = Database::value('SELECT 1 FROM saved_posts WHERE user_id = ? AND post_id = ?', [$userId, $postId]);
        if ($exists === false) {
            Database::run('INSERT INTO saved_posts (user_id, post_id, created_at) VALUES (?, ?, ?)', [$userId, $postId, now()]);
            return true;
        }
        Database::run('DELETE FROM saved_posts WHERE user_id = ? AND post_id = ?', [$userId, $postId]);
        return false;
    }

    public static function toggleHide(int $userId, int $postId): bool
    {
        $exists = Database::value('SELECT 1 FROM hidden_posts WHERE user_id = ? AND post_id = ?', [$userId, $postId]);
        if ($exists === false) {
            Database::run('INSERT INTO hidden_posts (user_id, post_id, created_at) VALUES (?, ?, ?)', [$userId, $postId, now()]);
            return true;
        }
        Database::run('DELETE FROM hidden_posts WHERE user_id = ? AND post_id = ?', [$userId, $postId]);
        return false;
    }

    public static function isSaved(int $userId, int $postId): bool
    {
        return Database::value('SELECT 1 FROM saved_posts WHERE user_id = ? AND post_id = ?', [$userId, $postId]) !== false;
    }

    public static function savedPosts(int $userId, int $limit = 25, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        return Database::all(
            'SELECT p.id, p.community_id, p.user_id, p.title, SUBSTR(p.body, 1, 320) AS body, p.url, p.image_path, p.kind, p.score, p.comment_count, p.is_removed, p.created_at, c.slug AS community_slug, c.title AS community_title, u.username AS author,
                    v.value AS my_vote, 1 AS saved
             FROM saved_posts s JOIN posts p ON p.id = s.post_id
             JOIN communities c ON c.id = p.community_id JOIN users u ON u.id = p.user_id
             LEFT JOIN votes v ON v.user_id = ? AND v.target_type = \'post\' AND v.target_id = p.id
             WHERE s.user_id = ? AND p.is_removed = 0 ORDER BY s.created_at DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            [$userId, $userId]
        );
    }

    public static function savedCount(int $userId): int
    {
        return (int)Database::value(
            'SELECT COUNT(*) FROM saved_posts s JOIN posts p ON p.id = s.post_id WHERE s.user_id = ? AND p.is_removed = 0',
            [$userId]
        );
    }

    /* ------------------------------ messages ---------------------------- */

    public static function sendMessage(int $from, int $to, string $subject, string $body): int
    {
        Database::run(
            'INSERT INTO messages (from_user_id, to_user_id, subject, body, created_at) VALUES (?, ?, ?, ?, ?)',
            [$from, $to, mb_substr($subject, 0, 200), $body, now()]
        );
        $id = (int)Database::pdo()->lastInsertId();
        self::notify($to, 'message', 'New message from ' . (string)(self::user($from)['username'] ?? 'someone'), '/inbox?view=' . $id);
        return $id;
    }

    public static function messages(int $userId, int $limit = 30): array
    {
        $limit = max(1, min(50, $limit));
        $sql = 'SELECT m.id, m.from_user_id, m.to_user_id, m.subject, SUBSTR(m.body, 1, 120) AS body, m.read_at, m.created_at, f.username AS from_name, t.username AS to_name FROM (
                  SELECT id, from_user_id, to_user_id, subject, body, read_at, created_at FROM messages WHERE from_user_id = ? ORDER BY created_at DESC LIMIT ' . $limit . '
                  UNION ALL
                  SELECT id, from_user_id, to_user_id, subject, body, read_at, created_at FROM messages WHERE to_user_id = ? ORDER BY created_at DESC LIMIT ' . $limit . '
                ) m
                JOIN users f ON f.id = m.from_user_id JOIN users t ON t.id = m.to_user_id
                ORDER BY m.created_at DESC LIMIT ' . $limit;
        return Database::all($sql, [$userId, $userId]);
    }

    public static function message(int $id, int $userId): ?array
    {
        return Database::one(
            'SELECT m.*, f.username AS from_name, t.username AS to_name
             FROM messages m JOIN users f ON f.id = m.from_user_id JOIN users t ON t.id = m.to_user_id
             WHERE m.id = ? AND (m.from_user_id = ? OR m.to_user_id = ?)',
            [$id, $userId, $userId]
        );
    }

    public static function markMessageRead(int $id, int $userId): void
    {
        Database::run('UPDATE messages SET read_at = ? WHERE id = ? AND to_user_id = ?', [now(), $id, $userId]);
        unset($_SESSION['unread_cache']);
    }

    public static function unreadMessages(int $userId): int
    {
        return (int)Database::value('SELECT COUNT(*) FROM messages WHERE to_user_id = ? AND read_at IS NULL', [$userId]);
    }

    /* ---------------------------- notifications ------------------------- */

    public static function notify(int $userId, string $type, string $text, string $link): void
    {
        $safeLink = '/';
        $link = trim($link);
        if ($link !== '' && str_starts_with($link, '/') && !str_starts_with($link, '//')) {
            $safeLink = $link;
        }
        Database::run(
            'INSERT INTO notifications (user_id, type, text, link, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, mb_substr($type, 0, 24), mb_substr($text, 0, 300), mb_substr($safeLink, 0, 255), now()]
        );
        unset($_SESSION['unread_cache']);
    }

    public static function notifications(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        return Database::all(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    public static function unreadNotifications(int $userId): int
    {
        return (int)Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function markNotificationsRead(int $userId): void
    {
        Database::run('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [now(), $userId]);
        unset($_SESSION['unread_cache']);
    }

    /* ------------------------------- reports ---------------------------- */

    public static function report(int $reporterId, string $type, int $targetId, string $reason, ?int $communityId = null): void
    {
        if (!in_array($type, ['post', 'comment'], true)) {
            return;
        }
        Database::run(
            'INSERT INTO reports (reporter_id, target_type, target_id, reason, community_id, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$reporterId, $type, $targetId, mb_substr($reason, 0, 300), $communityId, now()]
        );
    }

    /** Admins see every report; moderators see only reports for communities they moderate. */
    public static function reports(bool $openOnly = true, ?int $moderatorId = null): array
    {
        $where = [];
        $params = [];
        if ($openOnly) {
            $where[] = "r.status = 'open'";
        }
        if ($moderatorId !== null) {
            $where[] = 'EXISTS (SELECT 1 FROM moderators m WHERE m.community_id = r.community_id AND m.user_id = ?)';
            $params[] = $moderatorId;
        }
        $clause = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        return Database::all(
            'SELECT r.*, u.username AS reporter, co.slug AS community_slug,
                    CASE r.target_type WHEN \'post\' THEN p.title ELSE c.body END AS excerpt
             FROM reports r JOIN users u ON u.id = r.reporter_id
             LEFT JOIN posts p ON r.target_type = \'post\' AND p.id = r.target_id
             LEFT JOIN comments c ON r.target_type = \'comment\' AND c.id = r.target_id
             LEFT JOIN communities co ON co.id = r.community_id
             ' . $clause . ' ORDER BY r.created_at DESC LIMIT 100',
            $params
        );
    }

    public static function reportById(int $id): ?array
    {
        return Database::one('SELECT * FROM reports WHERE id = ?', [$id]);
    }

    public static function resolveReport(int $id, string $status): void
    {
        if (!in_array($status, ['resolved', 'dismissed'], true)) {
            return;
        }
        Database::run('UPDATE reports SET status = ? WHERE id = ?', [$status, $id]);
    }

    /* ------------------------------- search ----------------------------- */

    public static function search(string $query, int $limit = 25, int $offset = 0, ?int $viewerId = null): array
    {
        $query = trim($query);
        if ($query === '' || mb_strlen($query) < 2) {
            return [];
        }
        $query = mb_substr($query, 0, 100);
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query) . '%';
        $limit = max(1, min(25, $limit));
        $offset = max(0, min(200, $offset));

        $select = 'p.id, p.community_id, p.user_id, p.title, SUBSTR(p.body, 1, 320) AS body, p.url, p.image_path, p.kind, p.score, p.comment_count, p.is_removed, p.created_at, c.slug AS community_slug, c.title AS community_title, u.username AS author';
        $joins = ' JOIN communities c ON c.id = p.community_id JOIN users u ON u.id = p.user_id ';
        $params = [];
        if ($viewerId !== null) {
            $select .= ', v.value AS my_vote, CASE WHEN sp.post_id IS NULL THEN 0 ELSE 1 END AS saved';
            $joins .= " LEFT JOIN votes v ON v.user_id = ? AND v.target_type = 'post' AND v.target_id = p.id";
            $joins .= ' LEFT JOIN saved_posts sp ON sp.user_id = ? AND sp.post_id = p.id';
            $params[] = $viewerId;
            $params[] = $viewerId;
        } else {
            $select .= ', NULL AS my_vote, 0 AS saved';
        }
        $params[] = $like;
        $params[] = $like;
        $where = "p.is_removed = 0 AND (p.title LIKE ? ESCAPE '!' OR p.body LIKE ? ESCAPE '!')";

        return Database::all(
            'SELECT ' . $select . ' FROM posts p' . $joins . ' WHERE ' . $where
            . ' ORDER BY p.created_at DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    public static function adminCount(): int
    {
        return (int)Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    }

    public static function markMustChangePasswordDone(int $id): void
    {
        Database::run('UPDATE users SET must_change_password = 0 WHERE id = ?', [$id]);
    }

    public static function stats(): array
    {
        return [
            'users' => (int)Database::value('SELECT COUNT(*) FROM users'),
            'posts' => (int)Database::value('SELECT COUNT(*) FROM posts'),
            'comments' => (int)Database::value('SELECT COUNT(*) FROM comments'),
            'reports' => (int)Database::value("SELECT COUNT(*) FROM reports WHERE status = 'open'"),
        ];
    }
}
