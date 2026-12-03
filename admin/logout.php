<?php
require __DIR__ . '/../includes/bootstrap.php';
start_secure_session();
send_admin_headers();

// Logout must be a POST with a valid CSRF token, so another website cannot log you out by loading a link.
if (!is_post()) {
    redirect('index.php');
}
csrf_require();
if (current_admin() !== null) {
    log_activity('logout', 'admin', (int) current_admin()['id']);
}
destroy_session();
redirect('login.php');
