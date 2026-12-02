<?php
/**
 * talknook - front controller and request dispatch.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 */

declare(strict_types=1);

final class Router
{
    public static function dispatch(): void
    {
        $config = $GLOBALS['talknook_config'] ?? null;
        if (!is_array($config)) {
            http_response_code(503);
            render('install_needed', [], 'Install');
            return;
        }

        Auth::checkCsrf();
        $path = request_path();
        $parts = array_values(array_filter(explode('/', $path), static fn($p) => $p !== ''));

        // Explicit override used by the .htaccess ErrorDocument directive.
        if (($_GET['r'] ?? '') === 'notfound') {
            abort(404, 'That page does not exist.');
        }

        $route = $parts[0] ?? '';

        // A requested initial admin credential must be rotated before use.
        if (!empty($_SESSION['must_change']) && !in_array($route, ['settings', 'logout'], true)) {
            flash('Set a new password before continuing.', 'warn');
            redirect('/settings');
        }

        if (is_post()) {
            self::handlePost($parts);
            return;
        }


        switch ($route) {
            case '':
                self::home();
                break;
            case 'c':
                self::community($parts[1] ?? '');
                break;
            case 'p':
                self::post(isset($parts[1]) ? (int)$parts[1] : 0);
                break;
            case 'u':
                self::profile($parts[1] ?? '');
                break;
            case 'login':
                render('login', [], 'Sign in');
                break;
            case 'register':
                render('register', [], 'Create account');
                break;
            case 'submit':
                Auth::requireLogin();
                $slug = isset($_GET['community']) ? (string)$_GET['community'] : '';
                render('submit', ['communities' => Store::communities(100), 'preset' => $slug], 'Create post');
                break;
            case 'new':
                Auth::requireLogin();
                render('create_community', [], 'Create community');
                break;
            case 'search':
                self::search();
                break;
            case 'settings':
                Auth::requireLogin();
                render('settings', [], 'Settings');
                break;
            case 'inbox':
                Auth::requireLogin();
                self::inbox();
                break;
            case 'notifications':
                Auth::requireLogin();
                self::notifications();
                break;
            case 'admin':
                Auth::requireAdmin();
                render('admin', [
                    'stats' => Store::stats(),
                    'users' => Store::allUsers(50),
                    'reports' => Store::reports(false),
                    'communities' => Store::communities(100),
                ], 'Admin');
                break;
            case 'report':
                Auth::requireLogin();
                $type = (string)($_GET['type'] ?? 'post');
                $targetId = (int)($_GET['id'] ?? 0);
                $return = self::safeLocalPath((string)($_GET['return'] ?? '/')) ?? '/';
                render('report', ['type' => $type, 'targetId' => $targetId, 'return' => $return], 'Report');
                break;
            case 'reports':
                Auth::requireLogin();
                if (!Auth::isAdmin()) {
                    $hasModCommunity = Database::value(
                        'SELECT 1 FROM moderators WHERE user_id = ? LIMIT 1',
                        [(int)Auth::id()]
                    ) !== false;
                    if (!$hasModCommunity) {
                        abort(403, 'Moderator access required.');
                    }
                }
                render('reports', [
                    'reports' => Store::reports(true, Auth::isAdmin() ? null : (int)Auth::id()),
                ], 'Moderation queue');
                break;
            case 'saved':
                Auth::requireLogin();
                $page = self::page();
                $limit = 25;
                $offset = ($page - 1) * $limit;
                $uid = (int)Auth::id();
                render('saved', [
                    'posts' => Store::savedPosts($uid, $limit, $offset),
                    'page' => $page,
                    'pages' => max(1, (int)ceil(Store::savedCount($uid) / $limit)),
                ], 'Saved posts');
                break;
            case 'notfound':
                abort(404, 'That page does not exist.');
                break;
            default:
                abort(404, 'That page does not exist.');
        }
    }

