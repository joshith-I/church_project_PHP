<?php
/* Create or edit one announcement (English + Tamil text, dates, one shared PDF). */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('announcement.create');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$existing = null;
if ($id > 0) {
    $s = db()->prepare('SELECT * FROM announcements WHERE id = ?');
    $s->execute([$id]);
    $existing = $s->fetch();
    if (!$existing) {
        flash_set('error', 'Announcement not found.');
        redirect('announcements.php');
    }
    // Editors may open only their OWN drafts; Admin/Super Admin may open any.
    if (!can_edit_announcement($existing)) {
        log_activity('access.denied', 'announcement', $id, 'edit');
        fail_safely('You do not have permission to edit this announcement.', 403);
    }
}

$cats = db()->query('SELECT id, name_en FROM announcement_categories ORDER BY sort_order, id')->fetchAll();
$catIds = array_map('intval', array_column($cats, 'id'));

$v = $existing ?? [
    'category_id' => $catIds[0] ?? 0, 'title_en' => '', 'title_ta' => '', 'body_en' => '', 'body_ta' => '',
    'is_pinned' => 0, 'publish_date' => today_ist(), 'expiry_date' => null, 'status' => 'draft',
    'pdf_stored_name' => null, 'pdf_original_name' => null, 'pdf_size' => null,
];

if (is_post()) {
    // A file bigger than the server's limit makes PHP drop the whole form; say so clearly.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash_set('error', 'The upload was too large for this server. Please use a smaller PDF.');
        redirect('announcement_edit.php' . ($id ? '?id=' . $id : ''));
    }
    csrf_require();

    $v['category_id']  = (int) ($_POST['category_id'] ?? 0);
    $v['title_en']     = trim((string) ($_POST['title_en'] ?? ''));
    $v['title_ta']     = trim((string) ($_POST['title_ta'] ?? ''));
    $v['body_en']      = trim((string) ($_POST['body_en'] ?? ''));
    $v['body_ta']      = trim((string) ($_POST['body_ta'] ?? ''));
    $v['is_pinned']    = isset($_POST['is_pinned']) ? 1 : 0;
    $v['publish_date'] = trim((string) ($_POST['publish_date'] ?? ''));
    $expiry            = trim((string) ($_POST['expiry_date'] ?? ''));
    $v['expiry_date']  = $expiry === '' ? null : $expiry;
    $intent            = (string) ($_POST['intent'] ?? 'save');

    // Who may change the status is decided HERE on the server, not by which buttons were shown.
    $status = $existing['status'] ?? 'draft';
    if ($intent === 'publish') {
        require_permission('announcement.publish');
        $status = 'published';
    } elseif ($intent === 'draft' && can('announcement.publish')) {
        $status = 'draft';
    }

    $errors = [];
    if ($v['title_en'] === '' || mb_strlen($v['title_en']) > 200 || mb_strlen($v['title_ta']) > 200) {
        $errors[] = 'Please enter the English title (up to 200 characters). The Tamil title is optional.';
    }
    if ($v['body_en'] === '' || mb_strlen($v['body_en']) > 5000 || mb_strlen($v['body_ta']) > 5000) {
        $errors[] = 'Please enter the English description (up to 5000 characters). The Tamil description is optional.';
    }
    if (!in_array($v['category_id'], $catIds, true)) {
        $errors[] = 'Please choose a category.';
    }
    if (!valid_date($v['publish_date'])) {
        $errors[] = 'Please enter a valid publish date.';
    }
    if ($v['expiry_date'] !== null && !valid_date($v['expiry_date'])) {
        $errors[] = 'Please enter a valid expiry date, or leave it empty.';
    } elseif ($v['expiry_date'] !== null && valid_date($v['publish_date']) && $v['expiry_date'] < $v['publish_date']) {
        $errors[] = 'The expiry date cannot be before the publish date.';
    }

    $newPdf = null;
    if (!$errors) {                                     // only touch the disk when everything else is valid
        $newPdf = store_uploaded_pdf($_FILES['pdf'] ?? []);
        if (is_array($newPdf) && isset($newPdf['error'])) {
            $errors[] = $newPdf['error'];
            $newPdf = null;
        }
    }

    if (!$errors) {
        $oldPdf = $existing['pdf_stored_name'] ?? null;
        $pdfStored = $oldPdf; $pdfName = $existing['pdf_original_name'] ?? null; $pdfSize = $existing['pdf_size'] ?? null;
        $deleteOld = false;
        if ($newPdf) {
            $pdfStored = $newPdf['stored']; $pdfName = $newPdf['original']; $pdfSize = $newPdf['size']; $deleteOld = $oldPdf !== null;
        } elseif (isset($_POST['remove_pdf']) && $oldPdf !== null) {
            $pdfStored = $pdfName = $pdfSize = null; $deleteOld = true;
        }
        $becamePublished = $status === 'published' && ($existing['status'] ?? 'draft') !== 'published';
        try {
            if ($existing) {
                db()->prepare(
                    'UPDATE announcements SET category_id=?, title_en=?, title_ta=?, body_en=?, body_ta=?, status=?, is_pinned=?, publish_date=?, expiry_date=?,
                     pdf_stored_name=?, pdf_original_name=?, pdf_size=?, updated_by=?,
                     published_by = CASE WHEN ? = 1 THEN ? WHEN ? = \'draft\' THEN NULL ELSE published_by END,
                     published_at = CASE WHEN ? = 1 THEN NOW() WHEN ? = \'draft\' THEN NULL ELSE published_at END
                     WHERE id = ?'
                )->execute([$v['category_id'], $v['title_en'], $v['title_ta'], $v['body_en'], $v['body_ta'], $status, $v['is_pinned'], $v['publish_date'], $v['expiry_date'],
                            $pdfStored, $pdfName, $pdfSize, $me['id'], (int) $becamePublished, $me['id'], $status, (int) $becamePublished, $status, $id]);
                $savedId = $id;
            } else {
                db()->prepare(
                    'INSERT INTO announcements (category_id, title_en, title_ta, body_en, body_ta, status, is_pinned, publish_date, expiry_date,
                     pdf_stored_name, pdf_original_name, pdf_size, created_by, updated_by, published_by, published_at)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute([$v['category_id'], $v['title_en'], $v['title_ta'], $v['body_en'], $v['body_ta'], $status, $v['is_pinned'], $v['publish_date'], $v['expiry_date'],
                            $pdfStored, $pdfName, $pdfSize, $me['id'], $me['id'], $becamePublished ? $me['id'] : null, $becamePublished ? now_ist() : null]);
                $savedId = (int) db()->lastInsertId();
            }
        } catch (Throwable $ex) {
            if ($newPdf) { delete_pdf_file($newPdf['stored']); }     // do not leave an unused file behind
            throw $ex;
        }
        if ($deleteOld) { delete_pdf_file($oldPdf); }                // old PDF removed only after the new data is saved
        log_activity($existing ? 'announcement.update' : 'announcement.create', 'announcement', $savedId, $v['title_en'] . ' [' . $status . ']');
        flash_set('ok', $status === 'published' ? 'Saved and published.' : 'Saved as draft.');
        redirect('announcements.php');
    }
    foreach ($errors as $m) { flash_set('error', $m); }
}

