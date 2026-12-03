<?php
require __DIR__ . '/includes/bootstrap.php';

// Everything visitors see comes from the database. Expired / draft / not-yet-started items are excluded in the SQL itself.
$announcements = public_announcements();
$categories = db()->query('SELECT slug, name_en, name_ta FROM announcement_categories ORDER BY sort_order, id')->fetchAll();
$total = count($announcements);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title data-i18n="title.announcements">Announcements | St. Joseph's Church, Kalimar</title>

    <link rel="stylesheet" href="static/CSS/style.css">
    <link rel="stylesheet" href="static/CSS/announcements.css">
    <script src="static/JS/translations.js" defer></script>
    <script src="static/JS/i18n.js" defer></script>
</head>

<body>
    <header class="Name">
        <div class="church-brand">
            <div class="logo">
                <img src="images/logo.jpeg" alt="Church logo" data-i18n-alt="alt.logo">
            </div>
            <div class="brand-text-container">
                <h1 data-i18n="brand.name">ST. JOSEPH'S CHURCH, KALIMAR</h1>
                <span class="diocese-subtitle" data-i18n="brand.diocese">Kottar Diocese</span>
            </div>
        </div>
        <nav class="navigation" aria-label="Main">
            <a class="home" href="index.php" data-i18n="nav.home">Home</a>
            <a class="about" href="about.php" data-i18n="nav.about">About</a>
            <div class="dropdown">
                <a class="councils" href="#" onclick="toggleDropdown(event)" data-i18n="nav.councils">Councils</a>
                <div class="dropdown-content" id="councilsDropdown">
                    <a href="church_council.html" data-i18n="nav.church_council">Church Council</a>
                    <a href="Committees.html" data-i18n="nav.Committees">Committees</a>
                    <a href="movement.html" data-i18n="nav.movements">Movements</a>
                    <a href="associations.html" data-i18n="nav.associations">Associations</a>
                    <a href="Anbiyams.html" data-i18n="nav.Anbiyams">Anbiyams</a>
                </div>
            </div>
            <a class="gallery" href="gallery.php" data-i18n="nav.gallery">Gallery</a>
            <a class="contact" href="contact.php" data-i18n="nav.contact">Contact</a>
        </nav>
    </header>

    <main class="announcement-page">
        <section class="announcement-hero">


            <h2 data-i18n="ann.hero.title">Church Announcements</h2>

            <p data-i18n="ann.hero.sub">Stay informed about upcoming Masses, events and parish activities.</p>
        </section>

        <section class="announcement-section">
            <div class="announcement-heading">
                <div>
                    <h2 data-i18n="ann.latest">Latest Notices</h2>
                    <p id="noticeCount" aria-live="polite"><?= $total ?> announcement(s)</p>
                </div>
            </div>


            <div class="announcement-filters">
                <label class="sr-only" for="categoryFilter" data-i18n="ann.filter">Filter announcements</label>

                <select id="categoryFilter">
                    <option value="all" data-i18n="ann.cat.all">All announcements</option>
<?php foreach ($categories as $c): ?>
                    <option value="<?= e($c['slug']) ?>" data-en="<?= e($c['name_en']) ?>" data-ta="<?= e($c['name_ta']) ?>"><?= e($c['name_en']) ?></option>
<?php endforeach; ?>
                </select>
            </div>

            <div id="announcementList" class="announcement-grid" aria-live="polite">
<?php foreach ($announcements as $a): ?>
                <article class="notice-card<?= $a['is_pinned'] ? ' pinned' : '' ?>" data-category="<?= e($a['category_slug']) ?>">
                    <div class="notice-meta">
                        <span class="notice-category" data-en="<?= e($a['category_en']) ?>" data-ta="<?= e($a['category_ta']) ?>"><?= e($a['category_en']) ?></span>
<?php if ($a['is_pinned']): ?>
                        <span data-i18n="ann.important">★ Important</span>
<?php endif; ?>
                    </div>
                    <p class="notice-date" data-date="<?= e($a['publish_date']) ?>"><?= e((new DateTimeImmutable($a['publish_date']))->format('j M Y')) ?></p>
                    <h3 data-en="<?= e($a['title_en']) ?>" data-ta="<?= e($a['title_ta']) ?>"><?= e($a['title_en']) ?></h3>
                    <p class="notice-body" data-en="<?= e($a['body_en']) ?>" data-ta="<?= e($a['body_ta']) ?>"><?= e($a['body_en']) ?></p>
<?php if ($a['pdf_stored_name']): ?>
                    <div class="notice-actions">
                        <a href="announcement_pdf.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener" data-i18n="ann.pdf.view">View PDF</a>
                        <a href="announcement_pdf.php?id=<?= (int) $a['id'] ?>&amp;download=1" data-i18n="ann.pdf.download">Download PDF</a>
                    </div>
<?php endif; ?>
                    <div class="notice-footer" data-i18n="ann.cardFooter">St. Joseph's Church, Kalimar</div>
                </article>
<?php endforeach; ?>
            </div>

            <p id="emptyMessage" class="empty-message"<?= $total > 0 ? ' hidden' : '' ?> data-i18n="ann.empty">There are no current announcements.
            </p>
        </section>
    </main>

    <footer class="footer">
        <p><span data-i18n="footer.call">Contact us at</span> +91 98422 72259</p>
        <p><span data-i18n="footer.email">Email us at:</span> stjosephchurchkalimar@gmail.com</p>
        <p data-i18n="footer.copyright">Copyright &copy; 2026 St. Joseph's Church, Kalimar. All rights reserved.</p>
    </footer>

    <script src="static/JS/script.js"></script>
    <script src="static/JS/announcements.js" defer></script>
</body>

</html>