    private static function handlePost(array $parts): void
    {
        $route = $parts[0] ?? '';
        switch ($route) {
            case 'login':
                if (Auth::attempt((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''))) {
                    flash('Welcome back.', 'success');
                    redirect('/');
                }
                render('login', [], 'Sign in');
                break;
            case 'register':
                if (Auth::register(
                    (string)($_POST['username'] ?? ''),
                    (string)($_POST['email'] ?? ''),
                    (string)($_POST['password'] ?? '')
                )) {
                    flash('Account created. Welcome to talknook.', 'success');
                    redirect('/');
                }
                render('register', [], 'Create account');
                break;
            case 'logout':
                Auth::logout();
                redirect('/');
                break;
            case 'settings':
                Auth::requireLogin();
                $user = Auth::user();
                if (isset($_POST['bio'])) {
                    Store::updateProfile((int)$user['id'], (string)$_POST['bio']);
                    flash('Profile updated.', 'success');
                }
                if (isset($_POST['current_password'], $_POST['new_password'], $_POST['confirm_password'])) {
                    Auth::changePassword(
                        (string)$_POST['current_password'],
                        (string)$_POST['new_password'],
                        (string)$_POST['confirm_password']
                    );
                }
                self::back('/settings');
                break;
            case 'submit':
                self::createPost();
                break;
            case 'comment':
                self::createComment();
                break;
            case 'vote':
                self::vote();
                break;
            case 'subscribe':
                self::subscribe();
                break;
            case 'save':
                Auth::requireLogin();
                $postId = (int)($_POST['post_id'] ?? 0);
                if (Store::post($postId) === null) {
                    abort(404, 'Post not found.');
                }
                $on = Store::toggleSave((int)Auth::id(), $postId);
                flash($on ? 'Post saved.' : 'Post removed from saved.', 'info');
                self::back('/p/' . $postId);
                break;
            case 'hide':
                Auth::requireLogin();
                $postId = (int)($_POST['post_id'] ?? 0);
                if (Store::post($postId) === null) {
                    abort(404, 'Post not found.');
                }
                Store::toggleHide((int)Auth::id(), $postId);
                flash('Feed preference updated.', 'info');
                self::back('/');
                break;
            case 'report':
                self::report();
                break;
            case 'new':
                self::createCommunity();
                break;
            case 'message':
                self::sendMessage();
                break;
            case 'notifications':
                Auth::requireLogin();
                Store::markNotificationsRead((int)Auth::id());
                flash('Notifications marked as read.', 'success');
                self::back('/notifications');
                break;
            case 'moderate':
                self::moderate();
                break;
            default:
                abort(404, 'Unknown action.');
        }
    }

    /* ------------------------------ GET -------------------------------- */

    private static function home(): void
    {
        $sort = self::sort();
        $user = Auth::user();
        $page = self::page();
        $limit = 25;
        $offset = ($page - 1) * $limit;
        $communityId = null;
        $userId = null;

        if (isset($_GET['community'])) {
            $community = Store::communityBySlug((string)$_GET['community']);
            $communityId = $community !== null ? (int)$community['id'] : null;
        }

        $posts = Store::feed($sort, $communityId, $userId, $limit, $offset, $user !== null ? (int)$user['id'] : null);
        $total = Store::feedCount($communityId, $userId, $user !== null ? (int)$user['id'] : null, $sort === 'hot');

        render('home', [
            'posts' => $posts,
            'sort' => $sort,
            'page' => $page,
            'pages' => max(1, (int)ceil($total / $limit)),
            'communities' => Store::communities(),
        ], 'Home');
    }

    private static function community(string $slug): void
    {
        $community = Store::communityBySlug($slug);
        if ($community === null) {
            abort(404, 'Community not found.');
        }
        $sort = self::sort();
        $page = self::page();
        $limit = 25;
        $offset = ($page - 1) * $limit;
        $user = Auth::user();
        $posts = Store::feed($sort, (int)$community['id'], null, $limit, $offset, $user !== null ? (int)$user['id'] : null);
        $total = Store::feedCount((int)$community['id'], null, $user !== null ? (int)$user['id'] : null, $sort === 'hot');

        render('community', [
            'community' => $community,
            'posts' => $posts,
            'sort' => $sort,
            'page' => $page,
            'pages' => max(1, (int)ceil($total / $limit)),
            'subscribed' => $user !== null && Store::isSubscribed((int)$community['id'], (int)$user['id']),
            'moderator' => $user !== null && Auth::isModerator((int)$community['id']),
            'communities' => Store::communities(),
        ], 'r/' . $community['title']);
    }

