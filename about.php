<?php
require __DIR__ . '/includes/bootstrap.php';

// "Priests and Sisters from Our Parish" and "Priest History" come from the database
// (managed in the admin dashboard). A section with no published entries is left out.
$blocks = [];
foreach (about_sections_config() as $cfg) {
    $blocks[] = ['cfg' => $cfg, 'section' => about_section_row($cfg['section']), 'items' => about_public_items($cfg)];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="static/CSS/style.css">
    <link rel="stylesheet" href="static/CSS/about style.css">

    <title data-i18n="title.about">About | St. Joseph's Church, Kalimar</title>
    <script src="static/JS/translations.js" defer></script>
    <script src="static/JS/i18n.js" defer></script>
    <script src="static/JS/about.js" defer></script>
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
    <div class="about">
        <h1 data-i18n="about.heading">Our Patron</h1>
        <div class="img1">
            <img src="images/church2.jpg" alt="Saint" data-i18n-alt="alt.saint">
        </div>
        <div class="saint">
            <p data-i18n="about.body">St. Joseph is honoured by the Church as our patron and as the father and guardian
                of families. As the foster father of Jesus Christ, he lived a life full of love and sacrifice. His life
                of humility, honesty and hard work stands as a model for everyone. Obedient to the will of God, he
                lovingly protected and guided the Holy Family. We pray that St. Joseph, our patron, will always protect
                our families and our parish community with his grace. Through his intercession, may God grant us the
                grace to remain steadfast in faith, peace and love of God. We pray that the fatherly love and protection
                of St. Joseph may abide in our homes forever. By his blessing, may the people of our parish grow and
                flourish in unity and devotion. May the life of St. Joseph shine in our hearts forever as a light of
                simplicity, peace and dedication. Through his intercession, may our young people grow in good deeds and
                receive the grace to walk firmly in the way of God.</p>
        </div>
    </div>
    <div class="about2">
        <h1 data-i18n="about.heading1">History of Church</h1>
        <div class="pic2">
            <p data-i18n="about.body1">In the 16th century, St. Xavier proclaimed the Good News in the Kulasekaram
                (Kulachal) town area and brought hundreds of families into the Catholic Church. About 200 years ago
                (1800), the Catholic Christians living in this area desired to establish a center for their worship. It
                is said that a cross-shrine (kurusadi) was established by Mr. D. Selvamani, and many miracles occurred
                at that cross-shrine. The cross-shrine established in this way, along with the Catholic people who
                gathered there for prayer, were initially attached to the Alanchi parish, then to the Kurumpana parish,
                and thereafter to the Kulachal parish. Later, the cross-shrine was transformed into St. Joseph’s Chapel.
                In the year 1950, Kalimar began to function as a branch parish. Centering around Kalimar, this Kalimar
                branch parish encompassed all other Catholic Christians living in the town of Kulachal, excluding the
                coastal area. Under the supervision of the Kulachal parish priests, the Kalimar branch parish grew
                rapidly. In 1952, pious associations and before the prayer/catechism association (muraikalvi mandram)
                was started, the Christ the King statue was established at the church. Holy Mass was celebrated on
                Fridays, Saturdays, and Sundays. Foundation stone for the new church was laid in 1968, and construction
                work continued until 1982. However, daily Mass was celebrated starting from 1974. On November 20, 1982,
                the new church was blessed. Since 1984, according to diocesan rules, a parish pastoral council has been
                elected and the parish is administered. On May 15, 1997, Kalimar was established as an independent
                parish by Most Rev. Bishop Leon Dharmaraj. In this new parish, the Irumbili St. Antony’s branch
                parish—which had been attached to the Reethapuram parish up to that day—and the newly started Kulachal
                Weaver Street St. Sebastian’s branch parish were annexed. About 425 families belonging to various
                communities across 14 anbiyams (small Christian communities) are members of the parish. </p>
        </div>
        <div class="img2">
            <img src="images/old_church1.jpg" alt="Church" data-i18n-alt="alt.church">
            <img src="images/church2.jpg" alt="Church" data-i18n-alt="alt.church">
        </div>
    </div>
    <div class="about3">
        <h1 data-i18n="about.heading2">Important Historical Events</h1>
        <div class="img3">
            <img src="images/church.jpeg" alt="Old church" data-i18n-alt="alt.oldChurch">
            <img src="images/feast1.jpeg" alt="Parishioners" data-i18n-alt="alt.people">
        </div>
        <div class="pic3">
            <p data-i18n="about.body2">1952 - Statue of Christ the King was established outside the chapel.
                1954 - (Rev. Fr. Jacob Lopez) Pious associations and catechism classes were started. Friday, Saturday,
                and Sunday Holy Masses were held.
                1968 - Foundation stone for the new church was laid by Diocesan Vicar General Rev. Fr. Villavarayan on
                05.05.1968.
                1970 - Church construction work continued with the cooperation of the parishioners.
                1974 - Daily Holy Mass was started.
                1982 - Blessing of the church was conducted by Most Rev. Bishop M. Arockiasamy on 20.11.1982.
                1984 - Connection works were completed.
                1985 - Rev. Fr. Servatius. Holy Week liturgical services were conducted through the efforts of Sister
                Candida.
                1990 - Rev. Fr. Selvaraj. St. Joseph's Auditorium was built. Rev. Fr. Gaspar, Rev. Fr. Diyanisious.
                Preparations were made for Kalimar to become an independent parish.
                1997 - St. Joseph's Parish, Kalimar was established. From 15.05.1997, Parish Priest Rev. Fr. M.
                Aruldevadas. The presbytery (parish worker's house) and the ground floor of St. Valanar Commercial
                Complex were completed.
                2002 - Rev. Fr. V. Susai Marian and Rev. Fr. S. Santhiyagu C.Ss.R. took charge. The church altar was
                renovated, and the cemetery was landscaped.
                2005 - Rev. Fr. S. Santhiyagu C.Ss.R. took full charge. The upper floor of the commercial complex was
                built. St. Sebastian's Church at Weaver Street was completed. Land was purchased for development in
                Irumbili.
                2007 - Silver Jubilee of the Church on 25.11.2007.</p>
        </div>
    </div>
    <div class="about4">
        <h1 data-i18n="about.heading3">New Reconstructed Church</h1>
        <div class="pic4">
            <p data-i18n="about.body3">Colachel is an ancient historic town that bears witness to centuries of history.
                The Church of St. Joseph stands majestically at the entrance of this town, which is known for its many
                historical records and events. The parish of Kalimar, which is famous for several historical events,
                dedicates a church to the world to proclaim the glory of God and remind everyone that God is the Most
                High. The foundation stone was laid on 15 January 2017. Construction work continued for 1,078 days. The
                church was blessed and inaugurated on Sunday, 29 December 2019, on the Feast of the Holy Family. Thus,
                the church entered the New Year 2020 as a newly dedicated place of worship.</p>
            <h2 class="about_head" data-i18n="about.head1">Structure of the Church</h2>
            <p data-i18n="about.body3b">The church is constructed in a north-east to south-west direction. The total
                height from the front entrance to the cross at the top is 110 feet. The magnificent appearance of the
                church inspires everyone who sees it to pause for a moment in devotion and prayer. This is one of the
                church's special features.</p>
            <h2 class="about_head" data-i18n="about.head2">Tower</h2>
            <p data-i18n="about.body3c">In ancient times, Christians built churches as places to worship God. The towers
                were originally designed in the shape of a flame. The main tower, known as the Rajagopuram, was
                constructed to symbolise God. In Russia, Christians belonging to the Eastern Orthodox tradition follow a
                similar architectural style and construct towers of this form. Some of the ancient churches in Jerusalem
                also resemble this architectural design. During the Mughal period, this architectural style was adopted
                in places of worship as well. The original flame-shaped tower design was slightly modified into a
                dome-like structure, a style that continues to be followed even today. The central Rajagopuram has also
                been constructed to symbolise the mighty works of Jesus Christ. It has a diameter of 20 feet and a
                height of 25 feet. A globe symbolising the Kingdom of God in this world is placed at the top of the
                tower, with a seven-foot-tall Holy Cross erected above it. Including the main Rajagopuram, the church
                has a total of five towers. Three towers are designed in the shape of flames, while the other two follow
                the Inner Gothic style. These towers are painted in golden colours, giving them a majestic and royal
                appearance that captivates everyone who sees them. A church bell is installed in this tower. A lightning
                conductor is also installed at its top.</p>
            <div class="read-more">
                <a href="new_church.html" data-i18n="about.readMore">Read More</a>
            </div>
        </div>
        <div class="img4">
            <img src="images/church3.jpg" alt="The new church" data-i18n-alt="alt.newChurch">
            <img src="images/church3.jpg" alt="The new church" data-i18n-alt="alt.newChurch">
        </div>
    </div>
    <div class="about5">
        <h1 data-i18n="about.heading4">Our Branch Parish</h1>
        <div class="img5">
            <img src="images/church2.jpg" alt="Branch church" data-i18n-alt="alt.branch">
        </div>
        <div class="pic5">
            <p data-i18n="about.body4">St. Joseph is honoured by the Church as our patron and as the father and guardian
                of families. As the foster father of Jesus Christ, he lived a life full of love and sacrifice. His life
                of humility, honesty and hard work stands as a model for everyone. Obedient to the will of God, he
                lovingly protected and guided the Holy Family. We pray that St. Joseph, our patron, will always protect
                our families and our parish community with his grace. Through his intercession, may God grant us the
                grace to remain steadfast in faith, peace and love of God. We pray that the fatherly love and protection
                of St. Joseph may abide in our homes forever. By his blessing, may the people of our parish grow and
                flourish in unity and devotion. May the life of St. Joseph shine in our hearts forever as a light of
                simplicity, peace and dedication. Through his intercession, may our young people grow in good deeds and
                receive the grace to walk firmly in the way of God.</p>
        </div>
    </div>

<?php foreach ($blocks as $b): $sec = $b['section']; if (!$b['items']) { continue; }
    // {count} in the introduction is replaced by the number of published entries, so the sentence never goes out of date
    $introEn = str_replace('{count}', (string) count($b['items']), $sec['intro_en']);
    $introTa = str_replace('{count}', (string) count($b['items']), $sec['intro_ta']); ?>
    <div class="priest_history">
        <h1 data-en="<?= e($sec['heading_en']) ?>" data-ta="<?= e($sec['heading_ta']) ?>"><?= e($sec['heading_en']) ?></h1>
        <p data-en="<?= e($introEn) ?>" data-ta="<?= e($introTa) ?>"><?= e($introEn) ?></p>
        <div class="priest_details">
<?php foreach ($b['items'] as $it): $alt = $it['alt_en'] !== '' ? $it['alt_en'] : $it['name_en']; ?>
            <div class="priest_card">
                <img src="<?= e(about_photo_url($it)) ?>" alt="<?= e($alt) ?>" data-alt-en="<?= e($alt) ?>" data-alt-ta="<?= e($it['alt_ta']) ?>">
                <p class="name" data-en="<?= e($it['name_en']) ?>" data-ta="<?= e($it['name_ta']) ?>"><?= e($it['name_en']) ?></p>
<?php if ($b['cfg']['dates']): ?>
                <p class="timeline"><?= e(about_date($it['start_date'])) ?> - <?php if ($it['end_date']): ?><?= e(about_date($it['end_date'])) ?><?php else: ?><span data-en="<?= e($sec['present_label_en']) ?>" data-ta="<?= e($sec['present_label_ta']) ?>"><?= e($sec['present_label_en']) ?></span><?php endif; ?></p>
<?php endif; ?>
            </div>
<?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>

    <div class="info-section">
        <div class="info-box">
            <h2>200+</h2>
            <p data-i18n="about.stat.families">Families</p>
        </div>
        <div class="info-box">
            <h2 data-i18n="about.stat.aboutLabel">About</h2>
            <p data-i18n="about.stat.years">70 Years</p>
        </div>
        <div class="info-box">
            <h2>365</h2>
            <p data-i18n="about.stat.daysLabel">Days opened</p>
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