$isPublished = ($existing['status'] ?? 'draft') === 'published';
require __DIR__ . '/_layout.php';
admin_header($existing ? 'Edit announcement' : 'New announcement', 'announcements.php');
?>
<h1 data-i18n="<?= $existing ? 'admin.ann.edit' : 'admin.ann.new' ?>"><?= $existing ? 'Edit announcement' : 'New announcement' ?></h1>
<section class="card">
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">

    <label for="category_id" data-i18n="admin.ann.category">Category</label>
    <select id="category_id" name="category_id">
      <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $v['category_id'] ? ' selected' : '' ?>><?= e($c['name_en']) ?></option><?php endforeach; ?>
    </select>

    <label for="title_en" data-i18n="admin.ann.title_en">Title (English)</label>
    <input type="text" id="title_en" name="title_en" value="<?= e($v['title_en']) ?>" required maxlength="200">
    <label for="title_ta" data-i18n="admin.ann.title_ta">Title (Tamil)</label>
    <input type="text" id="title_ta" name="title_ta" value="<?= e($v['title_ta']) ?>" maxlength="200" lang="ta">

    <label for="body_en" data-i18n="admin.ann.body_en">Description (English)</label>
    <textarea id="body_en" name="body_en" rows="6" required maxlength="5000"><?= e($v['body_en']) ?></textarea>
    <label for="body_ta" data-i18n="admin.ann.body_ta">Description (Tamil)</label>
    <textarea id="body_ta" name="body_ta" rows="6" maxlength="5000" lang="ta"><?= e($v['body_ta']) ?></textarea>

    <label for="publish_date" data-i18n="admin.ann.publish_date">Publish date</label>
    <input type="date" id="publish_date" name="publish_date" value="<?= e($v['publish_date']) ?>" required>
    <label for="expiry_date" data-i18n="admin.ann.expiry_date">Expiry date (optional)</label>
    <input type="date" id="expiry_date" name="expiry_date" value="<?= e((string) $v['expiry_date']) ?>">
    <p class="hint" data-i18n="admin.ann.expiry_hint">The announcement stays visible through this whole day, then disappears from the website. It is never deleted automatically.</p>

    <label class="check"><input type="checkbox" name="is_pinned" value="1"<?= $v['is_pinned'] ? ' checked' : '' ?>> <span data-i18n="admin.ann.pinned">Pin as important</span></label>

    <label for="pdf" data-i18n="admin.ann.pdf">PDF attachment (one file, shared by English and Tamil)</label>
    <?php if ($existing && $existing['pdf_stored_name']): ?>
      <p><span data-i18n="admin.ann.pdf_current">Current PDF</span>:
        <a href="../announcement_pdf.php?id=<?= (int) $id ?>" target="_blank" rel="noopener"><?= e($existing['pdf_original_name'] ?: 'announcement.pdf') ?></a>
        (<?= e(number_format(((int) $existing['pdf_size']) / 1024, 0)) ?> KB)</p>
      <label class="check"><input type="checkbox" name="remove_pdf" value="1"> <span data-i18n="admin.ann.pdf_remove">Remove the PDF</span></label>
    <?php endif; ?>
    <input type="file" id="pdf" name="pdf" accept="application/pdf,.pdf">
    <p class="hint" data-i18n="admin.ann.pdf_hint">PDF only, up to 10 MB.</p>

    <?php if (!$isPublished): ?>
      <button type="submit" name="intent" value="draft" data-i18n="admin.ann.save_draft">Save as draft</button>
      <?php if (can('announcement.publish')): ?><button type="submit" name="intent" value="publish" data-i18n="admin.ann.publish">Publish</button><?php endif; ?>
    <?php else: ?>
      <button type="submit" name="intent" value="save" data-i18n="admin.save">Save changes</button>
    <?php endif; ?>
    <a class="btn secondary" href="announcements.php" data-i18n="admin.back">Back</a>
  </form>
</section>
<?php admin_footer();
