<?php
/*
 * Controlled PDF endpoint:  announcement_pdf.php?id=12            (view in browser)
 *                           announcement_pdf.php?id=12&download=1 (save to disk)
 * Visitors get a PDF only while its announcement is publicly visible (published, started, not expired).
 * A logged-in admin who may edit that announcement can also open it (for previewing drafts).
 * The real file location is never shown; the id is the only thing the visitor supplies.
 */
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$today = today_ist();
$s = db()->prepare('SELECT a.*, (' . ANNOUNCEMENT_PUBLIC_SQL . ') AS is_public FROM announcements a WHERE a.id = :id');
$s->execute([':pub_today' => $today, ':exp_today' => $today, ':id' => $id]);
$a = $s->fetch();

$allowed = false;
if ($a && $a['pdf_stored_name'] !== null) {
    $allowed = (int) $a['is_public'] === 1;
    // Only look at the session if the visitor already has an admin cookie; ordinary visitors never get a session.
    if (!$allowed && isset($_COOKIE['church_admin']) && current_admin() !== null) {
        $allowed = can_edit_announcement($a) || can('announcement.edit');
    }
}
$path = $allowed ? pdf_path($a['pdf_stored_name']) : null;
if ($path === null || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('File not found.');
}

$label = preg_replace('/[^A-Za-z0-9._ -]+/', '', (string) $a['pdf_original_name']);
$label = ($label !== '' && $label !== '.pdf') ? $label : 'announcement-' . $id . '.pdf';
$disposition = isset($_GET['download']) ? 'attachment' : 'inline';

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . $disposition . '; filename="' . str_replace('"', '', $label) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($path);
