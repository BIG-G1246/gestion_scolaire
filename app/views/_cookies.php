<?php
/**
 * Bandeau de consentement aux cookies (V8), inclus en bas de chaque page.
 * Caché au départ : public/js/cookies.js l'affiche seulement si le visiteur n'a pas encore choisi.
 * Le choix est gardé 6 mois dans le cookie « gs_cookies » (valeur : accepte ou refuse).
 * Aujourd'hui le site n'utilise QUE des cookies nécessaires (session de connexion, sécurité) :
 * ils ne demandent pas de consentement, mais la loi impose d'en informer le visiteur.
 * Si un jour vous ajoutez une mesure d'audience (Google Analytics...), chargez-la seulement
 * quand document.documentElement.dataset.cookies === "accepte".
 */
?>
<div id="bandeau-cookies" class="d-none position-fixed bottom-0 start-0 end-0 p-3" style="z-index: 1080;"
     role="dialog" aria-live="polite" aria-label="Information sur les cookies">
    <div class="container" style="max-width: 960px;">
        <div class="bg-white border shadow-lg rounded-3 p-3 p-md-4 d-md-flex align-items-center gap-4">
            <div class="flex-grow-1 small mb-3 mb-md-0" style="color:#1d2433;">
                <strong style="color:#0b3d91;">🍪 Cookies</strong><br>
                Ce site utilise uniquement des cookies <strong>nécessaires</strong> à son fonctionnement
                (connexion à votre espace, sécurité). Aucun cookie publicitaire, aucun pistage.
                <a href="<?= BASE_URL ?>/index.php?action=confidentialite#cookies">En savoir plus</a>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-cookies="refuse">Refuser</button>
                <button type="button" class="btn btn-primary btn-sm px-3" data-cookies="accepte" style="background:#0b3d91;border-color:#0b3d91;">Accepter</button>
            </div>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>/js/cookies.js?v=<?= VERSION_APPLICATION ?>"></script>
