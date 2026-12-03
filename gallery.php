<?php
require __DIR__ . '/includes/bootstrap.php';

// Categories and published photos come from the database (managed in the admin dashboard).
$groups = public_gallery();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="static/CSS/gallery style.css">
    <link rel="stylesheet" href="static/CSS/style.css">

    <title data-i18n="title.gallery">Gallery | St. Joseph's Church, Kalimar</title>
    <script src="static/JS/translations.js" defer></script>
    <script src="static/JS/i18n.js" defer></script>
    <script src="static/JS/gallery.js" defer></script>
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
    <main class="gallery-wrapper">
        <div class="gallery-heading">
            <h2 data-i18n="gallery.title">Our Gallery</h2>
            <p data-i18n="gallery.sub">Moments and memories from our church</p>
        </div>
        <?php if (!$groups): ?>
        <p class="gallery-empty" data-i18n="gallery.empty">No photographs have been published yet.</p>
        <?php endif; ?>
<?php foreach ($groups as $g): $c = $g['cat']; ?>
        <section class="gallery-section">
            <h3 data-en="<?= e($c['name_en']) ?>" data-ta="<?= e($c['name_ta']) ?>"><?= e($c['name_en']) ?></h3>
<?php if ($c['description_en'] !== '' || $c['description_ta'] !== ''): ?>
            <p class="gallery-desc" data-en="<?= e($c['description_en']) ?>" data-ta="<?= e($c['description_ta']) ?>"><?= e($c['description_en']) ?></p>
<?php endif; ?>
            <div class="photo-grid">
<?php foreach ($g['photos'] as $p):
    $alt = $p['alt_en'] !== '' ? $p['alt_en'] : ($p['caption_en'] !== '' ? $p['caption_en'] : $c['name_en']); ?>
                <img src="<?= e(gallery_url($p['filename'])) ?>" alt="<?= e($alt) ?>" title="<?= e($p['caption_en']) ?>"
                    data-alt-en="<?= e($alt) ?>" data-alt-ta="<?= e($p['alt_ta'] !== '' ? $p['alt_ta'] : $p['caption_ta']) ?>"
                    data-cap-en="<?= e($p['caption_en']) ?>" data-cap-ta="<?= e($p['caption_ta']) ?>"
                    loading="lazy" onclick="openImage(this.src, this.title)">
<?php endforeach; ?>
            </div>
        </section>
<?php endforeach; ?>

        <div id="imagePopup" class="image-popup" onclick="closeImage()" data-i18n-label="gallery.popup"
            aria-label="Enlarged photo - press Escape to close">
            <span class="close-popup" aria-hidden="true">&times;</span>
            <img id="popupImage" src="" alt="Gallery Image" data-i18n-alt="alt.galleryImage">
            <p id="popupCaption" class="popup-caption" hidden></p>
        </div>
    </main>
    <div class="footer">
        <p data-i18n="footer.copyright">Copyright &copy; 2026 St. Joseph's Church, Kalimar. All rights reserved.</p>
        <p><span data-i18n="footer.designed">Designed by</span> I. Joshith</p>
        <p><span data-i18n="footer.call">Contact us at</span> +91 98422 72259</p>
        <p><span data-i18n="footer.email">Email us at:</span> stjosephchurchkalimar@gmail.com</p>
    </div>
    <script src="static/JS/script.js"></script>
</body>

</html>