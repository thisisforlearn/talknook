<?php
/**
 * talknook - authentication and authorisation.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 */

declare(strict_types=1);

final class Auth
{
    private static ?array $currentUser = null;

    public static function id(): ?int
    {
        $id = $_SESSION['uid'] ?? null;
        return is_int($id) ? $id : null;
    }

    public static function user(): ?array
    {
        if (self::$currentUser !== null) {
            return self::$currentUser;
        }
        $id = self::id();
        if ($id === null) {
            return null;
        }
        $user = Store::user($id);
        if ($user === null) {
            $_SESSION = [];
            return null;
        }
        $sessionVersion = $_SESSION['ver'] ?? null;
        if ($sessionVersion !== null && (int)$sessionVersion !== (int)$user['session_version']) {
            $_SESSION = [];
            return null;
        }
        self::$currentUser = $user;
        return self::$currentUser;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && $user['role'] === 'admin';
    }

    public static function isModerator(int $communityId): bool
    {
        if (self::isAdmin()) {
            return true;
        }
        $uid = self::id();
        if ($uid === null) {
            return false;
        }
        return Store::isModerator($communityId, $uid);
    }

    public static function requireLogin(): void
    {
        if (self::id() === null) {
            flash('Please sign in to continue.', 'warn');
            redirect('/login');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            abort(403, 'Admin access required.');
        }
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['csrf'];
    }

    public static function checkCsrf(): void
    {
        if (!is_post()) {
            return;
        }
        $token = (string)($_POST['csrf'] ?? '');
        if (!hash_equals(self::csrfToken(), $token)) {
            http_response_code(419);
            abort(419, 'Your session expired. Please try again.');
        }
    }

    public static function attempt(string $username, string $password): bool
    {
        $bucket = 'login:' . ip_key() . ':' . strtolower(substr($username, 0, 32));
        if (!Store::rateLimit($bucket, 6, 300)) {
            flash('Too many attempts. Please wait five minutes.', 'error');
            return false;
        }

        $user = Store::userByUsername($username);
        // Fixed dummy hash keeps the timing similar for unknown usernames.
        $dummy = '$2y$10$C6UzMDM.H6dfI/f/IKcEe.1n7YQzGJ8vYZ6m3n1Z8oVzq9y7y1KqW';
        $hash = $user !== null ? (string)$user['password_hash'] : $dummy;
        $valid = password_verify($password, $hash);
        if ($user === null || !$valid) {
            flash('Invalid username or password.', 'error');
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        $_SESSION['ver'] = (int)$user['session_version'];
        $_SESSION['must_change'] = (int)$user['must_change_password'] === 1;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$currentUser = null;

        if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
            Store::updatePasswordHash((int)$user['id'], password_hash($password, PASSWORD_DEFAULT), false);
        }
        return true;
    }

    public static function register(string $username, string $email, string $password): bool
    {
        $username = trim($username);
        $email = trim($email);

        if (!valid_username($username)) {
            flash('Username must be 3-32 characters: letters, numbers and underscore only.', 'error');
            return false;
        }
        if (strlen($password) < 10) {
            flash('Password must be at least 10 characters.', 'error');
            return false;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Please enter a valid email address.', 'error');
            return false;
        }
        if (!Store::rateLimit('register:' . ip_key(), 5, 3600)) {
            flash('Too many registrations from this network. Please wait an hour.', 'error');
            return false;
        }
        if (Store::userByUsername($username) !== null) {
            flash('That username is already taken.', 'error');
            return false;
        }
        if (Store::userByEmail($email) !== null) {
            flash('That email is already registered.', 'error');
            return false;
        }

        $id = Store::createUser([
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
            'bio' => '',
            'created_at' => now(),
        ]);

        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        $_SESSION['ver'] = 0;
        $_SESSION['must_change'] = false;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$currentUser = null;
        return true;
    }

    public static function changePassword(string $current, string $new, string $confirm): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        if (!password_verify($current, (string)$user['password_hash'])) {
            flash('Current password is incorrect.', 'error');
            return false;
        }
        if (strlen($new) < 10 || $new !== $confirm) {
            flash('New password must be at least 10 characters and both entries must match.', 'error');
            return false;
        }
        Store::updatePasswordHash((int)$user['id'], password_hash($new, PASSWORD_DEFAULT));
        session_regenerate_id(true);
        $fresh = Store::user((int)$user['id']);
        $_SESSION['uid'] = (int)$user['id'];
        $_SESSION['ver'] = $fresh !== null ? (int)$fresh['session_version'] : (int)$user['session_version'] + 1;
        $_SESSION['must_change'] = false;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$currentUser = null;
        flash('Password updated.', 'success');
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        self::$currentUser = null;
    }
}
