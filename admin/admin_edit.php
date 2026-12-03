<?php
/* Edit one administrator (name, email, role, optional new password) - SUPER ADMIN ONLY. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('admins.manage');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$t = db()->prepare('SELECT id, username, email, full_name, role_id, is_active FROM admins WHERE id = ?');
$t->execute([$id]);
$target = $t->fetch();
if (!$target) {
    flash_set('error', 'Account not found.');
    redirect('admins.php');
}
if ((int) $target['role_id'] === 1) {            // the Super Admin cannot be edited or demoted from here
    flash_set('error', 'The Super Admin account cannot be changed here. Use Account settings for your own details.');
    redirect('admins.php');
}

$roles = assignable_roles();
$roleIds = array_map('intval', array_column($roles, 'id'));

if (is_post()) {
    csrf_require();
    $name   = trim((string) ($_POST['full_name'] ?? ''));
    $email  = trim((string) ($_POST['email'] ?? ''));
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $newPw  = (string) ($_POST['password'] ?? '');

    $errors = profile_errors($name, $email, $id);
    if (!in_array($roleId, $roleIds, true)) {
        $errors[] = 'Please choose Admin or Editor.';
    }
    if ($newPw !== '' && ($p = password_problem($newPw))) {
        $errors[] = $p;
    }
    if (!$errors) {
        db()->prepare('UPDATE admins SET full_name = ?, email = ?, role_id = ? WHERE id = ?')->execute([$name, $email, $roleId, $id]);
        if ($newPw !== '') {
            db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($newPw, PASSWORD_DEFAULT), $id]);
        }
        log_activity('admin.update', 'admin', $id, $target['username'] . ($newPw !== '' ? ' (password reset)' : ''));
        flash_set('ok', 'Account "' . $target['username'] . '" was updated.');
        redirect('admins.php');
    }
    foreach ($errors as $m) { flash_set('error', $m); }
    $target['full_name'] = $name; $target['email'] = $email; $target['role_id'] = $roleId;
}

require __DIR__ . '/_layout.php';
admin_header('Edit administrator', 'admins.php');
?>
<h1 data-i18n="admin.edit.title">Edit administrator</h1>
<section class="card">
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
    <p><span data-i18n="admin.username">Username</span>: <strong><?= e($target['username']) ?></strong></p>
    <label for="full_name" data-i18n="admin.fullname">Full name</label>
    <input type="text" id="full_name" name="full_name" value="<?= e($target['full_name']) ?>" required maxlength="120">
    <label for="email" data-i18n="admin.email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($target['email']) ?>" required maxlength="190">
    <label for="role_id" data-i18n="admin.role.label">Role</label>
    <select id="role_id" name="role_id">
<?php foreach ($roles as $r): ?>
      <option value="<?= (int) $r['id'] ?>"<?= (int) $r['id'] === (int) $target['role_id'] ? ' selected' : '' ?>><?= e($r['name_en']) ?></option>
<?php endforeach; ?>
    </select>
    <label for="password" data-i18n="admin.edit.newpass">New password (leave empty to keep the current one)</label>
    <input type="password" id="password" name="password" autocomplete="new-password">
    <button type="submit" data-i18n="admin.save">Save changes</button>
    <a class="btn secondary" href="admins.php" data-i18n="admin.back">Back</a>
  </form>
</section>
<?php admin_footer();
