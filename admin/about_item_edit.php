<?php
/* Add or edit one About-page entry: name (EN + TA), photograph, alt text (EN + TA) and, for priests, service dates. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('about.draft');
$cfg = about_config_or_stop((string) ($_GET['s'] ?? $_POST['s'] ?? ''));
$table = $cfg['table'];
$list = 'about_items.php?s=' . $cfg['id'];

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$existing = null;
if ($id > 0) {
    $st = db()->prepare("SELECT * FROM {$table} WHERE id = ?");
    $st->execute([$id]);
    $existing = $st->fetch();
    if (!$existing) {
        flash_set('error', 'Entry not found.');
        redirect($list);
    }
    if (!can_edit_about_item($existing)) {          // Editors: only their own drafts
        log_activity('access.denied', $table, $id, 'edit');
        fail_safely('You do not have permission to edit this entry.', 403);
    }
}

$section = about_section_row($cfg['section']);
$v = $existing ?? ['name_en' => '', 'name_ta' => '', 'alt_en' => '', 'alt_ta' => '', 'start_date' => '', 'end_date' => null,
                   'status' => can('about.manage') ? 'published' : 'draft', 'photo_filename' => null, 'created_by' => $me['id']];

function field_or_keep(string $name, string $current): string
{
    return array_key_exists($name, $_POST) ? trim((string) $_POST[$name]) : $current;   // a field that was not sent is never emptied
}

if (is_post()) {
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash_set('error', 'The photograph was too large for this server. Please use a smaller photo.');
        redirect('about_item_edit.php?s=' . $cfg['id'] . ($id ? '&id=' . $id : ''));
    }
    csrf_require();
    $v['name_en'] = field_or_keep('name_en', (string) $v['name_en']);
    $v['name_ta'] = field_or_keep('name_ta', (string) $v['name_ta']);
    $v['alt_en']  = field_or_keep('alt_en', (string) $v['alt_en']);
    $v['alt_ta']  = field_or_keep('alt_ta', (string) $v['alt_ta']);
    if ($cfg['dates']) {
        $v['start_date'] = field_or_keep('start_date', (string) $v['start_date']);
        $end = field_or_keep('end_date', (string) ($v['end_date'] ?? ''));
        $v['end_date'] = $end === '' ? null : $end;
    }
    // Status: only Admin/Super Admin may choose it; for Editors it is always "draft", whatever is posted.
    if (can('about.manage')) {
        $posted = (string) ($_POST['status'] ?? $v['status']);
        $v['status'] = in_array($posted, ['draft', 'published', 'hidden'], true) ? $posted : $v['status'];
    } else {
        $v['status'] = 'draft';
    }

    $errors = [];
    if ($v['name_en'] === '' || mb_strlen($v['name_en']) > 160 || mb_strlen($v['name_ta']) > 160) {
        $errors[] = 'Please enter the English name (up to 160 characters). The Tamil name is optional.';
    }
    if (mb_strlen($v['alt_en']) > 200 || mb_strlen($v['alt_ta']) > 200) {
        $errors[] = 'Alternative text can be up to 200 characters.';
    }
    if ($cfg['dates']) {
        if (!valid_date((string) $v['start_date'])) {
            $errors[] = 'Please enter a valid date for when the service began.';
        }
        if ($v['end_date'] !== null && !valid_date((string) $v['end_date'])) {
            $errors[] = 'Please enter a valid end date, or leave it empty if the priest is still serving.';
        } elseif ($v['end_date'] !== null && valid_date((string) $v['start_date']) && $v['end_date'] < $v['start_date']) {
            $errors[] = 'The end date cannot be before the start date.';
        }
    }

    $newPhoto = null;
    if (!$errors && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $res = store_uploaded_image($_FILES['photo'], about_dir(), ABOUT_MAX_SIDE);
        if (isset($res['error'])) { $errors[] = 'The photograph ' . $res['error'] . '.'; } else { $newPhoto = $res['filename']; }
    }

    if (!$errors) {
        $oldPhoto = $existing['photo_filename'] ?? null;
        $photo = $oldPhoto; $deleteOld = false;
        if ($newPhoto !== null) { $photo = $newPhoto; $deleteOld = $oldPhoto !== null; }
        elseif (isset($_POST['remove_photo']) && $oldPhoto !== null) { $photo = null; $deleteOld = true; }
        try {
            if ($existing) {
                if ($cfg['dates']) {
                    db()->prepare("UPDATE {$table} SET name_en=?, name_ta=?, alt_en=?, alt_ta=?, start_date=?, end_date=?, photo_filename=?, status=?, updated_by=? WHERE id=?")
                        ->execute([$v['name_en'], $v['name_ta'], $v['alt_en'], $v['alt_ta'], $v['start_date'], $v['end_date'], $photo, $v['status'], $me['id'], $id]);
                } else {
                    db()->prepare("UPDATE {$table} SET name_en=?, name_ta=?, alt_en=?, alt_ta=?, photo_filename=?, status=?, updated_by=? WHERE id=?")
                        ->execute([$v['name_en'], $v['name_ta'], $v['alt_en'], $v['alt_ta'], $photo, $v['status'], $me['id'], $id]);
                }
                $savedId = $id;
            } else {
                $order = next_about_order($table);
                if ($cfg['dates']) {
                    db()->prepare("INSERT INTO {$table} (name_en, name_ta, alt_en, alt_ta, start_date, end_date, photo_filename, sort_order, status, created_by, updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                        ->execute([$v['name_en'], $v['name_ta'], $v['alt_en'], $v['alt_ta'], $v['start_date'], $v['end_date'], $photo, $order, $v['status'], $me['id'], $me['id']]);
                } else {
                    db()->prepare("INSERT INTO {$table} (name_en, name_ta, alt_en, alt_ta, photo_filename, sort_order, status, created_by, updated_by) VALUES (?,?,?,?,?,?,?,?,?)")
                        ->execute([$v['name_en'], $v['name_ta'], $v['alt_en'], $v['alt_ta'], $photo, $order, $v['status'], $me['id'], $me['id']]);
                }
                $savedId = (int) db()->lastInsertId();
            }
        } catch (Throwable $ex) {
            if ($newPhoto !== null) { delete_about_file($newPhoto); }   // never leave an unused file behind
            throw $ex;
        }
        if ($deleteOld) { delete_about_file($oldPhoto); }               // old photo removed only after the save succeeded
        log_activity($existing ? 'about.update' : 'about.create', $table, $savedId, $v['name_en'] . ' [' . $v['status'] . ']');
        flash_set('ok', $existing ? 'Saved.' : 'Entry added' . ($v['status'] === 'published' ? ' and published.' : ' as a draft.'));
        redirect($list);
    }
    foreach ($errors as $m) { flash_set('error', $m); }
}

$hasPhoto = $existing && about_has_photo($existing);
$preview = $existing ? about_photo_url($existing) : ABOUT_DEFAULT_PHOTO;
require __DIR__ . '/_layout.php';
admin_header($existing ? 'Edit entry' : 'Add a new entry', $list);
?>
<h1><span data-i18n="<?= $existing ? 'admin.about.edit' : 'admin.about.add' ?>"><?= $existing ? 'Edit entry' : 'Add a new entry' ?></span> - <span data-i18n="<?= e($cfg['key']) ?>"><?= e($cfg['title']) ?></span></h1>
<section class="card">
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="s" value="<?= e($cfg['id']) ?>"><input type="hidden" name="id" value="<?= (int) $id ?>">

    <div class="leader-photo">
      <img src="../<?= e(str_replace(' ', '%20', $preview)) ?>" alt="">
      <span class="hint" data-i18n="<?= $hasPhoto ? 'admin.lead.photo_current' : 'admin.lead.photo_default' ?>"><?= $hasPhoto ? 'Current photograph' : 'Default photograph (none uploaded)' ?></span>
    </div>

    <label for="name_en" data-i18n="admin.lead.name_en">Name (English)</label>
    <input type="text" id="name_en" name="name_en" value="<?= e($v['name_en']) ?>" required maxlength="160">
    <label for="name_ta" data-i18n="admin.lead.name_ta">Name (Tamil)</label>
    <input type="text" id="name_ta" name="name_ta" value="<?= e($v['name_ta']) ?>" maxlength="160" lang="ta">

<?php if ($cfg['dates']): ?>
    <label for="start_date" data-i18n="admin.about.start">Service began</label>
    <input type="date" id="start_date" name="start_date" value="<?= e((string) $v['start_date']) ?>" required>
    <label for="end_date" data-i18n="admin.about.end">Service ended (leave empty if still serving)</label>
    <input type="date" id="end_date" name="end_date" value="<?= e((string) $v['end_date']) ?>">
<?php endif; ?>

    <label for="alt_en" data-i18n="admin.gal.alt_en">Alternative text (English)</label>
    <input type="text" id="alt_en" name="alt_en" value="<?= e($v['alt_en']) ?>" maxlength="200">
    <label for="alt_ta" data-i18n="admin.gal.alt_ta">Alternative text (Tamil)</label>
    <input type="text" id="alt_ta" name="alt_ta" value="<?= e($v['alt_ta']) ?>" maxlength="200" lang="ta">
    <p class="hint" data-i18n="admin.gal.alt_hint">Describes the picture for people using screen readers.</p>

    <label for="photo" data-i18n="admin.lead.photo_upload">Upload or replace the photograph</label>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
    <p class="hint" data-i18n="admin.lead.photo_hint">JPG, PNG or WebP, up to 5 MB. It is shown in a circle, so a face close-up works best.</p>
<?php if ($hasPhoto): ?>
    <label class="check"><input type="checkbox" name="remove_photo" value="1"> <span data-i18n="admin.lead.photo_remove">Remove the photograph (go back to the default)</span></label>
<?php endif; ?>

<?php if (can('about.manage')): ?>
    <label for="status" data-i18n="admin.status">Status</label>
    <select id="status" name="status">
      <option value="published"<?= $v['status'] === 'published' ? ' selected' : '' ?> data-i18n="admin.gal.published">Published</option>
      <option value="hidden"<?= $v['status'] === 'hidden' ? ' selected' : '' ?> data-i18n="admin.about.hidden">Hidden</option>
      <option value="draft"<?= $v['status'] === 'draft' ? ' selected' : '' ?> data-i18n="admin.gal.draft">Draft</option>
    </select>
<?php endif; ?>

    <button type="submit" data-i18n="admin.save">Save changes</button>
    <a class="btn secondary" href="<?= e($list) ?>" data-i18n="admin.back">Back</a>
  </form>
</section>
<?php admin_footer();
