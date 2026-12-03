<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_permission('dashboard.view');
require __DIR__ . '/_layout.php';

$stats = null;
if (can('stats.view')) {
    // "Live" = exactly what visitors see: published, publish date reached, not past expiry (expiry day inclusive, Asia/Kolkata).
    $q = db()->prepare(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'draft'), 0) AS drafts,
                COALESCE(SUM(status = 'published' AND publish_date <= :t0 AND (expiry_date IS NULL OR expiry_date >= :t1)), 0) AS live,
                COALESCE(SUM(status = 'published' AND expiry_date IS NOT NULL AND expiry_date < :t2), 0) AS expired
         FROM announcements"
    );
    $today = today_ist();
    $q->execute([':t0' => $today, ':t1' => $today, ':t2' => $today]);
    $a = $q->fetch();
    $stats = [
        ['admin.stat.total_ann',   'Total announcements',  (int) $a['total']],
        ['admin.stat.published',   'Published (live)',     (int) $a['live']],
        ['admin.stat.draft',       'Drafts',               (int) $a['drafts']],
        ['admin.stat.expired',     'Expired',              (int) $a['expired']],
        ['admin.stat.photos',      'Gallery photographs',  (int) db()->query('SELECT COUNT(*) FROM gallery_photos')->fetchColumn()],
        ['admin.stat.categories',  'Gallery categories',   (int) db()->query('SELECT COUNT(*) FROM gallery_categories')->fetchColumn()],
    ];
}

admin_header('Dashboard', 'index.php');
?>
<h1><span data-i18n="admin.welcome">Welcome</span>, <?= e($admin['full_name']) ?></h1>
<?php if ($stats): ?>
<h2 data-i18n="admin.overview">Overview</h2>
<div class="stats">
<?php foreach ($stats as [$key, $label, $n]): ?>
  <div class="stat"><span class="n"><?= $n ?></span><span class="l" data-i18n="<?= e($key) ?>"><?= e($label) ?></span></div>
<?php endforeach; ?>
</div>
<?php else: ?>
<p data-i18n="admin.editor_intro">You can create announcements and upload draft content. An Admin will publish it.</p>
<?php endif; ?>
<?php admin_footer();
