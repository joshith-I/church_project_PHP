<?php
/* Gallery photos: multi-upload, list, publish/unpublish, reorder, delete. Rules are enforced here on the server. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('gallery.upload_draft');

$cats = db()->query('SELECT id, name_en FROM gallery_categories ORDER BY sort_order, id')->fetchAll();
$catIds = array_map('intval', array_column($cats, 'id'));

function load_photo(int $id): ?array
{
    $s = db()->prepare('SELECT * FROM gallery_photos WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

if (is_post()) {
    // If the pictures were bigger than the server allows, PHP drops the whole form.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash_set('error', 'The upload was too large for this server. Try fewer or smaller photos at a time.');
        redirect('gallery.php');
    }
    csrf_require();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload') {
        $cat = (int) ($_POST['category_id'] ?? 0);
        // Editors can only create DRAFTS. Admin/Super Admin choose. Decided here, not by the form.
        $status = (($_POST['status'] ?? 'draft') === 'published' && can('gallery.manage')) ? 'published' : 'draft';
        $files = $_FILES['photos'] ?? null;
        if (!in_array($cat, $catIds, true)) {
            flash_set('error', 'Please choose a category (create one first if there are none).');
        } elseif (!$files || !is_array($files['name'])) {
            flash_set('error', 'Please choose at least one photo.');
        } else {
            $count = count($files['name']);
            $ok = 0; $problems = [];
            $order = next_photo_order($cat);
            $ins = db()->prepare('INSERT INTO gallery_photos (category_id, filename, sort_order, status, uploaded_by) VALUES (?,?,?,?,?)');
            for ($i = 0; $i < min($count, GALLERY_MAX_FILES); $i++) {
                if (($files['error'][$i] ?? 0) === UPLOAD_ERR_NO_FILE) { continue; }
                $one = ['name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'size' => $files['size'][$i], 'error' => $files['error'][$i]];
                $label = mb_substr(preg_replace('/[^\p{L}\p{N}._ -]+/u', '', basename(str_replace('\\', '/', (string) $one['name']))), 0, 40);
                $res = store_uploaded_image($one);
                if (isset($res['error'])) {
                    $problems[] = '"' . $label . '" ' . $res['error'] . '.';
                    continue;
                }
                try {
                    $ins->execute([$cat, $res['filename'], $order++, $status, $me['id']]);
                    $ok++;
                } catch (Throwable $ex) {
                    delete_gallery_file($res['filename']);       // never leave a file without a database row
                    throw $ex;
                }
            }
            if ($count > GALLERY_MAX_FILES) { $problems[] = 'Only the first ' . GALLERY_MAX_FILES . ' photos were processed.'; }
            if ($ok > 0) {
                log_activity('gallery.upload', 'gallery_photo', null, $ok . ' photos to category ' . $cat . ' as ' . $status);
                flash_set('ok', $ok . ' photo(s) uploaded as ' . $status . '.');
            }
            foreach ($problems as $m) { flash_set('error', $m); }
            if ($ok === 0 && !$problems) { flash_set('error', 'Please choose at least one photo.'); }
        }
        redirect('gallery.php' . (in_array($cat, $catIds, true) ? '?cat=' . $cat : ''));
    }

    $photo = load_photo((int) ($_POST['id'] ?? 0));
    if (!$photo) {
        flash_set('error', 'Photograph not found.');
        redirect('gallery.php');
    }
    if (in_array($action, ['publish', 'unpublish', 'up', 'down', 'delete'], true)) {
        require_permission('gallery.manage');            // Editors can never do these, whatever the form says
        $id = (int) $photo['id'];
        if ($action === 'publish' || $action === 'unpublish') {
            db()->prepare('UPDATE gallery_photos SET status = ? WHERE id = ?')->execute([$action === 'publish' ? 'published' : 'draft', $id]);
            log_activity('gallery.' . $action, 'gallery_photo', $id);
        } elseif ($action === 'up' || $action === 'down') {
            move_photo($id, $action === 'up' ? -1 : 1);
            log_activity('gallery.reorder', 'gallery_photo', $id);
        } else {
            db()->prepare('DELETE FROM gallery_photos WHERE id = ?')->execute([$id]);
            delete_gallery_file($photo['filename']);     // file removed only after the row is gone
            log_activity('gallery.delete', 'gallery_photo', $id);
            flash_set('ok', 'Photograph deleted.');
        }
    }
    redirect('gallery.php?cat=' . (int) $photo['category_id']);
}

$cat = (int) ($_GET['cat'] ?? 0);
$sql = 'SELECT p.*, c.name_en AS category_name FROM gallery_photos p JOIN gallery_categories c ON c.id = p.category_id';
$params = [];
if (in_array($cat, $catIds, true)) { $sql .= ' WHERE p.category_id = ?'; $params[] = $cat; } else { $cat = 0; }
$sql .= ' ORDER BY c.sort_order, c.id, p.sort_order, p.id';
$q = db()->prepare($sql); $q->execute($params);
$photos = $q->fetchAll();

require __DIR__ . '/_layout.php';
admin_header('Gallery photos', 'gallery.php');
?>
<h1 data-i18n="admin.gal.title">Gallery photos</h1>

<?php if (!$cats): ?>
  <p data-i18n="admin.gal.no_cats">Create a gallery category first.</p>
  <?php if (can('gallery.categories')): ?><p><a class="btn" href="gallery_categories.php" data-i18n="admin.gcat.add">Add category</a></p><?php endif; ?>
<?php else: ?>
<section class="card">
  <h2 data-i18n="admin.gal.upload">Upload photos</h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <label for="up_cat" data-i18n="admin.gal.category">Category</label>
    <select id="up_cat" name="category_id">
      <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $cat ? ' selected' : '' ?>><?= e($c['name_en']) ?></option><?php endforeach; ?>
    </select>
    <?php if (can('gallery.manage')): ?>
      <label for="up_status" data-i18n="admin.status">Status</label>
      <select id="up_status" name="status">
        <option value="published" data-i18n="admin.gal.published">Published</option>
        <option value="draft" data-i18n="admin.gal.draft">Draft</option>
      </select>
    <?php endif; ?>
    <label for="photos" data-i18n="admin.gal.choose">Choose photos (you can select many)</label>
    <input type="file" id="photos" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" required>
    <p class="hint" data-i18n="admin.gal.hint">JPG, PNG or WebP, up to 5 MB each, up to 20 at a time. Large photos are resized automatically.</p>
    <button type="submit" data-i18n="admin.gal.upload">Upload photos</button>
  </form>
</section>

<p class="filters">
  <a class="btn small <?= $cat === 0 ? '' : 'secondary' ?>" href="gallery.php" data-i18n="admin.gal.all_cats">All categories</a>
  <?php foreach ($cats as $c): ?><a class="btn small <?= (int) $c['id'] === $cat ? '' : 'secondary' ?>" href="gallery.php?cat=<?= (int) $c['id'] ?>"><?= e($c['name_en']) ?></a><?php endforeach; ?>
</p>

<?php if (!$photos): ?>
  <p data-i18n="admin.gal.empty">No photographs here yet.</p>
<?php else: ?>
<div class="photo-admin-grid">
<?php foreach ($photos as $p): $isPub = $p['status'] === 'published'; ?>
  <div class="photo-admin">
    <img src="../<?= e(gallery_url($p['filename'])) ?>" alt="<?= e($p['alt_en'] ?: $p['title'] ?: $p['category_name']) ?>" loading="lazy">
    <div class="photo-meta">
      <strong><?= e($p['title'] ?: $p['category_name']) ?></strong><br>
      <span class="badge <?= $isPub ? '' : 'off' ?>" data-i18n="<?= $isPub ? 'admin.gal.published' : 'admin.gal.draft' ?>"><?= $isPub ? 'Published' : 'Draft' ?></span>
      <span class="hint">#<?= (int) $p['sort_order'] ?> · <?= e($p['category_name']) ?></span>
    </div>
    <div class="photo-actions">
      <?php if (can_edit_photo($p)): ?><a class="btn small secondary" href="gallery_edit.php?id=<?= (int) $p['id'] ?>" data-i18n="admin.edit">Edit</a><?php endif; ?>
      <?php if (can('gallery.manage')): ?>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button type="submit" name="action" value="<?= $isPub ? 'unpublish' : 'publish' ?>" class="small <?= $isPub ? 'secondary' : '' ?>" data-i18n="<?= $isPub ? 'admin.gal.unpublish' : 'admin.gal.publish' ?>"><?= $isPub ? 'Unpublish' : 'Publish' ?></button>
          <button type="submit" name="action" value="up" class="small secondary" title="Move earlier" data-i18n-title="admin.gal.up" aria-label="Move earlier">↑</button>
          <button type="submit" name="action" value="down" class="small secondary" title="Move later" data-i18n-title="admin.gal.down" aria-label="Move later">↓</button>
        </form>
        <form method="post" class="inline-form" data-confirm="Delete this photograph permanently?" data-confirm-key="admin.gal.confirm_delete">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button type="submit" name="action" value="delete" class="small secondary" data-i18n="admin.delete">Delete</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
<?php admin_footer();