    private static function post(int $id): void
    {
        $post = Store::post($id);
        if ($post === null) {
            abort(404, 'Post not found.');
        }
        if ((int)$post['is_removed'] === 1 && !Auth::isModerator((int)$post['community_id'])) {
            abort(404, 'Post not found.');
        }
        $user = Auth::user();
        $comments = Store::comments($id);
        render('post', [
            'post' => $post,
            'comments' => $comments,
            'embed' => !empty($post['url']) ? embed_url((string)$post['url']) : null,
            'vote' => $user !== null ? Store::userVote((int)$user['id'], 'post', $id) : 0,
            'saved' => $user !== null && Store::isSaved((int)$user['id'], $id),
            'moderator' => $user !== null && Auth::isModerator((int)$post['community_id']),
            'communities' => Store::communities(),
        ], (string)$post['title']);
    }

    private static function profile(string $username): void
    {
        $profile = Store::userByUsername($username);
        if ($profile === null) {
            abort(404, 'User not found.');
        }
        $viewer = Auth::user();
        $viewerId = $viewer !== null ? (int)$viewer['id'] : null;
        $page = self::page();
        $limit = 25;
        $offset = ($page - 1) * $limit;
        render('profile', [
            'profile' => $profile,
            'posts' => Store::feed('new', null, (int)$profile['id'], $limit, $offset, $viewerId),
            'page' => $page,
            'pages' => max(1, (int)ceil(Store::feedCount(null, (int)$profile['id'], $viewerId) / $limit)),
            'communities' => Store::communities(),
        ], 'u/' . $profile['username']);
    }

