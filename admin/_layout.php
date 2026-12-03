<?php
declare(strict_types=1);
/* Shared page frame for every admin page: top bar, menu, messages. Not opened directly (no output on its own). */

/** Menu items: file, translation key, English label, permission needed to SEE it (the page itself re-checks). */
function admin_menu(): array
{
    return [
        ['index.php',               'admin.nav.dashboard',          'Dashboard',          'dashboard.view'],
        ['announcements.php',       'admin.nav.announcements',      'Announcements',      'announcement.create'],
        ['announcement_categories.php', 'admin.nav.announcement_categories', 'Announcement categories', 'announcement.categories'],
        ['gallery.php',             'admin.nav.gallery',            'Gallery photos',     'gallery.upload_draft'],
        ['gallery_categories.php',  'admin.nav.gallery_categories', 'Gallery categories', 'gallery.categories'],
        ['about_items.php?s=vocations', 'admin.nav.about_vocations', 'Priests & Sisters (About page)', 'about.draft'],
        ['about_items.php?s=priests',   'admin.nav.about_priests',   'Priest History (About page)',    'about.draft'],
        ['leadership.php',          'admin.nav.leadership',         'Church Leadership',  'leadership.manage'],
        ['admins.php',              'admin.nav.admins',             'Administrators',     'admins.manage'],
        ['account.php',             'admin.nav.account',            'Account settings',   'dashboard.view'],
    ];
}

function admin_header(string $titleEn, string $active): void
{
    $a = current_admin();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titleEn) ?> | St. Joseph's Church, Kalimar</title>
<link rel="stylesheet" href="assets/admin.css">
<script src="../static/JS/translations.js" defer></script>
<script src="../static/JS/i18n.js" defer></script>
<script src="assets/admin.js" defer></script>
</head>
<body>
<header class="Name topbar">
  <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="adminNav" data-i18n="admin.menu">Menu</button>
  <strong class="brand" data-i18n="admin.brand">St. Joseph's Church - Admin</strong>
  <span class="who"><?= e($a['full_name']) ?> (<?= e($a['role_name']) ?>)</span>
  <!-- the English | Tamil switcher is added here by static/JS/i18n.js -->
</header>
<div class="shell">
  <nav id="adminNav" class="sidenav" aria-label="Admin">
<?php foreach (admin_menu() as [$file, $key, $label, $perm]):
        if (!can($perm)) { continue; }
        $built = is_file(__DIR__ . '/' . strtok($file, '?'));
        if (!$built): ?>
    <span class="disabled" title="Coming soon" data-i18n-title="admin.soon" data-i18n="<?= e($key) ?>"><?= e($label) ?></span>
<?php   else: ?>
    <a href="<?= e($file) ?>"<?= $file === $active ? ' aria-current="page" class="current"' : '' ?> data-i18n="<?= e($key) ?>"><?= e($label) ?></a>
<?php   endif;
      endforeach; ?>
    <a href="../index.php" target="_blank" rel="noopener" data-i18n="admin.nav.public">View website</a>
    <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit" class="linklike" data-i18n="admin.nav.logout">Log out</button></form>
  </nav>
  <main class="content">
    <?= flash_render() ?>
<?php
}

function admin_footer(): void
{
    ?>
  </main>
</div>
</body>
</html>
<?php
}
