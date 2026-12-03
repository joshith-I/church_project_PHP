<?php
/* Administrator accounts - SUPER ADMIN ONLY (checked here on the server for every request). */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('admins.manage');

$roles = assignable_roles();
$roleIds = array_map('intval', array_column($roles, 'id'));
$form = ['username' => '', 'email' => '', 'full_name' => '', 'role_id' => $roleIds[1] ?? 0];  // default: Editor

if (is_post()) {
    csrf_require();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $form['username']  = normalize_username((string) ($_POST['username'] ?? ''));
        $form['email']     = trim((string) ($_POST['email'] ?? ''));
        $form['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
        $form['role_id']   = (int) ($_POST['role_id'] ?? 0);
        $password = (string) ($_POST['password'] ?? '');

        $errors = profile_errors($form['full_name'], $form['email']);
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $form['username'])) {
            $errors[] = 'Username must be 3-50 characters: letters, numbers, dot, dash or underscore.';
        }
        if (!in_array($form['role_id'], $roleIds, true)) {
            $errors[] = 'Please choose Admin or Editor.';       // a Super Admin cannot be created from here
        }
        if ($p = password_problem($password)) {
            $errors[] = $p;
        }
        if (!$errors) {
            try {
                db()->prepare('INSERT INTO admins (role_id, username, email, full_name, password_hash, created_by) VALUES (?,?,?,?,?,?)')
                    ->execute([$form['role_id'], $form['username'], $form['email'], $form['full_name'], password_hash($password, PASSWORD_DEFAULT), $me['id']]);
                log_activity('admin.create', 'admin', (int) db()->lastInsertId(), $form['username']);
                flash_set('ok', 'Account "' . $form['username'] . '" was created.');
                redirect('admins.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errors[] = 'That username is already taken.';
                } else {
                    throw $ex;
                }
            }
        }
        foreach ($errors as $m) { flash_set('error', $m); }
        // fall through: show the form again with what was typed
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $t = db()->prepare('SELECT id, username, role_id, is_active FROM admins WHERE id = ?');
        $t->execute([$id]);
        $target = $t->fetch();
        if (!$target) {
            flash_set('error', 'Account not found.');
        } elseif ((int) $target['role_id'] === 1 || (int) $target['id'] === (int) $me['id']) {
            flash_set('error', 'The Super Admin account cannot be deactivated.');
        } else {
            $new = (int) $target['is_active'] === 1 ? 0 : 1;
            db()->prepare('UPDATE admins SET is_active = ? WHERE id = ?')->execute([$new, $id]);
            log_activity($new ? 'admin.activate' : 'admin.deactivate', 'admin', $id, $target['username']);
            flash_set('ok', 'Account "' . $target['username'] . '" was ' . ($new ? 'activated.' : 'deactivated.'));
        }
        redirect('admins.php');
    }
}

$list = db()->query('SELECT a.id, a.username, a.email, a.full_name, a.is_active, a.last_login_at, a.role_id, r.name_en AS role_name
                     FROM admins a JOIN roles r ON r.id = a.role_id ORDER BY a.role_id, a.username')->fetchAll();

require __DIR__ . '/_layout.php';
admin_header('Administrators', 'admins.php');
?>
<h1 data-i18n="admin.admins.title">Administrators</h1>

<section class="card">
  <h2 data-i18n="admin.admins.list">All administrators</h2>
  <div class="table-wrap">
  <table class="stack">
    <thead><tr>
      <th data-i18n="admin.fullname">Full name</th><th data-i18n="admin.username">Username</th><th data-i18n="admin.role.label">Role</th>
      <th data-i18n="admin.status">Status</th><th data-i18n="admin.last_login">Last login</th><th data-i18n="admin.actions">Actions</th>
    </tr></thead>
    <tbody>
<?php foreach ($list as $row): $isSuper = (int) $row['role_id'] === 1; ?>
      <tr>
        <td data-label="Full name"><?= e($row['full_name']) ?><br><span class="hint"><?= e($row['email']) ?></span></td>
        <td data-label="Username"><?= e($row['username']) ?></td>
        <td data-label="Role"><?= e($row['role_name']) ?></td>
        <td data-label="Status"><?php if ((int) $row['is_active'] === 1): ?><span class="badge" data-i18n="admin.active">Active</span><?php else: ?><span class="badge off" data-i18n="admin.inactive">Deactivated</span><?php endif; ?></td>
        <td data-label="Last login"><?= $row['last_login_at'] ? e($row['last_login_at']) : '<span data-i18n="admin.never">Never</span>' ?></td>
        <td class="actions" data-label="Actions">
<?php if (!$isSuper): ?>
          <a class="btn small secondary" href="admin_edit.php?id=<?= (int) $row['id'] ?>" data-i18n="admin.edit">Edit</a>
          <form method="post" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <?php if ((int) $row['is_active'] === 1): ?>
              <button type="submit" class="small secondary" data-i18n="admin.deactivate">Deactivate</button>
            <?php else: ?>
              <button type="submit" class="small" data-i18n="admin.activate">Activate</button>
            <?php endif; ?>
          </form>
<?php else: ?><span class="hint" data-i18n="admin.edit.note">The Super Admin account cannot be changed here.</span><?php endif; ?>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>

<section class="card">
  <h2 data-i18n="admin.admins.add">Add administrator</h2>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <label for="full_name" data-i18n="admin.fullname">Full name</label>
    <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" required maxlength="120">
    <label for="username" data-i18n="admin.username">Username</label>
    <input type="text" id="username" name="username" value="<?= e($form['username']) ?>" required maxlength="50" autocapitalize="none">
    <label for="email" data-i18n="admin.email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required maxlength="190">
    <label for="role_id" data-i18n="admin.role.label">Role</label>
    <select id="role_id" name="role_id">
<?php foreach ($roles as $r): ?>
      <option value="<?= (int) $r['id'] ?>"<?= (int) $r['id'] === $form['role_id'] ? ' selected' : '' ?>><?= e($r['name_en']) ?></option>
<?php endforeach; ?>
    </select>
    <label for="password" data-i18n="admin.password.new">New password (10+ characters, letters and numbers)</label>
    <input type="password" id="password" name="password" required autocomplete="new-password">
    <button type="submit" data-i18n="admin.create">Create account</button>
  </form>
</section>
<?php admin_footer();
