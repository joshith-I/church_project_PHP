<?php
/*
 * Church Leadership Management - SUPER ADMIN ONLY.
 * The four positions are fixed (Parish Priest, Assistant Head, Secretary, Treasurer); only their details change.
 * Permission is checked here on the server for every request, including direct URLs and forged form posts.
 */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('leadership.manage');

$positions = leader_positions();
$honorifics = leader_honorifics();

if (is_post()) {
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash_set('error', 'The photograph was too large for this server. Please use a smaller photo.');
        redirect('leadership.php');
    }
    csrf_require();
    $key = (string) ($_POST['position'] ?? '');
    if (!isset($positions[$key])) {                        // positions cannot be added or renamed
        flash_set('error', 'Unknown position.');
        redirect('leadership.php');
    }
    $current = leadership_all()[$key];

    $nameEn = trim((string) ($_POST['name_en'] ?? ''));
    $nameTa = trim((string) ($_POST['name_ta'] ?? ''));
    $honor  = (string) ($_POST['honorific_key'] ?? '');
    $phone  = trim((string) ($_POST['phone'] ?? ''));

    $errors = [];
    if ($nameEn === '' || mb_strlen($nameEn) > 120 || mb_strlen($nameTa) > 120) {
        $errors[] = 'Please enter the English name (up to 120 characters). The Tamil name is optional.';
    }
    if (!array_key_exists($honor, $honorifics)) {
        $errors[] = 'Please choose a valid title.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+() .-]{3,30}$/', $phone)) {
        $errors[] = 'The phone number can contain only digits, spaces and + ( ) . -';
    }

    // Photograph: validate and store the NEW one first; the old one is untouched until everything is saved.
    $newPhoto = null;
    $upload = $_FILES['photo'] ?? null;
    if (!$errors && $upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $res = store_uploaded_image($upload, leadership_dir(), LEADER_MAX_SIDE);
        if (isset($res['error'])) {
            $errors[] = 'The photograph ' . $res['error'] . '.';
        } else {
            $newPhoto = $res['filename'];
        }
    }

    if ($errors) {
        foreach ($errors as $m) { flash_set('error', $m); }
        redirect('leadership.php#' . $key);
    }

    $oldPhoto = $current['photo_filename'];
    $photo = $oldPhoto;
    $deleteOld = false;
    if ($newPhoto !== null) {
        $photo = $newPhoto; $deleteOld = $oldPhoto !== null;
    } elseif (isset($_POST['remove_photo']) && $oldPhoto !== null) {
        $photo = null; $deleteOld = true;
    }
    try {
        $stmt = db()->prepare(
            'INSERT INTO leadership (position_key, honorific_key, name_en, name_ta, phone, photo_filename, updated_by)
             VALUES (?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE honorific_key = VALUES(honorific_key), name_en = VALUES(name_en), name_ta = VALUES(name_ta),
                                     phone = VALUES(phone), photo_filename = VALUES(photo_filename), updated_by = VALUES(updated_by)'
        );
        $stmt->execute([$key, $honor, $nameEn, $nameTa, $phone, $photo, $me['id']]);
    } catch (Throwable $ex) {
        if ($newPhoto !== null) { delete_leadership_file($newPhoto); }   // never leave an unused file behind
        throw $ex;
    }
    if ($deleteOld) { delete_leadership_file($oldPhoto); }              // old photo removed only after the save succeeded
    log_activity('leadership.update', 'leadership', null, $key . ($newPhoto ? ' (photo replaced)' : (isset($_POST['remove_photo']) ? ' (photo removed)' : '')));
    flash_set('ok', $positions[$key][1] . ' saved.');
    redirect('leadership.php#' . $key);
}

$rows = leadership_all();
require __DIR__ . '/_layout.php';
admin_header('Church Leadership Management', 'leadership.php');
?>
<h1 data-i18n="admin.lead.title">Church Leadership Management</h1>
<p class="hint" data-i18n="admin.lead.intro">Names and photographs shown on the Contact page and the Home page. Only the Super Admin can change them.</p>

<?php foreach ($positions as $key => [$tKey, $label]): $r = $rows[$key]; $has = leader_has_photo($r); ?>
<section class="card" id="<?= e($key) ?>">
  <h2 data-i18n="<?= e($tKey) ?>"><?= e($label) ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="position" value="<?= e($key) ?>">

    <div class="leader-photo">
      <img src="../<?= e(leader_photo_url($r)) ?>" alt="">
      <span class="hint" data-i18n="<?= $has ? 'admin.lead.photo_current' : 'admin.lead.photo_default' ?>"><?= $has ? 'Current photograph' : 'Default photograph (none uploaded)' ?></span>
    </div>

    <label for="hon_<?= e($key) ?>" data-i18n="admin.lead.honorific">Title</label>
    <select id="hon_<?= e($key) ?>" name="honorific_key">
      <?php foreach ($honorifics as $hk => $hLabel): ?>
        <option value="<?= e($hk) ?>"<?= $hk === $r['honorific_key'] ? ' selected' : '' ?>><?= e($hLabel) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="en_<?= e($key) ?>" data-i18n="admin.lead.name_en">Name (English)</label>
    <input type="text" id="en_<?= e($key) ?>" name="name_en" value="<?= e($r['name_en']) ?>" required maxlength="120">
    <label for="ta_<?= e($key) ?>" data-i18n="admin.lead.name_ta">Name (Tamil)</label>
    <input type="text" id="ta_<?= e($key) ?>" name="name_ta" value="<?= e($r['name_ta']) ?>" maxlength="120" lang="ta">
    <p class="hint" data-i18n="admin.lead.name_hint">Type the name without the title (Rev. Fr., Mr., Mrs.). If the Tamil name is empty, the English name is shown.</p>
    <label for="ph_<?= e($key) ?>" data-i18n="admin.lead.phone">Phone</label>
    <input type="text" id="ph_<?= e($key) ?>" name="phone" value="<?= e($r['phone']) ?>" maxlength="30">

    <label for="photo_<?= e($key) ?>" data-i18n="admin.lead.photo_upload">Upload or replace the photograph</label>
    <input type="file" id="photo_<?= e($key) ?>" name="photo" accept="image/jpeg,image/png,image/webp">
    <p class="hint" data-i18n="admin.lead.photo_hint">JPG, PNG or WebP, up to 5 MB. It is shown in a circle, so a face close-up works best.</p>
    <?php if ($has): ?>
      <label class="check"><input type="checkbox" name="remove_photo" value="1"> <span data-i18n="admin.lead.photo_remove">Remove the photograph (go back to the default)</span></label>
    <?php endif; ?>

    <button type="submit" data-i18n="admin.save">Save changes</button>
  </form>
</section>
<?php endforeach; ?>
<?php admin_footer();
