<?php
/* Gallery categories - unlimited. Admin and Super Admin only. Deleting one with photos needs an explicit decision. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('gallery.categories');

function category_exists(int $id): bool
{
    $s = db()->prepare('SELECT COUNT(*) FROM gallery_categories WHERE id = ?');
    $s->execute([$id]);
    return (int) $s->fetchColumn() === 1;
}

function category_fields(): array
{
    return [
        'name_en'        => trim((string) ($_POST['name_en'] ?? '')),
        'name_ta'        => trim((string) ($_POST['name_ta'] ?? '')),
        'description_en' => trim((string) ($_POST['description_en'] ?? '')),
        'description_ta' => trim((string) ($_POST['description_ta'] ?? '')),
        'sort_order'     => max(0, min(9999, (int) ($_POST['sort_order'] ?? 0))),
    ];
}
function category_problem(array $f): ?string
{
    if ($f['name_en'] === '' || mb_strlen($f['name_en']) > 120 || mb_strlen($f['name_ta']) > 120) {
        return 'Please enter the English name (up to 120 characters). The Tamil name is optional.';
    }
    if (mb_strlen($f['description_en']) > 500 || mb_strlen($f['description_ta']) > 500) {
        return 'Descriptions can be up to 500 characters.';
    }
    return null;
}

if (is_post()) {
    csrf_require();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $pdo = db();

    if ($action === 'add' || $action === 'save') {
        $f = category_fields();
        if ($p = category_problem($f)) {
            flash_set('error', $p);
        } else {
            try {
                if ($action === 'add') {
                    $pdo->prepare('INSERT INTO gallery_categories (name_en, name_ta, description_en, description_ta, sort_order, created_by) VALUES (?,?,?,?,?,?)')
                        ->execute([$f['name_en'], $f['name_ta'], $f['description_en'], $f['description_ta'], $f['sort_order'], $me['id']]);
                    log_activity('galcat.create', 'gallery_category', (int) $pdo->lastInsertId(), $f['name_en']);
                    flash_set('ok', 'Category added.');
                } else {
                    $pdo->prepare('UPDATE gallery_categories SET name_en=?, name_ta=?, description_en=?, description_ta=?, sort_order=? WHERE id=?')
                        ->execute([$f['name_en'], $f['name_ta'], $f['description_en'], $f['description_ta'], $f['sort_order'], $id]);
                    log_activity('galcat.update', 'gallery_category', $id, $f['name_en']);
                    flash_set('ok', 'Category saved.');
                }
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') { throw $ex; }
                flash_set('error', 'A category with that English name already exists.');
            }
        }
    } elseif ($action === 'delete') {
        $exists = $pdo->prepare('SELECT name_en FROM gallery_categories WHERE id = ?');
        $exists->execute([$id]);
        $name = $exists->fetchColumn();
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM gallery_photos WHERE category_id = ?');
        $cnt->execute([$id]);
        $n = (int) $cnt->fetchColumn();
        $choice = (string) ($_POST['photo_action'] ?? '');
        $target = (int) ($_POST['move_to'] ?? 0);

        if ($name === false) {
            flash_set('error', 'Category not found.');
        } elseif ($n > 0 && !in_array($choice, ['move', 'delete'], true)) {
            // No silent default: the person must say what happens to the photographs.
            flash_set('error', 'This category has ' . $n . ' photograph(s). Choose whether to move them to another category or delete them too.');
        } elseif ($n > 0 && $choice === 'move' && ($target === $id || $target === 0 || !category_exists($target))) {
            flash_set('error', 'Please choose another category to move the photographs to.');
        } else {
            $files = [];
            try {
                $pdo->beginTransaction();
                if ($n > 0 && $choice === 'move') {
                    $start = next_photo_order($target);
                    $pdo->prepare('UPDATE gallery_photos SET category_id = ?, sort_order = sort_order + ? WHERE category_id = ?')->execute([$target, $start, $id]);
                } elseif ($n > 0) {
                    $q = $pdo->prepare('SELECT filename FROM gallery_photos WHERE category_id = ?');
                    $q->execute([$id]);
                    $files = $q->fetchAll(PDO::FETCH_COLUMN);
                    $pdo->prepare('DELETE FROM gallery_photos WHERE category_id = ?')->execute([$id]);
                }
                $pdo->prepare('DELETE FROM gallery_categories WHERE id = ?')->execute([$id]);   // fails by design if any photo is left
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('Gallery category delete failed: ' . $ex->getMessage());
                flash_set('error', 'The category could not be deleted. Nothing was changed.');
                redirect('gallery_categories.php');
            }
            foreach ($files as $f) { delete_gallery_file($f); }         // files removed only after the database commit
            if ($n > 0 && $choice === 'move') { renumber_category($target); }
            log_activity('galcat.delete', 'gallery_category', $id, $name . ' (' . $n . ' photos ' . ($choice === 'delete' ? 'deleted' : 'moved') . ')');
            flash_set('ok', 'Category "' . $name . '" was deleted' . ($n > 0 ? ($choice === 'delete' ? ' together with its photographs.' : ' and its photographs were moved.') : '.'));
        }
    }
    redirect('gallery_categories.php');
}

$cats = db()->query('SELECT c.*, (SELECT COUNT(*) FROM gallery_photos p WHERE p.category_id = c.id) AS n FROM gallery_categories c ORDER BY c.sort_order, c.id')->fetchAll();

require __DIR__ . '/_layout.php';
admin_header('Gallery categories', 'gallery_categories.php');

function category_form_fields(array $c = []): void { ?>
    <label data-i18n="admin.cat.name_en">Name (English)</label>
    <input type="text" name="name_en" value="<?= e($c['name_en'] ?? '') ?>" required maxlength="120">
    <label data-i18n="admin.cat.name_ta">Name (Tamil)</label>
    <input type="text" name="name_ta" value="<?= e($c['name_ta'] ?? '') ?>" maxlength="120" lang="ta">
    <label data-i18n="admin.gcat.desc_en">Description (English)</label>
    <input type="text" name="description_en" value="<?= e($c['description_en'] ?? '') ?>" maxlength="500">
    <label data-i18n="admin.gcat.desc_ta">Description (Tamil)</label>
    <input type="text" name="description_ta" value="<?= e($c['description_ta'] ?? '') ?>" maxlength="500" lang="ta">
    <label data-i18n="admin.cat.order">Order</label>
    <input type="text" inputmode="numeric" name="sort_order" value="<?= (int) ($c['sort_order'] ?? 0) ?>" maxlength="4">
<?php }
?>
<h1 data-i18n="admin.gcat.title">Gallery categories</h1>

<?php foreach ($cats as $c): ?>
<section class="card">
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <?php category_form_fields($c); ?>
    <p class="hint"><span data-i18n="admin.gcat.photos">Photographs</span>: <?= (int) $c['n'] ?></p>
    <button type="submit" name="action" value="save" data-i18n="admin.save">Save changes</button>
  </form>
  <form method="post" data-confirm="Delete this category? This cannot be undone." data-confirm-key="admin.gcat.confirm_delete">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="action" value="delete">
    <?php if ((int) $c['n'] > 0): ?>
      <p><strong data-i18n="admin.gcat.decide">This category has photographs. Choose what happens to them:</strong></p>
      <label class="check"><input type="radio" name="photo_action" value="move" required> <span data-i18n="admin.gcat.move">Move the photographs to another category</span></label>
      <select name="move_to">
        <?php foreach ($cats as $o): if ((int) $o['id'] === (int) $c['id']) { continue; } ?><option value="<?= (int) $o['id'] ?>"><?= e($o['name_en']) ?></option><?php endforeach; ?>
      </select>
      <label class="check"><input type="radio" name="photo_action" value="delete" required> <span data-i18n="admin.gcat.delete_all">Delete the photographs as well</span></label>
    <?php endif; ?>
    <button type="submit" class="secondary" data-i18n="admin.delete">Delete</button>
  </form>
</section>
<?php endforeach; ?>

<section class="card">
  <h2 data-i18n="admin.gcat.add">Add category</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <?php category_form_fields(['sort_order' => count($cats) + 1]); ?>
    <button type="submit" data-i18n="admin.gcat.add">Add category</button>
  </form>
</section>
<?php admin_footer();
