<?php
/* Announcement categories (shown in the public filter). Admin and Super Admin only. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('announcement.categories');

if (is_post()) {
    csrf_require();
    $action = (string) ($_POST['action'] ?? '');
    $nameEn = trim((string) ($_POST['name_en'] ?? ''));
    $nameTa = trim((string) ($_POST['name_ta'] ?? ''));
    $order  = max(0, min(9999, (int) ($_POST['sort_order'] ?? 0)));
    $id     = (int) ($_POST['id'] ?? 0);
    $badName = $nameEn === '' || mb_strlen($nameEn) > 120 || mb_strlen($nameTa) > 120;

    if ($action === 'add') {
        if ($badName) {
            flash_set('error', 'Please enter the English name (up to 120 characters). The Tamil name is optional.');
        } else {
            $slug = slugify($nameEn);
            $exists = db()->prepare('SELECT COUNT(*) FROM announcement_categories WHERE slug = ?');
            for ($n = 2, $base = $slug; ; $n++) {                       // make the slug unique: mass, mass-2, mass-3 ...
                $exists->execute([$slug]);
                if ((int) $exists->fetchColumn() === 0) { break; }
                $slug = substr($base, 0, 45) . '-' . $n;
            }
            db()->prepare('INSERT INTO announcement_categories (slug, name_en, name_ta, sort_order) VALUES (?,?,?,?)')->execute([$slug, $nameEn, $nameTa, $order]);
            log_activity('anncat.create', 'announcement_category', (int) db()->lastInsertId(), $nameEn);
            flash_set('ok', 'Category added.');
        }
    } elseif ($action === 'save') {
        if ($badName) {
            flash_set('error', 'Please enter the English name (up to 120 characters).');
        } else {
            db()->prepare('UPDATE announcement_categories SET name_en = ?, name_ta = ?, sort_order = ? WHERE id = ?')->execute([$nameEn, $nameTa, $order, $id]);
            log_activity('anncat.update', 'announcement_category', $id, $nameEn);
            flash_set('ok', 'Category saved.');
        }
    } elseif ($action === 'delete') {
        $move = (int) ($_POST['move_to'] ?? 0);
        $pdo = db();
        $c = $pdo->prepare('SELECT COUNT(*) FROM announcements WHERE category_id = ?');
        $c->execute([$id]);
        $inUse = (int) $c->fetchColumn();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM announcement_categories')->fetchColumn();
        $exists = $pdo->prepare('SELECT COUNT(*) FROM announcement_categories WHERE id = ?');
        $exists->execute([$id]);
        if ((int) $exists->fetchColumn() !== 1) {
            flash_set('error', 'Category not found.');
        } elseif ($total <= 1) {
            flash_set('error', 'You cannot delete the last category.');
        } elseif ($inUse > 0 && ($move === $id || $move === 0)) {
            flash_set('error', 'This category has announcements. Choose another category to move them to.');
        } else {
            try {
                $pdo->beginTransaction();
                if ($inUse > 0) {
                    $ok = $pdo->prepare('SELECT COUNT(*) FROM announcement_categories WHERE id = ?');
                    $ok->execute([$move]);
                    if ((int) $ok->fetchColumn() !== 1) { throw new RuntimeException('bad target'); }
                    $pdo->prepare('UPDATE announcements SET category_id = ? WHERE category_id = ?')->execute([$move, $id]);
                }
                $pdo->prepare('DELETE FROM announcement_categories WHERE id = ?')->execute([$id]);
                $pdo->commit();
                log_activity('anncat.delete', 'announcement_category', $id, $inUse . ' announcements moved to ' . $move);
                flash_set('ok', 'Category deleted' . ($inUse > 0 ? ' and its announcements were moved.' : '.'));
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                flash_set('error', 'The category could not be deleted.');
            }
        }
    }
    redirect('announcement_categories.php');
}

$cats = db()->query('SELECT c.*, (SELECT COUNT(*) FROM announcements a WHERE a.category_id = c.id) AS n FROM announcement_categories c ORDER BY c.sort_order, c.id')->fetchAll();

require __DIR__ . '/_layout.php';
admin_header('Announcement categories', 'announcement_categories.php');
?>
<h1 data-i18n="admin.cat.title">Announcement categories</h1>

<?php foreach ($cats as $c): ?>
<section class="card">
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <label data-i18n="admin.cat.name_en">Name (English)</label>
    <input type="text" name="name_en" value="<?= e($c['name_en']) ?>" required maxlength="120">
    <label data-i18n="admin.cat.name_ta">Name (Tamil)</label>
    <input type="text" name="name_ta" value="<?= e($c['name_ta']) ?>" maxlength="120">
    <label data-i18n="admin.cat.order">Order</label>
    <input type="text" inputmode="numeric" name="sort_order" value="<?= (int) $c['sort_order'] ?>" maxlength="4">
    <p class="hint"><span data-i18n="admin.cat.count">Announcements</span>: <?= (int) $c['n'] ?></p>
    <button type="submit" name="action" value="save" data-i18n="admin.save">Save changes</button>
  </form>
  <?php if (count($cats) > 1): ?>
  <form method="post" data-confirm="Delete this category?" data-confirm-key="admin.cat.confirm_delete">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="action" value="delete">
    <?php if ((int) $c['n'] > 0): ?>
      <label data-i18n="admin.cat.move_to">If it has announcements, move them to</label>
      <select name="move_to">
        <?php foreach ($cats as $o): if ((int) $o['id'] === (int) $c['id']) { continue; } ?>
          <option value="<?= (int) $o['id'] ?>"><?= e($o['name_en']) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
    <button type="submit" class="secondary" data-i18n="admin.delete">Delete</button>
  </form>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<section class="card">
  <h2 data-i18n="admin.cat.add">Add category</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <label data-i18n="admin.cat.name_en">Name (English)</label>
    <input type="text" name="name_en" required maxlength="120">
    <label data-i18n="admin.cat.name_ta">Name (Tamil)</label>
    <input type="text" name="name_ta" maxlength="120">
    <label data-i18n="admin.cat.order">Order</label>
    <input type="text" inputmode="numeric" name="sort_order" value="<?= count($cats) + 1 ?>" maxlength="4">
    <button type="submit" data-i18n="admin.cat.add">Add category</button>
  </form>
</section>
<?php admin_footer();
