// public/js/cookies.js (version 8) : bandeau de consentement aux cookies.
// Fichier séparé (et non <script> dans la page) : autorisé par la politique de sécurité (CSP).
(function () {
    var NOM = "gs_cookies";
    var DUREE = 182 * 24 * 3600; // 6 mois, en secondes

    function lire() {
        var m = document.cookie.match(/(?:^|;\s*)gs_cookies=(accepte|refuse)/);
        return m ? m[1] : null;
    }

    function enregistrer(choix) {
        var securise = location.protocol === "https:" ? "; Secure" : "";
        document.cookie = NOM + "=" + choix + "; Max-Age=" + DUREE + "; Path=/; SameSite=Lax" + securise;
        document.documentElement.dataset.cookies = choix;
    }

    function demarrer() {
        var bandeau = document.getElementById("bandeau-cookies");
        // Lien « Gérer mes cookies » (page de confidentialité) : rouvre le bandeau pour changer d'avis
        document.querySelectorAll("[data-cookies-gerer]").forEach(function (lien) {
            lien.addEventListener("click", function (ev) {
                ev.preventDefault();
                if (bandeau) { bandeau.classList.remove("d-none"); }
            });
        });
        var choix = lire();
        if (choix) {
            document.documentElement.dataset.cookies = choix;
        }
        if (!bandeau) {
            return;
        }
        if (!choix) {
            bandeau.classList.remove("d-none");
        }
        bandeau.querySelectorAll("[data-cookies]").forEach(function (bouton) {
            bouton.addEventListener("click", function () {
                enregistrer(bouton.dataset.cookies);
                bandeau.classList.add("d-none");
            });
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", demarrer);
    } else {
        demarrer();
    }
})();
