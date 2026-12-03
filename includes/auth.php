<?php
declare(strict_types=1);
/*
 * Login, sessions, CSRF protection, rate limiting and role permissions.
 * Every admin page calls require_login() or require_permission().
 * These checks run on the SERVER, so hiding a button is never the only protection.
 */

const SESSION_IDLE_SECONDS = 3600;  // auto-logout after 60 minutes without activity

/* ---------------------------------------------------------------- sessions */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    ini_set('session.use_strict_mode', '1');   // refuse session IDs the server did not create
    ini_set('session.use_only_cookies', '1');
    session_name('church_admin');
    session_set_cookie_params([
        'lifetime' => 0,           // ends when the browser closes
        'path'     => '/',
        'secure'   => $https,      // only over HTTPS when the site has HTTPS
        'httponly' => true,        // JavaScript cannot read the cookie
        'samesite' => 'Strict',    // not sent on requests from other websites
    ]);
    session_start();
}

function send_admin_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

/* -------------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of any code that handles a POST. Stops with 403 if the token is missing or wrong. */
function csrf_require(): void
{
    start_secure_session();
    $sent = (string) ($_POST['csrf'] ?? '');
    if ($sent === '' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        fail_safely('Your session expired or the request was not valid. Please go back, refresh the page and try again.', 403);
    }
}

/* ------------------------------------------------------------ permissions */

/*
 * One table decides who may do what. Roles: super_admin, admin, editor.
 * 'own_draft' permissions mean "only items they created that are still drafts" -
 * the page that handles the item must also check that (see can_edit_announcement()).
 */
function role_permissions(): array
{
    $admin = [
        'dashboard.view', 'stats.view', 'announcement.create', 'announcement.edit', 'announcement.publish', 'announcement.delete',
        'announcement.categories', 'about.manage', 'about.draft', 'gallery.manage', 'gallery.categories', 'gallery.upload_draft',
    ];
    return [
        'super_admin' => array_merge($admin, ['admins.manage', 'leadership.manage', 'settings.manage']),
        'admin'       => $admin,
        'editor'      => ['dashboard.view', 'announcement.create', 'announcement.edit_own_draft', 'gallery.upload_draft', 'about.draft'],
    ];
}

function can(string $permission): bool
{
    $a = current_admin();
    if ($a === null) {
        return false;
    }
    return in_array($permission, role_permissions()[$a['role_slug']] ?? [], true);
}

/** Editors may edit only their OWN drafts; Admin and Super Admin may edit any announcement. */
function can_edit_announcement(array $announcement): bool
{
    $a = current_admin();
    if ($a === null) {
        return false;
    }
    if (can('announcement.edit')) {
        return true;
    }
    return can('announcement.edit_own_draft')
        && $announcement['status'] === 'draft'
        && (int) $announcement['created_by'] === (int) $a['id'];
}

/** Gallery photos: Admin/Super Admin may edit any photo; Editors only the DRAFT photos they uploaded themselves. */
function can_edit_photo(array $photo): bool
{
    $a = current_admin();
    if ($a === null) {
        return false;
    }
    if (can('gallery.manage')) {
        return true;
    }
    return can('gallery.upload_draft') && $photo['status'] === 'draft' && (int) $photo['uploaded_by'] === (int) $a['id'];
}

/** About-page records: Admin/Super Admin may edit any record; Editors only the DRAFT records they created. */
function can_edit_about_item(array $item): bool
{
    $a = current_admin();
    if ($a === null) {
        return false;
    }
    if (can('about.manage')) {
        return true;
    }
    return can('about.draft') && $item['status'] === 'draft' && (int) $item['created_by'] === (int) $a['id'];
}

/* ---------------------------------------------------------- current admin */

/** The logged-in admin, re-read from the database on every request so deactivation or a role change takes effect at once. */
function current_admin(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    start_secure_session();
    $cache = null;
    $id = $_SESSION['admin_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > SESSION_IDLE_SECONDS) {
        destroy_session();
        return null;
    }
    $stmt = db()->prepare(
        'SELECT a.id, a.username, a.email, a.full_name, a.is_active, r.slug AS role_slug, r.name_en AS role_name
         FROM admins a JOIN roles r ON r.id = a.role_id WHERE a.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['is_active'] !== 1) {
        destroy_session();
        return null;
    }
    $_SESSION['last_seen'] = time();
    $cache = $row;
    return $cache;
}

