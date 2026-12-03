# Asset Audit Report

St. Joseph's Church, Kalimar - audit of the ORIGINAL website you supplied (`own_church_web.zip`), re-checked against the final PHP/MySQL version.

Totals: 30 files in `images/` (39.1 MB), 50 distinct image paths referenced by your HTML/CSS/JS.

## 1. All existing image files

| File | Size | Used by |
|---|---|---|
| `assistant head.jpg` | 16 KB | contact.html |
| `choir.jpg` | 2137 KB | Committees.html |
| `church.jpeg` | 1136 KB | about.html |
| `church1.jpg` | 10 KB | **not referenced** |
| `church2.jpg` | 13 KB | about.html |
| `church3.HEIC` | 3094 KB | **not referenced** |
| `church3.jpg` | 527 KB | about.html, index.html, new_church.html |
| `church4.HEIC` | 3408 KB | **not referenced** |
| `construction.jpg` | 4744 KB | Committees.html |
| `education.jpg` | 3703 KB | Committees.html |
| `feast1.jpeg` | 145 KB | about.html, gallery.html |
| `finance.jpg` | 2343 KB | Committees.html |
| `labor.png` | 164 KB | Anbiyams.html, movement.html |
| `litttle way.jpg` | 44 KB | Anbiyams.html, movement.html |
| `liturgy.jpg` | 3985 KB | Committees.html |
| `logo.jpeg` | 242 KB | Anbiyams.html, Committees.html, about.html, announcement.html, associations.html, church_council.html, contact.html, gallery.html, index.html, movement.html, new_church.html |
| `maintenance..jpg` | 1173 KB | Committees.html |
| `media.jpg` | 5124 KB | Committees.html |
| `old_church1.jpg` | 57 KB | about.html |
| `old_church2.jpg` | 24 KB | **not referenced** |
| `own_church_web_updated.zip` | 7716 KB | **not referenced** |
| `piano.jpg` | 72 KB | Anbiyams.html, movement.html |
| `priest edwin coat.jpg` | 6 KB | about.html, contact.html, index.html |
| `rural.jpg` | 20 KB | associations.html |
| `secretory.jpg` | 25 KB | contact.html |
| `treasurer.jpg` | 20 KB | contact.html |
| `vincent eh paul.jpg` | 13 KB | associations.html |
| `woman.jpg` | 22 KB | Anbiyams.html, movement.html |
| `ycs.jpg` | 47 KB | Anbiyams.html, church_council.html, movement.html |
| `youth.jpg` | 25 KB | Anbiyams.html, movement.html |

## 2. Missing referenced images (25)

These paths appear in your original pages but no such file exists in `images/`. They all belong to the old `gallery.html`, which therefore showed broken images.

| Referenced path | Referenced by |
|---|---|
| `images/christmas1.jpg` | gallery.html |
| `images/christmas2.jpg` | gallery.html |
| `images/christmas3.jpg` | gallery.html |
| `images/christmas4.jpg` | gallery.html |
| `images/christmas5.jpg` | gallery.html |
| `images/christmas6.jpg` | gallery.html |
| `images/christmas7.jpg` | gallery.html |
| `images/christmas8.jpg` | gallery.html |
| `images/exterior1.jpg` | gallery.html |
| `images/exterior2.jpg` | gallery.html |
| `images/exterior3.jpg` | gallery.html |
| `images/exterior4.jpg` | gallery.html |
| `images/feast10.jpg` | gallery.html |
| `images/feast2.jpg` | gallery.html |
| `images/feast3.jpg` | gallery.html |
| `images/feast4.jpg` | gallery.html |
| `images/feast5.jpg` | gallery.html |
| `images/feast6.jpg` | gallery.html |
| `images/feast7.jpg` | gallery.html |
| `images/feast8.jpg` | gallery.html |
| `images/feast9.jpg` | gallery.html |
| `images/interior1.jpg` | gallery.html |
| `images/interior2.jpg` | gallery.html |
| `images/interior3.jpg` | gallery.html |
| `images/interior4.jpg` | gallery.html |

Case-only mismatches (would work on Windows but break on Linux hosting): **0**.

**What was done:** nothing was deleted or silently dropped. The original `gallery.html` is kept in `docs/legacy/gallery.html`. The new `gallery.php` is database driven, so it shows only photographs that really exist. Upload real photographs for these four sections in the dashboard (Gallery photos). The optional file `database/optional_import_existing_gallery.sql` recreates the four original sections and the one photograph that does exist (`feast1.jpeg`).

## 3. Unused image files (5)

- `images/church1.jpg` (10 KB)
- `images/church3.HEIC` (3094 KB) - HEIC is not displayable in most browsers
- `images/church4.HEIC` (3408 KB) - HEIC is not displayable in most browsers
- `images/old_church2.jpg` (24 KB)
- `images/own_church_web_updated.zip` (7716 KB) - an old backup copy of the whole site stored inside images/ (7.9 MB); safe to remove from the live server after you have your own backup

None of these were deleted. Recommendation: do not upload them to the hosting server (saves space), but keep them in your own backup.

## 4. Large images (over 1 MB)

Large photographs slow down the website on mobile data. They still work and were left untouched. Consider compressing them (for example with squoosh.app) before going live.

- `images/own_church_web_updated.zip` - 7.5 MB
- `images/media.jpg` - 5.0 MB
- `images/construction.jpg` - 4.6 MB
- `images/liturgy.jpg` - 3.9 MB
- `images/education.jpg` - 3.6 MB
- `images/church4.HEIC` - 3.3 MB
- `images/church3.HEIC` - 3.0 MB
- `images/finance.jpg` - 2.3 MB
- `images/choir.jpg` - 2.1 MB
- `images/maintenance..jpg` - 1.1 MB
- `images/church.jpeg` - 1.1 MB

(Photographs uploaded through the new dashboard are automatically resized to at most 2000 px (gallery) or 1000 px (leadership), so new uploads do not have this problem.)

## 5. File names that can cause trouble

These work on XAMPP/Windows and were kept exactly as they are, because every link uses the exact same spelling and capitalisation. On Linux hosting (cPanel) upper/lower case matters, so do not rename or re-capitalise them in only one place.

- `images/assistant head.jpg`
- `images/church3.HEIC`
- `images/church4.HEIC`
- `images/litttle way.jpg`
- `images/maintenance..jpg`
- `images/priest edwin coat.jpg`
- `images/vincent eh paul.jpg`
- Folders `static/CSS/`, `static/JS/` and files `static/CSS/gallery style.css`, `index style.css`, `about style.css`, `contact style.css` (spaces and capitals)
- Pages `Anbiyams.html`, `Committees.html` (capital first letter)

## 6. After the conversion (final website)

- A crawl of every public page found **59 unique local links, images, CSS files, scripts and CSS `url()` references - all resolve (HTTP 200)**.
- Leadership photographs: your original pictures (`priest edwin coat.jpg`, `assistant head.jpg`, `secretory.jpg`, `treasurer.jpg`) are used as the default pictures until the Super Admin uploads new ones.
- Uploaded pictures are stored in `uploads/gallery/` and `uploads/leadership/`; PDFs in `storage/announcements/`. These folders are created empty (the one legacy gallery photo is pre-copied).
