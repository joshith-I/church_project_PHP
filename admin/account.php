<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_permission('dashboard.view');

if (is_post()) {
    csrf_require();
    $form = (string) ($_POST['form'] ?? '');

    if ($form === 'profile') {
        $name  = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $errors = profile_errors($name, $email, (int) $admin['id']);
        if ($errors) {
            foreach ($errors as $m) { flash_set('error', $m); }
        } else {
            db()->prepare('UPDATE admins SET full_name = ?, email = ? WHERE id = ?')->execute([$name, $email, $admin['id']]);
            log_activity('account.update', 'admin', (int) $admin['id']);
            flash_set('ok', 'Your details were saved.');
        }
    } elseif ($form === 'password') {
        $current = (string) ($_POST['current'] ?? '');
        $new     = (string) ($_POST['new'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        $row = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $row->execute([$admin['id']]);
        $hash = (string) $row->fetchColumn();
        if (!password_verify($current, $hash)) {
            flash_set('error', 'Your current password is not correct.');
        } elseif ($p = password_problem($new, $confirm)) {
            flash_set('error', $p);
        } else {
            db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
            log_activity('password.change', 'admin', (int) $admin['id']);
            flash_set('ok', 'Your password was changed.');
        }
    }
    redirect('account.php');
}

require __DIR__ . '/_layout.php';
admin_header('Account settings', 'account.php');
?>
<h1 data-i18n="admin.account.title">Account settings</h1>

<section class="card">
  <h2 data-i18n="admin.account.profile">Your details</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="form" value="profile">
    <label for="full_name" data-i18n="admin.fullname">Full name</label>
    <input type="text" id="full_name" name="full_name" value="<?= e($admin['full_name']) ?>" required maxlength="120">
    <label for="email" data-i18n="admin.email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($admin['email']) ?>" required maxlength="190">
    <p class="hint"><span data-i18n="admin.username">Username</span>: <strong><?= e($admin['username']) ?></strong></p>
    <button type="submit" data-i18n="admin.save">Save changes</button>
  </form>
</section>

<section class="card">
  <h2 data-i18n="admin.password.title">Change password</h2>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="form" value="password">
    <label for="current" data-i18n="admin.password.current">Current password</label>
    <input type="password" id="current" name="current" required autocomplete="current-password">
    <label for="new" data-i18n="admin.password.new">New password (10+ characters, letters and numbers)</label>
    <input type="password" id="new" name="new" required autocomplete="new-password">
    <label for="confirm" data-i18n="admin.password.confirm">Confirm new password</label>
    <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
    <button type="submit" data-i18n="admin.password.submit">Change password</button>
  </form>
</section>
<?php admin_footer();
