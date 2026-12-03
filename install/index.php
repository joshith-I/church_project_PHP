<?php
/*
 * ONE-TIME SETUP: creates the first Super Admin.
 * - Needs the 'install_key' you typed into includes/config.php.
 * - Locks itself permanently as soon as one account exists. After that this page only says "already installed".
 * - After setup you should also delete the whole install/ folder from the server.
 */
require __DIR__ . '/../includes/bootstrap.php';
start_secure_session();
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

function installer_locked(): bool
{
    $flag = db()->query("SELECT setting_value FROM settings WHERE setting_key = 'installed'")->fetchColumn();
    $admins = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    return $flag === '1' || $admins > 0;
}

function page(string $body): never
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="robots" content="noindex, nofollow"><title>Setup | St. Joseph\'s Church, Kalimar</title>'
       . '<link rel="stylesheet" href="../admin/assets/admin.css"></head><body><main class="auth-box">' . $body . '</main></body></html>';
    exit;
}

if (installer_locked()) {
    http_response_code(403);
    page('<h1>Already installed</h1><p>The setup is finished and locked. Please <a href="../admin/login.php">log in here</a>.</p>'
       . '<p class="hint">For safety, delete the <code>install</code> folder from your server.</p>');
}

$configuredKey = (string) (app_config()['install_key'] ?? '');
if (strlen($configuredKey) < 12) {
    page('<h1>Setup key missing</h1><p>Open <code>includes/config.php</code> and set <code>install_key</code> to a long secret phrase (at least 12 characters). Save the file, then reload this page.</p>');
}

$errors = [];
$v = ['username' => '', 'email' => '', 'full_name' => ''];

if (is_post()) {
    csrf_require();
    $v['username']  = normalize_username((string) ($_POST['username'] ?? ''));
    $v['email']     = trim((string) ($_POST['email'] ?? ''));
    $v['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');
    $key      = (string) ($_POST['install_key'] ?? '');

    // Slow down guessing of the setup key (same table and limits as login).
    $ip = client_ip();
    if (login_is_locked('', $ip)) {
        $errors[] = 'Too many failed attempts. Please wait a few minutes and try again.';
    } elseif (!hash_equals($configuredKey, $key)) {
        record_failed_login('', $ip);
        $errors[] = 'The setup key is not correct.';
    } else {
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $v['username'])) {
            $errors[] = 'Username must be 3-50 characters: letters, numbers, dot, dash or underscore.';
        }
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($v['full_name'] === '' || mb_strlen($v['full_name']) > 120) {
            $errors[] = 'Please enter your full name (up to 120 characters).';
        }
        if ($p = password_problem($password, $confirm)) {
            $errors[] = $p;
        }
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Atomic lock: only ONE request can flip 0 -> 1, even if two arrive at the same moment.
            $lock = $pdo->prepare("UPDATE settings SET setting_value = '1' WHERE setting_key = 'installed' AND setting_value = '0'");
            $lock->execute();
            if ($lock->rowCount() !== 1) {
                throw new RuntimeException('locked');
            }
            $pdo->prepare('INSERT INTO admins (role_id, username, email, full_name, password_hash) VALUES (1, ?, ?, ?, ?)')
                ->execute([$v['username'], $v['email'], $v['full_name'], password_hash($password, PASSWORD_DEFAULT)]);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Installer failed: ' . $ex->getMessage());
            http_response_code(403);
            page('<h1>Setup could not finish</h1><p>The setup may already be complete. <a href="../admin/login.php">Try logging in</a>.</p>');
        }
        destroy_session();
        page('<h1>Setup complete</h1><div class="ok">Your Super Admin account was created and this installer is now locked.</div>'
           . '<p><a class="btn" href="../admin/login.php">Go to login</a></p>'
           . '<p class="hint">Now delete the <code>install</code> folder from your server.</p>');
    }
}
?>
<?php ob_start(); ?>
<h1>First-time setup</h1>
<p class="hint">Create the Super Admin account. This page works only once.</p>
<?php foreach ($errors as $err): ?><div class="error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" autocomplete="off">
  <?= csrf_field() ?>
  <label for="install_key">Setup key (from includes/config.php)</label>
  <input type="password" id="install_key" name="install_key" required>
  <label for="full_name">Full name</label>
  <input type="text" id="full_name" name="full_name" value="<?= e($v['full_name']) ?>" required maxlength="120">
  <label for="username">Username</label>
  <input type="text" id="username" name="username" value="<?= e($v['username']) ?>" required autocapitalize="none" maxlength="50">
  <label for="email">Email</label>
  <input type="email" id="email" name="email" value="<?= e($v['email']) ?>" required maxlength="190">
  <label for="password">Password (10+ characters, letters and numbers)</label>
  <input type="password" id="password" name="password" required autocomplete="new-password">
  <label for="confirm">Confirm password</label>
  <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
  <button type="submit">Create Super Admin</button>
</form>
<?php page(ob_get_clean()); ?>
