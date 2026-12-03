<?php
declare(strict_types=1);
/* Shared checks for creating/editing administrator accounts. */

/** Roles the Super Admin may assign: Admin and Editor only (there is exactly one Super Admin role). */
function assignable_roles(): array
{
    return db()->query("SELECT id, slug, name_en FROM roles WHERE slug IN ('admin','editor') ORDER BY id")->fetchAll();
}

function email_in_use(string $email, int $exceptId = 0): bool
{
    $s = db()->prepare('SELECT COUNT(*) FROM admins WHERE email = ? AND id <> ?');
    $s->execute([$email, $exceptId]);
    return (int) $s->fetchColumn() > 0;
}

/** Returns a list of error messages (empty list = OK). */
function profile_errors(string $fullName, string $email, int $exceptId = 0): array
{
    $err = [];
    if ($fullName === '' || mb_strlen($fullName) > 120) {
        $err[] = 'Please enter the full name (up to 120 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $err[] = 'Please enter a valid email address.';
    } elseif (email_in_use($email, $exceptId)) {
        $err[] = 'That email address is already used by another account.';
    }
    return $err;
}
