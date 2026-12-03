<?php
require __DIR__ . '/includes/bootstrap.php';

// Names, phone numbers and photographs come from the database (Church Leadership Management in the admin dashboard).
$L = leadership_all();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="static/CSS/contact style.css">
    <link rel="stylesheet" href="static/CSS/style.css">

    <title data-i18n="title.contact">Contact | St. Joseph's Church, Kalimar</title>
    <script src="static/JS/translations.js" defer></script>
    <script src="static/JS/i18n.js" defer></script>
    <script src="static/JS/leadership.js" defer></script>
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

    <div class="contactus">
        <div class="line1">
            <p data-i18n="contact.title">Contact us</p>
        </div>
        <p data-i18n="contact.sub">We are ready to support you</p>
    </div>

    <div class="details">
        <div class="d1">
            <p class="c" data-i18n="contact.address">Address:</p>
            <p data-i18n="contact.addr1">Kalimar, Colachel</p>
            <p data-i18n="contact.addr2">Kanyakumari District</p>
            <p><span data-i18n="contact.pincode">Pincode:</span> 629 251</p>
        </div>
        <div class="d3">
            <p class="c" data-i18n="contact.email">Email:</p>
            <p>stjosephchurchkalimar@gmail.com</p>
        </div>
        <div class="d4">
            <p class="c" data-i18n="contact.hours">Office Hours:</p>
            <p data-i18n="contact.hoursValue">Mon - Sat: 6:00 AM - 7:30 PM</p>
        </div>
    </div>

    <div class="priestcontact">
<?= leader_block_html($L['parish_priest'], '        ') ?>
    </div>

    <div class="othercontact">
        <div class="assistcontact">
<?= leader_block_html($L['assistant_head'], '            ') ?>
        </div>

        <div class="secratrycontact">
<?= leader_block_html($L['secretary'], '            ') ?>
        </div>

        <div class="treasurercontact">
<?= leader_block_html($L['treasurer'], '            ') ?>
        </div>
    </div>

    <div class="find-us-section">
        <h2 data-i18n="contact.findUs">— FIND US —</h2>

        <!-- Main Card Box -->
        <div class="find-us-card">

            <!-- Left Side Map -->
            <div class="map-box">
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3949.2328289899233!2d77.24880687476893!3d8.179284401711177!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3b04fc307b5917d3%3A0x35ca083c066d753d!2sSt.%20Joseph's%20Church%2C%20Kalimar!5e0!3m2!1sen!2sin!4v1793884449025!5m2!1sen!2sin"
                    allowfullscreen="" loading="lazy" title="Map showing St. Joseph's Church, Kalimar"
                    data-i18n-title="contact.mapTitle">
                </iframe>
            </div>

            <!-- Right Side Address Info -->
            <div class="address-box">
                <h3><span aria-hidden="true">📍</span> <span data-i18n="contact.church">ST. JOSEPH'S CHURCH</span></h3>
                <p data-i18n="contact.addr1c">Kalimar, Colachel,</p>
                <p data-i18n="contact.addr2c">Kanyakumari District,</p>
                <p><span data-i18n="contact.state">Tamil Nadu</span> - 629 251</p>
                <p class="pincode"><span data-i18n="contact.pincode">Pincode:</span> 629 251</p>

                <!-- Get Directions Button -->
                <a href="https://maps.google.com/?q=St.+Joseph's+Church+Kalimar" target="_blank" rel="noopener"
                    class="directions-btn">
                    <span aria-hidden="true">🗺️</span> <span data-i18n="contact.directions">Get Directions</span>
                </a>
            </div>

        </div>
    </div>

    <div class="footer">
        <p data-i18n="footer.copyright">Copyright &copy; 2026 St. Joseph's Church, Kalimar. All rights reserved.</p>
        <p><span data-i18n="footer.designed">Designed by</span> I. Joshith</p>
        <p><span data-i18n="footer.call">Contact us at</span> +91 98422 72259</p>
        <p><span data-i18n="footer.email">Email us at:</span> stjosephchurchkalimar@gmail.com</p>
    </div>

    <script src="static/JS/script.js"></script>
</body>

</html>