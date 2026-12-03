<?php
declare(strict_types=1);
/* Shared announcement rules: what is public, PDF upload/serve, categories. */

/** The ONE rule for what visitors may see. Dates compare as YYYY-MM-DD strings in Asia/Kolkata.
 *  Expiry date is inclusive: visible all day on expiry_date, hidden from the next day. */
const ANNOUNCEMENT_PUBLIC_SQL =
    "a.status = 'published' AND a.publish_date <= :pub_today AND (a.expiry_date IS NULL OR a.expiry_date >= :exp_today)";

function public_announcements(): array
{
    $today = today_ist();
    $q = db()->prepare(
        'SELECT a.id, a.title_en, a.title_ta, a.body_en, a.body_ta, a.is_pinned, a.publish_date, a.pdf_stored_name,
                c.slug AS category_slug, c.name_en AS category_en, c.name_ta AS category_ta
         FROM announcements a JOIN announcement_categories c ON c.id = a.category_id
         WHERE ' . ANNOUNCEMENT_PUBLIC_SQL . '
         ORDER BY a.is_pinned DESC, a.publish_date DESC, a.id DESC'
    );
    $q->execute([':pub_today' => $today, ':exp_today' => $today]);
    return $q->fetchAll();
}

/** draft | scheduled | live | expired - used by the admin list. */
function announcement_state(array $a, string $today): string
{
    if ($a['status'] === 'draft') {
        return 'draft';
    }
    if ($a['expiry_date'] !== null && $a['expiry_date'] < $today) {
        return 'expired';
    }
    return $a['publish_date'] > $today ? 'scheduled' : 'live';
}

function valid_date(string $d): bool
{
    $x = DateTimeImmutable::createFromFormat('!Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}

function slugify(string $text): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $s !== '' ? substr($s, 0, 50) : 'category';
}

/* ------------------------------------------------------------------ PDFs */

function pdf_storage_dir(): string
{
    return rtrim((string) app_config()['storage_dir'], '/\\') . '/announcements';
}

/** Only names we generated ourselves are ever turned into a path (blocks directory traversal). */
function pdf_path(?string $stored): ?string
{
    if ($stored === null || !preg_match('/^[a-f0-9]{32}\.pdf$/', $stored)) {
        return null;
    }
    return pdf_storage_dir() . '/' . $stored;
}

function delete_pdf_file(?string $stored): void
{
    $path = pdf_path($stored);
    if ($path !== null && is_file($path)) {
        @unlink($path);
    }
}

/**
 * Validate and store an uploaded PDF.
 * Returns ['stored'=>..., 'original'=>..., 'size'=>...] or ['error'=>message]. Returns null if nothing was uploaded.
 */
function store_uploaded_pdf(array $file): ?array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'The PDF is larger than this server allows. Please use a smaller file.'];
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'The PDF could not be uploaded. Please try again.'];
    }
    $max = (int) app_config()['max_pdf_bytes'];
    if ($file['size'] <= 0 || $file['size'] > $max) {
        return ['error' => 'The PDF must be smaller than ' . (int) ($max / 1048576) . ' MB.'];
    }
    $original = (string) $file['name'];
    if (strtolower(pathinfo($original, PATHINFO_EXTENSION)) !== 'pdf') {
        return ['error' => 'Only .pdf files are allowed.'];
    }
    // Check the real contents, not the name: PDF files always start with "%PDF-" ...
    $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
    // ... and the detected MIME type must agree.
    $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : 'application/pdf';
    if ($head !== '%PDF-' || $mime !== 'application/pdf') {
        return ['error' => 'That file is not a real PDF document.'];
    }
    $dir = pdf_storage_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        error_log('Cannot create PDF storage folder: ' . $dir);
        return ['error' => 'The server cannot store files right now. Please contact the website owner.'];
    }
    $stored = random_filename('pdf');
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
        error_log('move_uploaded_file failed for PDF');
        return ['error' => 'The PDF could not be saved. Please contact the website owner.'];
    }
    // The original name is only a label for downloads: keep letters, numbers, dot, dash, underscore, space.
    $label = preg_replace('/[^A-Za-z0-9._ -]+/', '', basename(str_replace('\\', '/', $original)));
    $label = $label !== '' && $label !== '.pdf' ? substr($label, 0, 150) : 'announcement.pdf';
    return ['stored' => $stored, 'original' => $label, 'size' => (int) $file['size']];
}
