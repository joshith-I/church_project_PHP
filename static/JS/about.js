/*
 * About page (browser side only).
 * PHP builds the "Priests and Sisters from Our Parish" and "Priest History" sections from the database and
 * prints each text in both languages (data-en / data-ta). This file shows the one that matches the
 * English | Tamil switcher (i18n.js). An empty Tamil text falls back to the English text.
 */
function applyAboutLanguage() {
    const ta = window.ChurchI18n && window.ChurchI18n.lang === "ta";

    document.querySelectorAll(".priest_history [data-en]").forEach(el => {
        const t = el.getAttribute("data-ta");
        el.textContent = (ta && t) ? t : el.getAttribute("data-en");
    });

    document.querySelectorAll(".priest_history img[data-alt-en]").forEach(img => {
        const t = img.getAttribute("data-alt-ta");
        img.alt = (ta && t) ? t : img.getAttribute("data-alt-en");
    });
}

document.addEventListener("church:languagechange", applyAboutLanguage);
document.addEventListener("DOMContentLoaded", applyAboutLanguage);
