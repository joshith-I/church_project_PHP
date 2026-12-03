<?php
require __DIR__ . '/../includes/bootstrap.php';
start_secure_session();
send_admin_headers();

if (current_admin() !== null) {
    redirect('index.php');
}

$error = null;
$username = '';
if (is_post()) {
    csrf_require();
    $username = (string) ($_POST['username'] ?? '');
    $error = attempt_login($username, (string) ($_POST['password'] ?? ''));
    if ($error === null) {
        redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login | St. Joseph's Church, Kalimar</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<main class="auth-box">
  <h1>Admin Login</h1>
  <?php if ($error): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus autocapitalize="none">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <button type="submit">Log in</button>
  </form>
  <p class="hint">Accounts are created by the Super Admin only.</p>
</main>
</body>
</html>
