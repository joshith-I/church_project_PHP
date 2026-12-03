<?php
declare(strict_types=1);
/*
 * About page: "Priests and Sisters from Our Parish" (vocations) and "Priest History" (priests).
 * Both sections work the same way, so one set of functions serves both. The table name is NEVER taken
 * from the visitor: it comes only from the fixed list in about_sections_config().
 */

const ABOUT_MAX_SIDE = 800;                                  // card photos are shown at most ~300 px wide
const ABOUT_DEFAULT_PHOTO = 'images/priest edwin coat.jpg';  // the picture the original page used for every card

function about_sections_config(): array
{
    return [
        'vocations' => ['table' => 'parish_vocations', 'section' => 'parish_vocations', 'dates' => false,
                        'title' => 'Priests and Sisters from Our Parish', 'key' => 'admin.about.voc'],
        'priests'   => ['table' => 'priest_history',   'section' => 'priest_history',   'dates' => true,
                        'title' => 'Priest History', 'key' => 'admin.about.pri'],
    ];
}

/** Validates ?s= against the fixed list; anything else stops the request. */
function about_config_or_stop(string $s): array
{
    $cfg = about_sections_config();
    if (!isset($cfg[$s])) {
        fail_safely('Unknown section.', 404);
    }
    return $cfg[$s] + ['id' => $s];
}

function about_dir(): string
{
    return rtrim((string) app_config()['uploads_dir'], '/\\') . '/about';
}

function about_path(?string $name): ?string
{
    if ($name === null || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        return null;
    }
    return about_dir() . '/' . $name;
}

function delete_about_file(?string $name): void
{
    $p = about_path($name);
    if ($p !== null && is_file($p)) {
        @unlink($p);
    }
}

function about_has_photo(array $row): bool
{
    $p = about_path($row['photo_filename'] ?? null);
    return $p !== null && is_file($p);
}

/** Uploaded photo if it exists on disk, otherwise the default picture of the original page. */
function about_photo_url(array $row): string
{
    if (about_has_photo($row)) {
        return 'uploads/about/' . $row['photo_filename'];
    }
    return implode('/', array_map('rawurlencode', explode('/', ABOUT_DEFAULT_PHOTO)));
}

function about_section_row(string $sectionKey): array
{
    $s = db()->prepare('SELECT * FROM about_sections WHERE section_key = ?');
    $s->execute([$sectionKey]);
    return $s->fetch() ?: ['section_key' => $sectionKey, 'heading_en' => '', 'heading_ta' => '', 'intro_en' => '', 'intro_ta' => '',
                           'present_label_en' => 'Present', 'present_label_ta' => ''];
}

/** Published records only, in display order. */
function about_public_items(array $cfg): array
{
    return db()->query("SELECT * FROM {$cfg['table']} WHERE status = 'published' ORDER BY sort_order, id")->fetchAll();
}

function next_about_order(string $table): int
{
    return (int) db()->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM {$table}")->fetchColumn();
}

function renumber_about(string $table): void
{
    $ids = db()->query("SELECT id FROM {$table} ORDER BY sort_order, id")->fetchAll(PDO::FETCH_COLUMN);
    $u = db()->prepare("UPDATE {$table} SET sort_order = ? WHERE id = ?");
    foreach ($ids as $i => $id) {
        $u->execute([$i + 1, $id]);
    }
}

/** direction: -1 = earlier, +1 = later */
function move_about_item(string $table, int $id, int $direction): void
{
    renumber_about($table);
    $ids = array_map('intval', db()->query("SELECT id FROM {$table} ORDER BY sort_order, id")->fetchAll(PDO::FETCH_COLUMN));
    $pos = array_search($id, $ids, true);
    $swap = $pos + $direction;
    if ($pos === false || $swap < 0 || $swap >= count($ids)) {
        return;
    }
    $u = db()->prepare("UPDATE {$table} SET sort_order = ? WHERE id = ?");
    $u->execute([$swap + 1, $ids[$pos]]);
    $u->execute([$pos + 1, $ids[$swap]]);
}

/** Date shown on the public page: DD/MM/YYYY, exactly like the original page. */
function about_date(?string $iso): string
{
    return $iso ? (new DateTimeImmutable($iso))->format('d/m/Y') : '';
}
