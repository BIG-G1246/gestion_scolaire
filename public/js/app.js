// public/js/app.js  (version 7)
// Petits comportements communs à toutes les pages. Ils étaient écrits DANS le HTML
// (onclick="...", onsubmit="..."), ce que la politique de sécurité (CSP) interdit désormais :
// un attribut onclick ressemble trop à un script injecté par un pirate. On utilise donc des
// attributs data-* que ce fichier (autorisé, car servi par notre site) transforme en actions.
document.addEventListener("DOMContentLoaded", function () {
    // <form data-confirmer="Supprimer ce compte ?"> : demande confirmation avant l'envoi
    document.querySelectorAll("form[data-confirmer]").forEach(function (form) {
        form.addEventListener("submit", function (ev) {
            if (!window.confirm(form.dataset.confirmer)) {
                ev.preventDefault();
            }
        });
    });
    // <button data-imprimer> : ouvre la fenêtre d'impression
    document.querySelectorAll("[data-imprimer]").forEach(function (bouton) {
        bouton.addEventListener("click", function () { window.print(); });
    });
    // <select data-soumettre-auto> : envoie le formulaire dès qu'on change de choix
    document.querySelectorAll("[data-soumettre-auto]").forEach(function (liste) {
        liste.addEventListener("change", function () { liste.form.submit(); });
    });
});
