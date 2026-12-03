# Migration Plan (Phases 2-4)

Rule: the existing site is kept. Only files listed under "Converted" change. Everything else is untouched.

## Pages
| Page | Action | Why |
|---|---|---|
| `announcement.html` | → `announcement.php` | Reads announcements from the database; same HTML/CSS classes; `announcements.js` retired afterwards |
| `gallery.html` | → `gallery.php` | Categories/photos from database; same `.photo-grid`, popup and `openImage()` |
| `contact.html` | → `contact.php` | Four leadership blocks from database |
| `index.html` | → `index.php` | Parish priest photo from database |
| `about`, `church_council`, `Committees`, `Anbiyams`, `associations`, `movement`, `new_church` | unchanged | No database content |

Links to the four converted pages are updated in every page's header/footer/nav (`gallery.html` → `gallery.php`, etc.). Old `.html` URLs are redirected by a small `.htaccess` rule so existing bookmarks keep working.

## New folders
```
includes/   settings, database, helpers, later: auth/csrf/upload code   (blocked from browsers)
admin/      login + dashboard (Phase 5-6)
install/    one-time first Super Admin setup, locks itself (Phase 5)
uploads/    gallery/ and leadership/ pictures (PHP execution disabled)
storage/    announcement PDFs (blocked; served only through a PHP file with permission checks)
database/   schema.sql (+ optional import of the 3 current announcements)
```

## Key decisions
- **Languages:** PHP prints both languages into each element (`data-en`/`data-ta`); the existing `ChurchI18n` + `church:languagechange` picks one. No second switcher.
- **Leadership titles** keep using the existing `hon.rev / hon.mr / hon.mrs` translations; only the name is stored per language. Empty Tamil name → English name is shown.
- **Fallback photos** for leadership = the images used today (`images/priest edwin coat.jpg`, etc.), used when no photo is uploaded.
- **Announcement categories** are a database table (editable), seeded with the current four and their Tamil names.
- **Expiry:** public query = `status='published' AND publish_date <= today AND (expiry_date IS NULL OR expiry_date >= today)`, where *today* comes from PHP in Asia/Kolkata (not the database clock). Tested.
- **Category deletion:** the database blocks deleting a gallery category that still has photos (`ON DELETE RESTRICT`); the dashboard will force "reassign" or "delete photos too".
- **Roles:** stored as `roles` table (super_admin, admin, editor). All permission checks happen in PHP on every request (Phase 5).
- **Missing gallery images:** the 25 non-existent files are not imported; upload real photos in the dashboard.

## Phase status
- Phase 2/3 (audit, plan, database design): done
- Phase 4 (backend foundation): done: `bootstrap.php`, `db.php`, `helpers.php`, `config.sample.php`, folder protection
- Next, Phase 5: installer (first Super Admin), login/logout, sessions, CSRF, rate limiting, role checks
