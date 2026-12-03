<?php
/*
 * About page: manage one section ("Priests and Sisters from Our Parish" or "Priest History").
 * ?s=vocations | ?s=priests   - the section name is checked against a fixed list.
 * Admin / Super Admin: heading + introduction, publish / hide / reorder / delete.
 * Editor: may add entries (as drafts) and edit their own drafts only. Enforced here on the server.
 */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_permission('about.draft');
$cfg = about_config_or_stop((string) ($_GET['s'] ?? $_POST['s'] ?? ''));
$table = $cfg['table'];
$self = 'about_items.php?s=' . $cfg['id'];

/** Text from the form; if the field was not sent at all, the stored value is kept (never silently emptied). */
function keep_or_post(string $field, string $current): string
{
    return array_key_exists($field, $_POST) ? trim((string) $_POST[$field]) : $current;
}

if (is_post()) {
    csrf_require();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_section') {
        require_permission('about.manage');
        $cur = about_section_row($cfg['section']);
        $v = [
            'heading_en' => keep_or_post('heading_en', $cur['heading_en']), 'heading_ta' => keep_or_post('heading_ta', $cur['heading_ta']),
            'intro_en'   => keep_or_post('intro_en', $cur['intro_en']),     'intro_ta'   => keep_or_post('intro_ta', $cur['intro_ta']),
            'present_label_en' => keep_or_post('present_label_en', $cur['present_label_en']), 'present_label_ta' => keep_or_post('present_label_ta', $cur['present_label_ta']),
        ];
        $err = [];
        if ($v['heading_en'] === '' || mb_strlen($v['heading_en']) > 200 || mb_strlen($v['heading_ta']) > 200) { $err[] = 'Please enter the English heading (up to 200 characters). The Tamil heading is optional.'; }
        if ($v['intro_en'] === '' || mb_strlen($v['intro_en']) > 2000 || mb_strlen($v['intro_ta']) > 2000) { $err[] = 'Please enter the English introduction (up to 2000 characters). The Tamil introduction is optional.'; }
        if ($v['present_label_en'] === '' || mb_strlen($v['present_label_en']) > 60 || mb_strlen($v['present_label_ta']) > 60) { $err[] = 'The "still serving" wording must be 1-60 characters (Tamil optional).'; }
        if ($err) {
            foreach ($err as $m) { flash_set('error', $m); }
        } else {
            db()->prepare(
                'INSERT INTO about_sections (section_key, heading_en, heading_ta, intro_en, intro_ta, present_label_en, present_label_ta, updated_by)
                 VALUES (?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE heading_en=VALUES(heading_en), heading_ta=VALUES(heading_ta), intro_en=VALUES(intro_en), intro_ta=VALUES(intro_ta),
                                         present_label_en=VALUES(present_label_en), present_label_ta=VALUES(present_label_ta), updated_by=VALUES(updated_by)'
            )->execute([$cfg['section'], $v['heading_en'], $v['heading_ta'], $v['intro_en'], $v['intro_ta'], $v['present_label_en'], $v['present_label_ta'], $me['id']]);
            log_activity('about.section', 'about_section', null, $cfg['section']);
            flash_set('ok', 'Heading and introduction saved.');
        }
        redirect($self);
    }

    if (in_array($action, ['publish', 'hide', 'up', 'down', 'delete'], true)) {
        require_permission('about.manage');              // Editors can never do these, whatever the form says
        $st = db()->prepare("SELECT * FROM {$table} WHERE id = ?");
        $st->execute([(int) ($_POST['id'] ?? 0)]);
        $item = $st->fetch();
        if (!$item) {
            flash_set('error', 'Entry not found.');
            redirect($self);
        }
        $id = (int) $item['id'];
        if ($action === 'publish' || $action === 'hide') {
            db()->prepare("UPDATE {$table} SET status = ?, updated_by = ? WHERE id = ?")->execute([$action === 'publish' ? 'published' : 'hidden', $me['id'], $id]);
            log_activity('about.' . $action, $table, $id, $item['name_en']);
            flash_set('ok', $action === 'publish' ? 'Published on the About page.' : 'Hidden from the About page.');
        } elseif ($action === 'up' || $action === 'down') {
            move_about_item($table, $id, $action === 'up' ? -1 : 1);
            log_activity('about.reorder', $table, $id);
        } else {
            db()->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
            delete_about_file($item['photo_filename']);   // photograph removed only after the record is gone
            log_activity('about.delete', $table, $id, $item['name_en']);
            flash_set('ok', 'Entry deleted.');
        }
        redirect($self);
    }
    redirect($self);
}

$section = about_section_row($cfg['section']);
$items = db()->query("SELECT * FROM {$table} ORDER BY sort_order, id")->fetchAll();

require __DIR__ . '/_layout.php';
admin_header($cfg['title'], $self);
?>
<h1 data-i18n="<?= e($cfg['key']) ?>"><?= e($cfg['title']) ?></h1>