    private static function search(): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $viewer = Auth::user();
        $viewerId = $viewer !== null ? (int)$viewer['id'] : null;
        $posts = [];
        if ($query !== '') {
            if (mb_strlen($query) < 2) {
                flash('Search needs at least 2 characters.', 'warn');
            } elseif (!Store::rateLimit('search:' . ip_key(), 30, 300)) {
                flash('Please slow down before searching again.', 'error');
            } else {
                $posts = Store::search($query, 25, 0, $viewerId);
            }
        }
        render('search', [
            'query' => $query,
            'posts' => $posts,
            'communities' => Store::communities(),
        ], 'Search');
    }

    private static function inbox(): void
    {
        $uid = (int)Auth::id();
        $view = isset($_GET['view']) ? (int)$_GET['view'] : null;
        $opened = $view !== null ? Store::message($view, $uid) : null;
        if ($opened !== null && (int)$opened['to_user_id'] === $uid) {
            Store::markMessageRead($view, $uid);
        }
        render('inbox', [
            'messages' => Store::messages($uid),
            'opened' => $opened,
            'communities' => Store::communities(),
        ], 'Inbox');
    }

    private static function notifications(): void
    {
        render('notifications', [
            'notifications' => Store::notifications((int)Auth::id()),
            'communities' => Store::communities(),
        ], 'Notifications');
    }

    /* ------------------------------ POST ------------------------------- */

    private static function createPost(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $community = Store::communityById((int)($_POST['community_id'] ?? 0));
        $title = trim((string)($_POST['title'] ?? ''));
        $kind = (string)($_POST['kind'] ?? 'text');
        if (!in_array($kind, ['text', 'image', 'link'], true)) {
            $kind = 'text';
        }
        $bodyField = match ($kind) {
            'image' => 'body_image',
            'link' => 'body_link',
            default => 'body_text',
        };
        $body = trim((string)($_POST[$bodyField] ?? $_POST['body'] ?? ''));
        $url = safe_url((string)($_POST['url'] ?? ''));
        $imagePath = null;

        if ($community === null || mb_strlen($title) < 5 || mb_strlen($title) > 300) {
            flash('Choose a community and write a title of at least 5 characters.', 'error');
            self::back('/submit');
        }
        if (!Store::rateLimit('post:' . ip_key(), 12, 600)) {
            flash('Please slow down. You can post again in a few minutes.', 'error');
            self::back('/');
        }

        if ($kind === 'image') {
            $uploaded = self::handleUpload();
            $uploadErr = (int)($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploaded !== null) {
                $imagePath = $uploaded;
            } elseif ($uploadErr !== UPLOAD_ERR_NO_FILE) {
                self::back('/submit');
            } else {
                $external = safe_url((string)($_POST['image_url'] ?? ''));
                if ($external === null) {
                    flash('Upload an image or provide a valid http(s) image link.', 'error');
                    self::back('/submit');
                }
                $imagePath = $external;
            }
            $body = $body !== '' ? $body : '';
        } elseif ($kind === 'link') {
            if ($url === null) {
                flash('Please provide a valid http(s) link.', 'error');
                self::back('/submit');
            }
        } else {
            $kind = 'text';
            if (mb_strlen($body) < 2) {
                flash('Please write something in your post.', 'error');
                self::back('/submit');
            }
            $url = null;
        }

        $id = Store::createPost([
            'community_id' => (int)$community['id'],
            'user_id' => (int)$user['id'],
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'image_path' => $imagePath,
            'kind' => $kind,
            'created_at' => now(),
        ]);
        flash('Post published.', 'success');
        redirect('/p/' . $id);
    }

    private static function handleUpload(): ?string
    {
        if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
            return null;
        }
        $err = (int)($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($err !== UPLOAD_ERR_OK) {
            flash('Image upload failed. Please try a smaller file.', 'error');
            return null;
        }
        $size = (int)($_FILES['image']['size'] ?? 0);
        if ($size < 1 || $size > 4 * 1024 * 1024) {
            flash('Image must be between 1 byte and 4 MB.', 'error');
            return null;
        }
        $tmp = (string)($_FILES['image']['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return null;
        }
        $info = @getimagesize($tmp);
        if ($info === false) {
            flash('Uploaded file is not a supported image.', 'error');
            return null;
        }
        $width = (int)($info[0] ?? 0);
        $height = (int)($info[1] ?? 0);
        if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000) {
            flash('Image dimensions are not supported.', 'error');
            return null;
        }
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        $type = (int)($info[2] ?? 0);
        if (!isset($allowed[$type])) {
            flash('Only JPG, PNG, GIF and WebP images are allowed.', 'error');
            return null;
        }
        if (!function_exists('finfo_open')) {
            flash('Image upload is unavailable on this server.', 'error');
            return null;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $tmp) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        $okMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if ($mime === '' || !in_array($mime, $okMime, true)) {
            flash('Uploaded file type is not allowed.', 'error');
            return null;
        }
        $ext = $allowed[$type];
        $dir = 'uploads/' . date('Ym');
        $absolute = __DIR__ . '/../' . $dir;
        if (!is_dir($absolute) && !mkdir($absolute, 0775, true) && !is_dir($absolute)) {
            flash('Could not save uploaded image.', 'error');
            return null;
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($tmp, $absolute . '/' . $name)) {
            flash('Could not save uploaded image.', 'error');
            return null;
        }
        @chmod($absolute . '/' . $name, 0644);
        return '/' . $dir . '/' . $name;
    }

    private static function createComment(): void
    {
        Auth::requireLogin();
        $postId = (int)($_POST['post_id'] ?? 0);
        $post = Store::post($postId);
        $body = trim((string)($_POST['body'] ?? ''));
        if ($post === null || (int)$post['is_removed'] === 1) {
            flash('Comments are closed for this post.', 'error');
            self::back('/p/' . $postId);
        }
        if (mb_strlen($body) < 2 || mb_strlen($body) > 10000) {
            flash('Comment must be between 2 and 10000 characters.', 'error');
            self::back('/p/' . $postId);
        }
        if (!Store::rateLimit('comment:' . ip_key(), 20, 600)) {
            flash('Please slow down before commenting again.', 'error');
            self::back('/p/' . $postId);
        }
        $parentId = (int)($_POST['parent_id'] ?? 0);
        if ($parentId > 0) {
            $parent = Store::comment($parentId);
            $parentId = $parent !== null && (int)$parent['post_id'] === $postId ? $parentId : 0;
        } else {
            $parentId = null;
        }
        $commentId = Store::createComment([
            'post_id' => $postId,
            'user_id' => (int)Auth::id(),
            'parent_id' => $parentId,
            'body' => $body,
            'created_at' => now(),
        ]);
        if ($parentId !== null) {
            $parent = Store::comment($parentId);
            if ($parent !== null && (int)$parent['user_id'] !== (int)Auth::id()) {
                Store::notify((int)$parent['user_id'], 'reply', 'Someone replied to your comment', '/p/' . $postId . '#comment-' . $commentId);
            }
        }
        if ((int)$post['user_id'] !== (int)Auth::id()) {
            Store::notify((int)$post['user_id'], 'comment', 'New comment on your post', '/p/' . $postId . '#comment-' . $commentId);
        }
        flash('Comment added.', 'success');
        self::back('/p/' . $postId);
    }

    private static function vote(): void
    {
        Auth::requireLogin();
        if (!Store::rateLimit('vote:' . ip_key(), 60, 300)) {
            self::back('/');
        }
        $type = (string)($_POST['type'] ?? '');
        $targetId = (int)($_POST['target_id'] ?? 0);
        $value = (int)($_POST['value'] ?? 0);
        if (in_array($type, ['post', 'comment'], true) && in_array($value, [-1, 1], true) && $targetId > 0) {
            Store::vote((int)Auth::id(), $type, $targetId, $value);
        }
        self::back('/');
    }

    private static function subscribe(): void
    {
        Auth::requireLogin();
        if (!Store::rateLimit('subscribe:' . ip_key(), 30, 300)) {
            flash('Please slow down.', 'error');
            self::back('/');
        }
        $communityId = (int)($_POST['community_id'] ?? 0);
        $community = Store::communityById($communityId);
        if ($community === null) {
            self::back('/');
        }
        $on = (string)($_POST['action'] ?? '') === 'subscribe';
        Store::subscribe($communityId, (int)Auth::id(), $on);
        flash($on ? 'Joined community.' : 'Left community.', 'info');
        self::back('/c/' . $community['slug']);
    }

    private static function report(): void
    {
        Auth::requireLogin();
        $type = (string)($_POST['type'] ?? '');
        $targetId = (int)($_POST['target_id'] ?? 0);
        $reason = trim((string)($_POST['reason'] ?? ''));
        if (!in_array($type, ['post', 'comment'], true) || $targetId < 1) {
            flash('Invalid report target.', 'error');
            self::back('/');
        }
        if ($reason === '' || mb_strlen($reason) > 300) {
            flash('Please give a short reason (1-300 characters).', 'error');
            self::back('/');
        }
        if (!Store::rateLimit('report:' . ip_key(), 10, 600)) {
            flash('Please slow down before sending more reports.', 'error');
            self::back('/');
        }

        $communityId = null;
        if ($type === 'post') {
            $post = Store::post($targetId);
            if ($post === null) {
                flash('That post no longer exists.', 'error');
                self::back('/');
            }
            $communityId = (int)$post['community_id'];
        } else {
            $comment = Store::comment($targetId);
            if ($comment === null) {
                flash('That comment no longer exists.', 'error');
                self::back('/');
            }
            $post = Store::post((int)$comment['post_id']);
            $communityId = $post !== null ? (int)$post['community_id'] : null;
        }

        Store::report((int)Auth::id(), $type, $targetId, $reason, $communityId);
        flash('Report sent to moderators.', 'success');
        self::back('/');
    }

    private static function createCommunity(): void
    {
        Auth::requireLogin();
        $slug = slugify((string)($_POST['slug'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if (!preg_match('/^[a-z0-9][a-z0-9-]{2,47}$/', $slug) || mb_strlen($title) < 3 || mb_strlen($title) > 120) {
            flash('Use 3-48 lowercase letters, numbers or dashes for the address and a real title.', 'error');
            self::back('/new');
        }
        if (Store::communityBySlug($slug) !== null) {
            flash('That community address is already used.', 'error');
            self::back('/new');
        }
        $id = Store::createCommunity([
            'slug' => $slug,
            'title' => $title,
            'description' => $description,
            'creator_id' => (int)Auth::id(),
            'created_at' => now(),
        ]);
        flash('Community created. You are its moderator.', 'success');
        redirect('/c/' . $slug);
    }

    private static function sendMessage(): void
    {
        Auth::requireLogin();
        $recipient = Store::userByUsername(trim((string)($_POST['to'] ?? '')));
        $body = trim((string)($_POST['body'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? ''));
        if ($recipient === null || mb_strlen($body) < 2 || mb_strlen($body) > 10000) {
            flash('Choose a valid recipient and write a message (2-10000 characters).', 'error');
            self::back('/inbox');
        }
        if (mb_strlen($subject) > 200) {
            $subject = mb_substr($subject, 0, 200);
        }
        if ((int)$recipient['id'] === (int)Auth::id()) {
            flash('You cannot message yourself.', 'error');
            self::back('/inbox');
        }
        if (!Store::rateLimit('message:' . ip_key(), 15, 600)) {
            flash('Please slow down before sending more messages.', 'error');
            self::back('/inbox');
        }
        Store::sendMessage((int)Auth::id(), (int)$recipient['id'], $subject, $body);
        flash('Message sent.', 'success');
        redirect('/inbox');
    }

    private static function moderate(): void
    {
        Auth::requireLogin();
        $action = (string)($_POST['action'] ?? '');
        $type = (string)($_POST['type'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        $return = (string)($_POST['return'] ?? '/admin');

        if ($type === 'post') {
            $post = Store::post($id);
            if ($post === null || !Auth::isModerator((int)$post['community_id'])) {
                abort(403, 'You cannot moderate that post.');
            }
            Store::setPostRemoved($id, $action === 'remove');
        } elseif ($type === 'comment') {
            $comment = Store::comment($id);
            if ($comment === null) {
                abort(404, 'Comment not found.');
            }
            $post = Store::post((int)$comment['post_id']);
            if ($post === null || !Auth::isModerator((int)$post['community_id'])) {
                abort(403, 'You cannot moderate that comment.');
            }
            Store::setCommentRemoved($id, $action === 'remove');
        } elseif ($type === 'report') {
            $report = Store::reportById($id);
            if ($report === null) {
                abort(404, 'Report not found.');
            }
            $can = Auth::isAdmin();
            if (!$can && !empty($report['community_id'])) {
                $can = Auth::isModerator((int)$report['community_id']);
            }
            if (!$can) {
                abort(403, 'You cannot moderate that report.');
            }
            Store::resolveReport($id, $action === 'dismiss' ? 'dismissed' : 'resolved');
        } elseif ($type === 'user' && Auth::isAdmin()) {
            $targetUser = Store::user($id);
            $role = (string)($_POST['role'] ?? 'user');
            if ($targetUser === null) {
                abort(404, 'User not found.');
            }
            if (!in_array($role, ['user', 'moderator', 'admin'], true)) {
                abort(422, 'Invalid role.');
            }
            if (!Store::setUserRole($id, $role)) {
                flash('Role change was not allowed.', 'error');
                self::back('/admin');
            }
        } else {
            abort(403, 'You cannot perform that action.');
        }

        flash('Moderation action applied.', 'success');
        self::back($return);
    }

    /* ----------------------------- helpers ----------------------------- */

    private static function sort(): string
    {
        $sort = (string)($_GET['sort'] ?? 'hot');
        return in_array($sort, ['hot', 'new', 'top'], true) ? $sort : 'hot';
    }

    private static function page(): int
    {
        return max(1, min(50, (int)($_GET['page'] ?? 1)));
    }

    private static function back(string $fallback): void
    {
        $target = self::safeLocalPath((string)($_POST['return'] ?? ''))
            ?? self::safeLocalPath((string)($_SERVER['HTTP_REFERER'] ?? ''))
            ?? $fallback;
        redirect($target);
    }

    private static function safeLocalPath(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (str_starts_with($value, '/')) {
            if (str_starts_with($value, '//') || str_contains($value, "\n") || str_contains($value, "\r") || str_contains($value, '\\')) {
                return null;
            }
            return $value;
        }
        $parts = parse_url($value);
        if ($parts === false) {
            return null;
        }
        $host = strtolower((string)($parts['host'] ?? ''));
        $current = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($host !== '' && $host !== $current) {
            return null;
        }
        $path = (string)($parts['path'] ?? '/');
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
            return null;
        }
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$parts['fragment']) : '';
        $out = $path . $query . $fragment;
        if (str_contains($out, "\n") || str_contains($out, "\r") || str_contains($out, '\\')) {
            return null;
        }
        return $out;
    }
}
