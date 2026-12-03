<?php
/* Edit one photograph: title, captions, alt text, category, order, status, optional replacement picture. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('gallery.upload_draft');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$s = db()->prepare('SELECT * FROM gallery_photos WHERE id = ?');
$s->execute([$id]);
$photo = $s->fetch();
if (!$photo) {
    flash_set('error', 'Photograph not found.');
    redirect('gallery.php');
}
if (!can_edit_photo($photo)) {      // Editors: only their own DRAFT photos
    log_activity('access.denied', 'gallery_photo', $id, 'edit');
    fail_safely('You do not have permission to edit this photograph.', 403);
}

$cats = db()->query('SELECT id, name_en FROM gallery_categories ORDER BY sort_order, id')->fetchAll();
$catIds = array_map('intval', array_column($cats, 'id'));
$v = $photo;

if (is_post()) {
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash_set('error', 'The upload was too large for this server. Please use a smaller photo.');
        redirect('gallery_edit.php?id=' . $id);
    }
    csrf_require();
    $v['title']      = trim((string) ($_POST['title'] ?? ''));
    $v['caption_en'] = trim((string) ($_POST['caption_en'] ?? ''));
    $v['caption_ta'] = trim((string) ($_POST['caption_ta'] ?? ''));
    $v['alt_en']     = trim((string) ($_POST['alt_en'] ?? ''));
    $v['alt_ta']     = trim((string) ($_POST['alt_ta'] ?? ''));
    $v['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $v['sort_order'] = max(0, min(99999, (int) ($_POST['sort_order'] ?? 0)));
    // Only Admin/Super Admin may change the published state; for Editors it stays "draft" whatever is posted.
    $v['status'] = can('gallery.manage') ? ((($_POST['status'] ?? '') === 'published') ? 'published' : 'draft') : 'draft';

    $errors = [];
    if (mb_strlen($v['title']) > 160) { $errors[] = 'The title can be up to 160 characters.'; }
    if (mb_strlen($v['caption_en']) > 300 || mb_strlen($v['caption_ta']) > 300) { $errors[] = 'Captions can be up to 300 characters.'; }
    if (mb_strlen($v['alt_en']) > 200 || mb_strlen($v['alt_ta']) > 200) { $errors[] = 'Alternative text can be up to 200 characters.'; }
    if (!in_array($v['category_id'], $catIds, true)) { $errors[] = 'Please choose a category.'; }

    $new = null;
    if (!$errors && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $new = store_uploaded_image($_FILES['photo']);
        if (isset($new['error'])) { $errors[] = 'The new photograph ' . $new['error'] . '.'; $new = null; }
    }
    if (!$errors) {
        $file = $new['filename'] ?? $photo['filename'];
        try {
            db()->prepare('UPDATE gallery_photos SET category_id=?, filename=?, title=?, caption_en=?, caption_ta=?, alt_en=?, alt_ta=?, sort_order=?, status=? WHERE id=?')
                ->execute([$v['category_id'], $file, $v['title'], $v['caption_en'], $v['caption_ta'], $v['alt_en'], $v['alt_ta'], $v['sort_order'], $v['status'], $id]);
        } catch (Throwable $ex) {
            if ($new) { delete_gallery_file($new['filename']); }
            throw $ex;
        }
        if ($new) { delete_gallery_file($photo['filename']); }     // old picture removed only after the new one is saved
        if ((int) $photo['category_id'] !== $v['category_id']) { renumber_category((int) $photo['category_id']); }
        log_activity('gallery.update', 'gallery_photo', $id, $new ? 'picture replaced' : '');
        flash_set('ok', 'Saved.');
        redirect('gallery.php?cat=' . $v['category_id']);
    }
    foreach ($errors as $m) { flash_set('error', $m); }
}

require __DIR__ . '/_layout.php';
admin_header('Edit photograph', 'gallery.php');
?>
<h1 data-i18n="admin.gal.edit">Edit photograph</h1>
<section class="card">
  <img class="edit-preview" src="../<?= e(gallery_url($photo['filename'])) ?>" alt="">
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">

    <label for="category_id" data-i18n="admin.gal.category">Category</label>
    <select id="category_id" name="category_id">
      <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $v['category_id'] ? ' selected' : '' ?>><?= e($c['name_en']) ?></option><?php endforeach; ?>
    </select>
    <label for="title" data-i18n="admin.gal.photo_title">Title (for your own reference)</label>
    <input type="text" id="title" name="title" value="<?= e($v['title']) ?>" maxlength="160">
    <label for="caption_en" data-i18n="admin.gal.caption_en">Caption (English)</label>
    <input type="text" id="caption_en" name="caption_en" value="<?= e($v['caption_en']) ?>" maxlength="300">
    <label for="caption_ta" data-i18n="admin.gal.caption_ta">Caption (Tamil)</label>
    <input type="text" id="caption_ta" name="caption_ta" value="<?= e($v['caption_ta']) ?>" maxlength="300" lang="ta">
    <label for="alt_en" data-i18n="admin.gal.alt_en">Alternative text (English)</label>
    <input type="text" id="alt_en" name="alt_en" value="<?= e($v['alt_en']) ?>" maxlength="200">
    <label for="alt_ta" data-i18n="admin.gal.alt_ta">Alternative text (Tamil)</label>
    <input type="text" id="alt_ta" name="alt_ta" value="<?= e($v['alt_ta']) ?>" maxlength="200" lang="ta">
    <p class="hint" data-i18n="admin.gal.alt_hint">Describes the picture for people using screen readers.</p>
    <label for="sort_order" data-i18n="admin.gal.order">Display order</label>
    <input type="text" inputmode="numeric" id="sort_order" name="sort_order" value="<?= (int) $v['sort_order'] ?>" maxlength="5">
    <?php if (can('gallery.manage')): ?>
      <label for="status" data-i18n="admin.status">Status</label>
      <select id="status" name="status">
        <option value="published"<?= $v['status'] === 'published' ? ' selected' : '' ?> data-i18n="admin.gal.published">Published</option>
        <option value="draft"<?= $v['status'] === 'draft' ? ' selected' : '' ?> data-i18n="admin.gal.draft">Draft</option>
      </select>
    <?php endif; ?>
    <label for="photo" data-i18n="admin.gal.replace">Replace the photograph (optional)</label>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
    <p class="hint" data-i18n="admin.gal.hint">JPG, PNG or WebP, up to 5 MB each, up to 20 at a time. Large photos are resized automatically.</p>
    <button type="submit" data-i18n="admin.save">Save changes</button>
    <a class="btn secondary" href="gallery.php?cat=<?= (int) $photo['category_id'] ?>" data-i18n="admin.back">Back</a>
  </form>
</section>
<?php admin_footer();