function destroy_session(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
    }
    session_destroy();
}

function require_login(): array
{
    send_admin_headers();
    $a = current_admin();
    if ($a === null) {
        redirect('login.php');
    }
    return $a;
}

/** Use at the top of every page/endpoint that needs a permission. Direct URL access by the wrong role gets 403. */
function require_permission(string $permission): array
{
    $a = require_login();
    if (!can($permission)) {
        log_activity('access.denied', '', null, $permission);
        fail_safely('You do not have permission to open this page.', 403);
    }
    return $a;
}

/* -------------------------------------------------------------- activity log */

function log_activity(string $action, string $entityType = '', ?int $entityId = null, string $details = ''): void
{
    try {
        $a = current_admin();
        $stmt = db()->prepare('INSERT INTO activity_log (admin_id, action, entity_type, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$a['id'] ?? null, substr($action, 0, 40), substr($entityType, 0, 40), $entityId, substr($details, 0, 255), client_ip()]);
    } catch (Throwable $e) {
        error_log('log_activity failed: ' . $e->getMessage());   // logging must never break the page
    }
}

/* ------------------------------------------------------------------ login */

function normalize_username(string $u): string
{
    return strtolower(trim($u));
}

/** True when this IP (or this username) has too many recent failed logins. */
function login_is_locked(string $username, string $ip): bool
{
    $c = app_config();
    $max = (int) $c['login_max_attempts'];
    $win = (int) $c['login_window_minutes'];
    $q = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL ' . $win . ' MINUTE)');
    $q->execute([$ip]);
    if ((int) $q->fetchColumn() >= $max) {
        return true;
    }
    if ($username !== '') {
        // Per-username limit is looser (2x) so a stranger cannot easily lock the real admin out.
        $q = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND attempted_at > (NOW() - INTERVAL ' . $win . ' MINUTE)');
        $q->execute([$username]);
        if ((int) $q->fetchColumn() >= $max * 2) {
            return true;
        }
    }
    return false;
}

function record_failed_login(string $username, string $ip): void
{
    db()->prepare('INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)')->execute([$ip, substr($username, 0, 50)]);
    db()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');   // keep the table small
}

/**
 * Try to log in. Returns null on success, or a safe error message.
 * The message is the same for "no such user" and "wrong password" so attackers learn nothing.
 */
function attempt_login(string $username, string $password): ?string
{
    $username = normalize_username($username);
    $ip = client_ip();

    if (login_is_locked($username, $ip)) {
        return 'Too many failed attempts. Please wait ' . (int) app_config()['login_window_minutes'] . ' minutes and try again.';
    }

    $stmt = db()->prepare('SELECT id, password_hash, is_active FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    // Always run password_verify (against a dummy hash if the user is unknown) so timing does not reveal valid usernames.
    $hash = $row['password_hash'] ?? '$2y$10$bs/Wt5izgJzTRZxw7cSGm.GYCXHGTiHwx8AMAKweGq/eX4aEjwsd6';
    $valid = password_verify($password, $hash) && $row && (int) $row['is_active'] === 1;

    if (!$valid) {
        record_failed_login($username, $ip);
        return 'Incorrect username or password.';
    }

    session_regenerate_id(true);               // new session ID after login (prevents session fixation)
    $_SESSION = ['admin_id' => (int) $row['id'], 'last_seen' => time()];
    csrf_token();                              // fresh CSRF token for the new session

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
    db()->prepare('DELETE FROM login_attempts WHERE ip_address = ? OR username = ?')->execute([$ip, $username]);
    log_activity('login', 'admin', (int) $row['id']);
    return null;
}

/* ------------------------------------------------------- password rules */

/** Returns an error message, or null if the password is acceptable. */
function password_problem(string $password, string $confirm = ''): ?string
{
    if (strlen($password) < 10) {
        return 'Password must be at least 10 characters long.';
    }
    if (strlen($password) > 200) {
        return 'Password is too long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    if ($confirm !== '' && !hash_equals($password, $confirm)) {
        return 'The two passwords do not match.';
    }
    return null;
}
