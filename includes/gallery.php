<?php
declare(strict_types=1);
/* Shared gallery rules: safe image upload, file paths, public query, ordering. */

const GALLERY_MAX_SIDE   = 2000;        // pictures larger than this are scaled down (keeps pages fast on phones)
const GALLERY_MAX_PIXELS = 36000000;    // refuse huge images (protects server memory)
const GALLERY_MAX_FILES  = 20;          // per upload

function gallery_dir(): string
{
    return rtrim((string) app_config()['uploads_dir'], '/\\') . '/gallery';
}

/** Only plain file names are ever turned into a path (blocks directory traversal). */
function gallery_path(?string $name): ?string
{
    if ($name === null || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,79}$/', $name) || str_contains($name, '..')) {
        return null;
    }
    return gallery_dir() . '/' . $name;
}

function delete_gallery_file(?string $name): void
{
    $path = gallery_path($name);
    if ($path !== null && is_file($path)) {
        @unlink($path);
    }
}

/** Public URL (relative to the site root) of a stored photo. */
function gallery_url(string $name): string
{
    return 'uploads/gallery/' . rawurlencode($name);
}

function ini_bytes(string $v): int
{
    $v = trim($v);
    if ($v === '-1') { return PHP_INT_MAX; }
    $n = (int) $v;
    return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
}

/**
 * Validate an uploaded picture, then RE-ENCODE it with GD and store it under a random name.
 * Re-encoding throws away anything hidden inside the file (metadata, scripts, polyglot tricks).
 * Returns ['filename'=>..] or ['error'=>message].
 */
function store_uploaded_image(array $file, ?string $dir = null, int $maxSide = GALLERY_MAX_SIDE): array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'is larger than this server allows'];
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'could not be uploaded'];
    }
    $max = (int) app_config()['max_image_bytes'];
    if ($file['size'] <= 0 || $file['size'] > $max) {
        return ['error' => 'is larger than ' . (int) ($max / 1048576) . ' MB'];
    }
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return ['error' => 'is not a JPG, PNG or WebP picture'];     // SVG, GIF, PHP etc. are all refused here
    }
    $info = @getimagesize($file['tmp_name']);                         // reads the real image header
    $types = [IMAGETYPE_JPEG => ['image/jpeg', 'jpg'], IMAGETYPE_PNG => ['image/png', 'png'], IMAGETYPE_WEBP => ['image/webp', 'webp']];
    if ($info === false || !isset($types[$info[2]])) {
        return ['error' => 'is not a real JPG, PNG or WebP picture'];
    }
    [$mime, $outExt] = $types[$info[2]];
    if (class_exists('finfo') && (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== $mime) {
        return ['error' => 'is not a real JPG, PNG or WebP picture'];
    }
    [$w, $h] = [(int) $info[0], (int) $info[1]];
    if ($w < 1 || $h < 1 || $w * $h > GALLERY_MAX_PIXELS) {
        return ['error' => 'has too many pixels - please make it smaller before uploading'];
    }
    if (!function_exists('imagecreatefromstring')) {
        error_log('GD extension missing: cannot process gallery images');
        return ['error' => 'cannot be processed: the server image library (GD) is not enabled'];
    }
    @ini_set('memory_limit', '512M');
    $limit = ini_bytes((string) ini_get('memory_limit'));
    if ($w * $h * 6 > $limit - memory_get_usage()) {
        return ['error' => 'is too big for this server to process - please make it smaller'];
    }
    $img = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
    if ($img === false) {
        return ['error' => 'could not be read as a picture'];
    }
    // Phones store "rotate me" in EXIF; apply it so the picture is not sideways after re-encoding.
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $rot = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if ($rot !== 0 && ($r = imagerotate($img, $rot, 0)) !== false) {
            $img = $r;
        }
    }
    $w = imagesx($img); $h = imagesy($img);
    if (max($w, $h) > $maxSide) {
        $scale = $maxSide / max($w, $h);
        $small = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
        if ($mime !== 'image/jpeg') {
            imagealphablending($small, false);
            imagesavealpha($small, true);
        }
        imagecopyresampled($small, $img, 0, 0, 0, 0, imagesx($small), imagesy($small), $w, $h);
        $img = $small;
    }
    if ($mime !== 'image/jpeg') {
        imagealphablending($img, false);
        imagesavealpha($img, true);
    }
    $dir = $dir ?? gallery_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        error_log('Cannot create gallery folder: ' . $dir);
        return ['error' => 'cannot be saved: the server folder is missing'];
    }
    $name = random_filename($outExt);
    $dest = $dir . '/' . $name;
    $saved = match ($mime) {
        'image/jpeg' => imagejpeg($img, $dest, 85),
        'image/png'  => imagepng($img, $dest, 6),
        default      => imagewebp($img, $dest, 85),
    };
    if (!$saved || !is_file($dest) || filesize($dest) === 0) {
        @unlink($dest);
        return ['error' => 'could not be saved'];
    }
    @chmod($dest, 0644);
    return ['filename' => $name];
}

/** Published photos grouped by category, for the public page. Categories with no published photo are left out. */
function public_gallery(): array
{
    $rows = db()->query(
        "SELECT p.id, p.filename, p.title, p.caption_en, p.caption_ta, p.alt_en, p.alt_ta,
                c.id AS cat_id, c.name_en, c.name_ta, c.description_en, c.description_ta
         FROM gallery_photos p JOIN gallery_categories c ON c.id = p.category_id
         WHERE p.status = 'published'
         ORDER BY c.sort_order, c.id, p.sort_order, p.id"
    )->fetchAll();
    $groups = [];
    foreach ($rows as $r) {
        $groups[$r['cat_id']]['cat'] = $r;
        $groups[$r['cat_id']]['photos'][] = $r;
    }
    return array_values($groups);
}

function next_photo_order(int $categoryId): int
{
    $s = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM gallery_photos WHERE category_id = ?');
    $s->execute([$categoryId]);
    return (int) $s->fetchColumn();
}

/** Give the photos of one category the numbers 1,2,3... in their current order (removes ties). */
function renumber_category(int $categoryId): void
{
    $s = db()->prepare('SELECT id FROM gallery_photos WHERE category_id = ? ORDER BY sort_order, id');
    $s->execute([$categoryId]);
    $u = db()->prepare('UPDATE gallery_photos SET sort_order = ? WHERE id = ?');
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $i => $id) {
        $u->execute([$i + 1, $id]);
    }
}

/** direction: -1 = earlier, +1 = later */
function move_photo(int $photoId, int $direction): void
{
    $s = db()->prepare('SELECT category_id FROM gallery_photos WHERE id = ?');
    $s->execute([$photoId]);
    $cat = (int) $s->fetchColumn();
    if ($cat === 0) { return; }
    renumber_category($cat);
    $s = db()->prepare('SELECT id FROM gallery_photos WHERE category_id = ? ORDER BY sort_order, id');
    $s->execute([$cat]);
    $ids = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    $pos = array_search($photoId, $ids, true);
    $swap = $pos + $direction;
    if ($pos === false || $swap < 0 || $swap >= count($ids)) { return; }
    $u = db()->prepare('UPDATE gallery_photos SET sort_order = ? WHERE id = ?');
    $u->execute([$swap + 1, $ids[$pos]]);
    $u->execute([$pos + 1, $ids[$swap]]);
}
