/*
 * Gallery page (browser side only).
 * PHP now builds the categories and photos from the database. This file only shows the
 * category names, descriptions, captions and alt texts in the language chosen with the
 * English | Tamil switcher (i18n.js). An empty Tamil text falls back to English.
 * The enlarge-photo popup (openImage/closeImage) is unchanged and lives in script.js.
 */
function galleryLanguage() {
    return (window.ChurchI18n && window.ChurchI18n.lang) || "en";
}

function applyGalleryLanguage() {
    const ta = galleryLanguage() === "ta";

    document.querySelectorAll(".gallery-section [data-en]").forEach(el => {
        const t = el.getAttribute("data-ta");
        el.textContent = (ta && t) ? t : el.getAttribute("data-en");
    });

    document.querySelectorAll(".photo-grid img").forEach(img => {
        const alt = img.getAttribute("data-alt-ta");
        const cap = img.getAttribute("data-cap-ta");
        img.alt = (ta && alt) ? alt : (img.getAttribute("data-alt-en") || "");
        img.title = (ta && cap) ? cap : (img.getAttribute("data-cap-en") || "");
    });
}

document.addEventListener("church:languagechange", applyGalleryLanguage);
document.addEventListener("DOMContentLoaded", applyGalleryLanguage);
