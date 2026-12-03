<?php
/* Small helper functions used everywhere. */

/** Escape text before printing it into HTML. Use e() on EVERY value that came from the database or a user. */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Today's date (YYYY-MM-DD) in Asia/Kolkata - the single source of truth for announcement expiry. */
function today_ist(): string
{
    $tz = new DateTimeZone(app_config()['timezone']);
    return (new DateTimeImmutable('now', $tz))->format('Y-m-d');
}

function now_ist(): string
{
    $tz = new DateTimeZone(app_config()['timezone']);
    return (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function client_ip(): string
{
    // REMOTE_ADDR cannot be faked by the visitor, unlike X-Forwarded-For headers.
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/** Random file name that does not depend on anything the user typed. Example: 9f2c...e1.jpg */
function random_filename(string $extension): string
{
    return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
}

/** Show a plain error page and stop. Used for problems visitors should not see details of. */
function fail_safely(string $message, int $status = 500): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Error</title></head><body style="font-family:sans-serif;max-width:32rem;margin:3rem auto;padding:0 1rem">'
       . '<h1>Sorry</h1><p>' . e($message) . '</p></body></html>';
    exit;
}

/* ---- one-time messages shown after a redirect ("Saved", "Error ...") ---- */
function flash_set(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    start_secure_session();
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="' . ($f['type'] === 'ok' ? 'ok' : 'error') . '" role="alert">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}
