<?php
/* Announcement list + publish / unpublish / delete. Every action is re-checked on the server. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('announcement.create');
$today = today_ist();

function load_announcement(int $id): ?array
{
    $s = db()->prepare('SELECT * FROM announcements WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

if (is_post()) {
    csrf_require();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $a = load_announcement($id);
    if (!$a) {
        flash_set('error', 'Announcement not found.');
        redirect('announcements.php');
    }
    if ($action === 'publish') {
        require_permission('announcement.publish');
        db()->prepare("UPDATE announcements SET status = 'published', published_by = ?, published_at = NOW(), updated_by = ? WHERE id = ?")->execute([$me['id'], $me['id'], $id]);
        log_activity('announcement.publish', 'announcement', $id, $a['title_en']);
        flash_set('ok', 'Published.');
    } elseif ($action === 'unpublish') {
        require_permission('announcement.publish');
        db()->prepare("UPDATE announcements SET status = 'draft', published_by = NULL, published_at = NULL, updated_by = ? WHERE id = ?")->execute([$me['id'], $id]);
        log_activity('announcement.unpublish', 'announcement', $id, $a['title_en']);
        flash_set('ok', 'Moved back to draft. It is no longer visible on the website.');
    } elseif ($action === 'delete') {
        require_permission('announcement.delete');
        db()->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
        delete_pdf_file($a['pdf_stored_name']);          // file removed only after the row is gone
        log_activity('announcement.delete', 'announcement', $id, $a['title_en']);
        flash_set('ok', 'Deleted.');
    }
    redirect('announcements.php');
}

$filter = (string) ($_GET['show'] ?? 'all');
$rows = db()->query(
    'SELECT a.*, c.name_en AS category_name, u.full_name AS author
     FROM announcements a JOIN announcement_categories c ON c.id = a.category_id
     LEFT JOIN admins u ON u.id = a.created_by ORDER BY a.publish_date DESC, a.id DESC'
)->fetchAll();
foreach ($rows as &$r) { $r['state'] = announcement_state($r, $today); }
unset($r);
if (in_array($filter, ['draft', 'live', 'scheduled', 'expired'], true)) {
    $rows = array_values(array_filter($rows, fn ($r) => $r['state'] === $filter));
} else {
    $filter = 'all';
}

require __DIR__ . '/_layout.php';
admin_header('Announcements', 'announcements.php');
?>
<h1 data-i18n="admin.ann.title">Announcements</h1>
<p><a class="btn" href="announcement_edit.php" data-i18n="admin.ann.new">New announcement</a></p>

<p class="filters">
  <span data-i18n="admin.ann.filter">Show</span>:
  <?php foreach (['all' => ['admin.ann.filter_all', 'All'], 'draft' => ['admin.ann.state.draft', 'Draft'], 'live' => ['admin.ann.state.live', 'Live'],
                  'scheduled' => ['admin.ann.state.scheduled', 'Scheduled'], 'expired' => ['admin.ann.state.expired', 'Expired']] as $k => [$key, $label]): ?>
    <a class="btn small <?= $k === $filter ? '' : 'secondary' ?>" href="announcements.php?show=<?= e($k) ?>" data-i18n="<?= e($key) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</p>

<?php if (!$rows): ?>
  <p data-i18n="admin.ann.empty">No announcements yet.</p>
<?php else: ?>
<div class="table-wrap">
<table class="stack">
  <thead><tr>
    <th data-i18n="admin.ann.col.title">Title</th><th data-i18n="admin.ann.col.category">Category</th><th data-i18n="admin.status">Status</th>
    <th data-i18n="admin.ann.col.dates">Dates</th><th data-i18n="admin.ann.col.author">Created by</th><th data-i18n="admin.actions">Actions</th>
  </tr></thead>
  <tbody>
<?php foreach ($rows as $r): ?>
    <tr>
      <td data-label="Title"><?= e($r['title_en']) ?><?= $r['is_pinned'] ? ' ★' : '' ?><?= $r['pdf_stored_name'] ? ' 📄' : '' ?></td>
      <td data-label="Category"><?= e($r['category_name']) ?></td>
      <td data-label="Status"><span class="badge <?= in_array($r['state'], ['live'], true) ? '' : 'off' ?>" data-i18n="admin.ann.state.<?= e($r['state']) ?>"><?= e(ucfirst($r['state'])) ?></span></td>
      <td data-label="Dates"><?= e($r['publish_date']) ?><?= $r['expiry_date'] ? ' → ' . e($r['expiry_date']) : '' ?></td>
      <td data-label="Created by"><?= $r['author'] !== null ? e($r['author']) : '-' ?></td>
      <td class="actions" data-label="Actions">
        <?php if (can_edit_announcement($r)): ?><a class="btn small secondary" href="announcement_edit.php?id=<?= (int) $r['id'] ?>" data-i18n="admin.edit">Edit</a><?php endif; ?>
        <?php if (can('announcement.publish')): ?>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <?php if ($r['status'] === 'draft'): ?>
              <button type="submit" name="action" value="publish" class="small" data-i18n="admin.ann.publish">Publish</button>
            <?php else: ?>
              <button type="submit" name="action" value="unpublish" class="small secondary" data-i18n="admin.ann.unpublish">Move back to draft</button>
            <?php endif; ?>
          </form>
        <?php endif; ?>
        <?php if (can('announcement.delete')): ?>
          <form method="post" class="inline-form" data-confirm="Delete this announcement and its PDF permanently?" data-confirm-key="admin.ann.confirm_delete">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button type="submit" name="action" value="delete" class="small secondary" data-i18n="admin.delete">Delete</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php admin_footer();
