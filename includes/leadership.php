<?php
declare(strict_types=1);
/* Church leadership: the four fixed positions, their names and photographs. */

const LEADER_MAX_SIDE = 1000;   // photos are shown as circles of at most 350 px; 1000 px is plenty and keeps pages fast

/** The four positions in display order: key => [translation key, English label, fallback photo]. */
function leader_positions(): array
{
    return [
        'parish_priest'  => ['contact.priest',    'Parish Priest',  'images/priest edwin coat.jpg'],
        'assistant_head' => ['contact.assistant', 'Assistant Head', 'images/assistant head.jpg'],
        'secretary'      => ['contact.secretary', 'Secretary',      'images/secretory.jpg'],
        'treasurer'      => ['contact.treasurer', 'Treasurer',      'images/treasurer.jpg'],
    ];
}

/** Titles that already have Tamil translations in translations.js. */
function leader_honorifics(): array
{
    return ['' => 'None', 'hon.rev' => 'Rev. Fr.', 'hon.mr' => 'Mr.', 'hon.mrs' => 'Mrs.'];
}

function leadership_dir(): string
{
    return rtrim((string) app_config()['uploads_dir'], '/\\') . '/leadership';
}

function leadership_path(?string $name): ?string
{
    if ($name === null || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        return null;
    }
    return leadership_dir() . '/' . $name;
}

function delete_leadership_file(?string $name): void
{
    $p = leadership_path($name);
    if ($p !== null && is_file($p)) {
        @unlink($p);
    }
}

/** All four rows keyed by position (missing rows are filled with empty values so pages never break). */
function leadership_all(): array
{
    $rows = [];
    foreach (db()->query('SELECT * FROM leadership')->fetchAll() as $r) {
        $rows[$r['position_key']] = $r;
    }
    foreach (leader_positions() as $key => $_) {
        $rows[$key] ??= ['position_key' => $key, 'honorific_key' => '', 'name_en' => '', 'name_ta' => '', 'phone' => '', 'photo_filename' => null];
    }
    return $rows;
}

/** Uploaded photo if it exists on disk, otherwise the default picture used by the original site. */
function leader_photo_url(array $row): string
{
    $p = leadership_path($row['photo_filename'] ?? null);
    if ($p !== null && is_file($p)) {
        return 'uploads/leadership/' . $row['photo_filename'];
    }
    return implode('/', array_map('rawurlencode', explode('/', leader_positions()[$row['position_key']][2])));
}

function leader_has_photo(array $row): bool
{
    $p = leadership_path($row['photo_filename'] ?? null);
    return $p !== null && is_file($p);
}

/** <h3> contents: translated title + the name in both languages (Tamil falls back to English in the browser). */
function leader_name_html(array $row): string
{
    $title = '';
    $h = leader_honorifics();
    if (($row['honorific_key'] ?? '') !== '' && isset($h[$row['honorific_key']])) {
        $title = '<span data-i18n="' . e($row['honorific_key']) . '">' . e($h[$row['honorific_key']]) . '</span> ';
    }
    return $title . '<span class="leader-name" data-en="' . e($row['name_en']) . '" data-ta="' . e($row['name_ta']) . '">' . e($row['name_en']) . '</span>';
}

/** One person's block: heading, photo, name, phone. Same markup/classes as the original contact page. */
function leader_block_html(array $row, string $indent = ''): string
{
    [$key, $label] = leader_positions()[$row['position_key']];
    $img = '<img src="' . e(leader_photo_url($row)) . '" alt="' . e($label) . '" data-i18n-alt="' . e($key) . '">';
    $out = $indent . '<h2 data-i18n="' . e($key) . '">' . e($label) . "</h2>\n"
         . $indent . "<div class=\"contact1\">\n"
         . $indent . '    ' . $img . "\n"
         . $indent . '    <h3>' . leader_name_html($row) . "</h3>\n";
    if (($row['phone'] ?? '') !== '') {
        $out .= $indent . '    <p>' . e($row['phone']) . "</p>\n";
    }
    return $out . $indent . "</div>\n";
}