<?php if (can('about.manage')): ?>
<section class="card">
  <h2 data-i18n="admin.about.section">Section heading and introduction</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_section"><input type="hidden" name="s" value="<?= e($cfg['id']) ?>">
    <label for="heading_en" data-i18n="admin.about.heading_en">Section heading (English)</label>
    <input type="text" id="heading_en" name="heading_en" value="<?= e($section['heading_en']) ?>" required maxlength="200">
    <label for="heading_ta" data-i18n="admin.about.heading_ta">Section heading (Tamil)</label>
    <input type="text" id="heading_ta" name="heading_ta" value="<?= e($section['heading_ta']) ?>" maxlength="200" lang="ta">
    <label for="intro_en" data-i18n="admin.about.intro_en">Introduction (English)</label>
    <textarea id="intro_en" name="intro_en" rows="3" required maxlength="2000"><?= e($section['intro_en']) ?></textarea>
    <label for="intro_ta" data-i18n="admin.about.intro_ta">Introduction (Tamil)</label>
    <textarea id="intro_ta" name="intro_ta" rows="3" maxlength="2000" lang="ta"><?= e($section['intro_ta']) ?></textarea>
    <p class="hint" data-i18n="admin.about.count_hint">Tip: type {count} where the number of entries should appear (for example “We have had {count} priests”). The website fills in the current number of published entries automatically.</p>
<?php if ($cfg['dates']): ?>
    <label for="present_label_en" data-i18n="admin.about.present_en">Wording for “still serving” (English)</label>
    <input type="text" id="present_label_en" name="present_label_en" value="<?= e($section['present_label_en']) ?>" required maxlength="60">
    <label for="present_label_ta" data-i18n="admin.about.present_ta">Wording for “still serving” (Tamil)</label>
    <input type="text" id="present_label_ta" name="present_label_ta" value="<?= e($section['present_label_ta']) ?>" maxlength="60" lang="ta">
    <p class="hint" data-i18n="admin.about.present_hint">Shown in place of the end date while a priest is still serving. If the Tamil box is empty, the English wording is shown.</p>
<?php endif; ?>
    <button type="submit" data-i18n="admin.save">Save changes</button>
  </form>
</section>
<?php else: ?>
  <p class="hint" data-i18n="admin.about.editor_note">You can add entries and edit your own drafts. An Admin publishes them.</p>
<?php endif; ?>

<h2 data-i18n="admin.about.records">Entries</h2>
<p><a class="btn" href="about_item_edit.php?s=<?= e($cfg['id']) ?>" data-i18n="admin.about.add">Add a new entry</a></p>
<?php if (can('about.manage')): ?><p class="hint" data-i18n="admin.about.order_hint">Use the arrows to change the order in which the cards appear on the About page.</p><?php endif; ?>

<?php if (!$items): ?>
  <p data-i18n="admin.about.empty">No entries yet.</p>
<?php else: ?>
<div class="photo-admin-grid">
<?php foreach ($items as $it):
    $stKey = ['published' => ['admin.gal.published', 'Published'], 'hidden' => ['admin.about.hidden', 'Hidden'], 'draft' => ['admin.gal.draft', 'Draft']][$it['status']]; ?>
  <div class="photo-admin">
    <img src="../<?= e(about_photo_url($it)) ?>" alt="<?= e($it['alt_en'] ?: $it['name_en']) ?>" loading="lazy">
    <div class="photo-meta">
      <strong><?= e($it['name_en']) ?></strong><br>
      <span lang="ta"><?= e($it['name_ta']) ?></span><br>
<?php if ($cfg['dates']): ?>
      <span class="hint"><?= e(about_date($it['start_date'])) ?> - <?= $it['end_date'] ? e(about_date($it['end_date'])) : e($section['present_label_en']) ?></span><br>
<?php endif; ?>
      <span class="badge <?= $it['status'] === 'published' ? '' : 'off' ?>" data-i18n="<?= e($stKey[0]) ?>"><?= e($stKey[1]) ?></span>
      <span class="hint">#<?= (int) $it['sort_order'] ?></span>
    </div>
    <div class="photo-actions">
      <?php if (can_edit_about_item($it)): ?><a class="btn small secondary" href="about_item_edit.php?s=<?= e($cfg['id']) ?>&amp;id=<?= (int) $it['id'] ?>" data-i18n="admin.edit">Edit</a><?php endif; ?>
      <?php if (can('about.manage')): ?>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="s" value="<?= e($cfg['id']) ?>"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
          <?php if ($it['status'] === 'published'): ?>
            <button type="submit" name="action" value="hide" class="small secondary" data-i18n="admin.about.hide">Hide</button>
          <?php else: ?>
            <button type="submit" name="action" value="publish" class="small" data-i18n="admin.gal.publish">Publish</button>
          <?php endif; ?>
          <button type="submit" name="action" value="up" class="small secondary" title="Move earlier" data-i18n-title="admin.gal.up" aria-label="Move earlier">↑</button>
          <button type="submit" name="action" value="down" class="small secondary" title="Move later" data-i18n-title="admin.gal.down" aria-label="Move later">↓</button>
        </form>
        <form method="post" class="inline-form" data-confirm="Delete this entry permanently? Its photograph is deleted too." data-confirm-key="admin.about.confirm_delete">
          <?= csrf_field() ?><input type="hidden" name="s" value="<?= e($cfg['id']) ?>"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
          <button type="submit" name="action" value="delete" class="small secondary" data-i18n="admin.delete">Delete</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php admin_footer();
