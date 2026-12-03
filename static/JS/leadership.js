/*
 * Leadership names (browser side only).
 * PHP prints each name in both languages: <span class="leader-name" data-en="..." data-ta="...">.
 * This shows the one matching the English | Tamil switcher (i18n.js). An empty Tamil name shows the English name.
 * The titles (Rev. Fr., Mr., Mrs.) are translated by i18n.js through data-i18n, as before.
 */
function applyLeaderNames() {
    const ta = window.ChurchI18n && window.ChurchI18n.lang === "ta";
    document.querySelectorAll(".leader-name[data-en]").forEach(el => {
        const t = el.getAttribute("data-ta");
        el.textContent = (ta && t) ? t : el.getAttribute("data-en");
    });
}
document.addEventListener("church:languagechange", applyLeaderNames);
document.addEventListener("DOMContentLoaded", applyLeaderNames);
