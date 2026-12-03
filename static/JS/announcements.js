/*
 * Announcements page (browser side only).
 * The announcement list itself now comes from the database through announcement.php, and PHP already
 * hides expired and draft items. This file only does things the browser must do:
 *   - show the title/description/category in the language chosen with the English | Tamil switcher
 *   - format the dates for that language
 *   - filter the cards by category and update the "N announcement(s)" count
 * Language comes from the shared switcher (i18n.js); fall back to English.
 */

function currentLanguage() {
    return (window.ChurchI18n && window.ChurchI18n.lang) || "en";
}

function tr(key, params) {
    return window.ChurchI18n ? window.ChurchI18n.t(key, params) : key;
}

function formatDate(dateString) {
    if (!dateString) return "";

    const parts = dateString.split("-").map(Number);
    const date = new Date(parts[0], parts[1] - 1, parts[2]);

    return new Intl.DateTimeFormat(
        currentLanguage() === "ta" ? "ta-IN" : "en-IN",
        { day: "numeric", month: "short", year: "numeric" }
    ).format(date);
}

// Text fields carry both languages: data-en="..." data-ta="...". An empty Tamil text falls back to English.
function applyLanguage() {
    const lang = currentLanguage();

    document.querySelectorAll("[data-en]").forEach(el => {
        const ta = el.getAttribute("data-ta");
        el.textContent = (lang === "ta" && ta) ? ta : el.getAttribute("data-en");
    });

    document.querySelectorAll(".notice-date[data-date]").forEach(el => {
        el.textContent = formatDate(el.getAttribute("data-date"));
    });
}

function applyFilter() {
    const filter = document.getElementById("categoryFilter");
    const count = document.getElementById("noticeCount");
    const empty = document.getElementById("emptyMessage");
    if (!filter || !count || !empty) return;

    let shown = 0;
    document.querySelectorAll("#announcementList .notice-card").forEach(card => {
        const match = filter.value === "all" || card.getAttribute("data-category") === filter.value;
        card.hidden = !match;
        if (match) shown++;
    });

    count.textContent = tr("ann.count", { n: shown });
    empty.hidden = shown > 0;
}

function refresh() {
    applyLanguage();
    applyFilter();
}

const categoryFilter = document.getElementById("categoryFilter");
if (categoryFilter) categoryFilter.addEventListener("change", applyFilter);

// Run when the language is switched (and once on first load).
document.addEventListener("church:languagechange", refresh);
refresh();
