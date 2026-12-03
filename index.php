<?php
require __DIR__ . '/includes/bootstrap.php';

// The parish priest's photograph comes from the database (Church Leadership Management).
$L = leadership_all();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="static/CSS/style.css">
    <link rel="stylesheet" href="static/CSS/index style.css?v=1.5">

    <title data-i18n="title.home">ST.JOSEPH'S CHURCH KALIMAR</title>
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

    <div class="welcome">
        <h2 data-i18n="home.welcome.title">Welcome to our church</h2>
        <p data-i18n="home.welcome.sub">A place of faith, prayer, and community.</p>
    </div>

    <!-- Mobile flat grid: all 4 buttons as direct grid children so rows auto-align.
         Hidden on desktop via CSS, shown only on mobile. -->
    <div class="buttons-grid-mobile">
        <a href="announcement.php" class="mass-button">
            <p data-i18n="home.btn.announcements">New Announcements</p>
        </a>
        <a href="#mass-timings" class="mass-button">
            <p data-i18n="home.btn.massA">Click here for</p>
            <p data-i18n="home.btn.massB">Mass timings</p>
        </a>
        <a href="https://www.youtube.com" target="_blank" rel="noopener noreferrer" class="mass-button">
            <p data-i18n="home.btn.youtube">Our YouTube Channel</p>
        </a>
        <a href="https://www.instagram.com/stjosephchurchkalimar/" target="_blank" rel="noopener noreferrer"
            class="mass-button">
            <p data-i18n="home.btn.instagram">Our Instagram Page</p>
        </a>
    </div>

    <div class="hero-container">

        <div class="button-stack left-buttons">
            <a href="announcement.php" class="mass-button">
                <p data-i18n="home.btn.announcements">New Announcements</p>
            </a>
            <a href="https://youtube.com/@st.josephchurchkalimar?si=Ukj5O6_3pQhYVtL5" target="_blank" rel="noopener noreferrer" class="mass-button">
                <p data-i18n="home.btn.youtube">Our YouTube Channel</p>
            </a>
        </div>
        <div class="hero-image">
            <img src="images/church3.jpg" alt="St Joseph Church" data-i18n-alt="alt.hero">
        </div>
        <div class="button-stack right-buttons">
            <a href="#mass-timings" class="mass-button">
                <p data-i18n="home.btn.massA">Click here for</p>
                <p data-i18n="home.btn.massB">Mass timings</p>
            </a>
            <a href="https://www.instagram.com/stjosephchurchkalimar/" target="_blank" rel="noopener noreferrer"
                class="mass-button">
                <p data-i18n="home.btn.instagram">Our Instagram Page</p>
            </a>
        </div>
    </div>
    <div class="image_priest">
        <img src="<?= e(leader_photo_url($L['parish_priest'])) ?>" alt="Parish priest" data-i18n-alt="alt.priest">
    </div>
    <div class="message">
        <h3 data-i18n="home.message.title">Message from the parish priest</h3>
        <p data-i18n="home.message.body">Dear brothers and sisters in Christ, I joyfully welcome you to our parish
            website. May this digital space serve as a beacon of faith, hope, and love, nurturing our spiritual journey
            together. Dear brothers and sisters in Christ, I joyfully welcome you to our parish website. May this
            digital space serve as a beacon of faith, hope, and love, nurturing our spiritual journey together.</p>
    </div>
<div class="timings-row" id="mass-timings">
        <h2 class="Mass-timings" data-i18n="home.mass.title">Mass timings</h2>
        <div>
            <span class="day" data-i18n="home.mass.sunday">Sunday Mass</span>
            <span class="time" data-i18n="home.mass.sundayTime">7:30 AM</span>
            <hr>
        </div>
        <div>
            <span class="day" data-i18n="home.mass.weekday">Weekday Mass</span>
            <span class="time" data-i18n="home.mass.weekdayTime">6:30 AM</span>
            <hr>
        </div>

        <div class="wednesday-row">
    <div class="wednesday-days">

        <span class="day">
            <span data-i18n="home.mass.wednesday">Wednesday</span>
            <span class="bracket-text" data-i18n="home.mass.wednesdayBracket">(Rosary, Novena, Holy mass)</span>
        </span>

        <span class="day">
            <span data-i18n="home.mass.wednesday2">1st Wednesday of month</span>
            <span class="bracket-text" data-i18n="home.mass.wednesday2Bracket">(Rosary, Novena, Mass, Adoration)</span>
        </span>

    </div>

    <span class="time" data-i18n="home.mass.wednesdayTime">5:30 PM</span>
</div>

</div><!-- end .timings-row -->

    <div class="footer">
        <p data-i18n="footer.copyright">Copyright &copy; 2026 St. Joseph's Church, Kalimar. All rights reserved.</p>
        <p><span data-i18n="footer.designed">Designed by</span> I. Joshith</p>
        <p><span data-i18n="footer.call">Contact us at</span> +91 98422 72259</p>
        <p><span data-i18n="footer.email">Email us at:</span> stjosephchurchkalimar@gmail.com</p>
    </div>

    <script src="static/JS/script.js"></script>
</body>

</html>
