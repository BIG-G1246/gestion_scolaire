<?php
/**
 * Politique de confidentialité (V8), page publique : index.php?action=confidentialite
 * Décrit les données réellement enregistrées par l'application. À relire par l'établissement
 * (et idéalement un juriste) avant la mise en ligne : nom, adresse et contact sont pris dans le .env.
 */
$seo = [
    "titre"       => "Politique de confidentialité | " . nom_site(),
    "description" => "Quelles données personnelles " . nom_site() . " enregistre (élèves, parents, personnel), pourquoi, combien de temps, et comment exercer vos droits.",
    "action"      => "confidentialite",
    "indexer"     => true,
];
$titre_page = "Politique de confidentialité";
$mise_a_jour = "18 décembre 2026";
$ecole = e(nom_site());
$contact = CONTACT_EMAIL !== ""
    ? '<a href="mailto:' . e(CONTACT_EMAIL) . '">' . e(CONTACT_EMAIL) . '</a>'
    : "le secrétariat de l'établissement";
ob_start();
?>
<nav class="sommaire small mb-4 p-3 rounded-3" style="background:#e8f0fd;">
    <strong>Sommaire :</strong>
    <a href="#responsable">1. Responsable</a> ·
    <a href="#donnees">2. Données</a> ·
    <a href="#finalites">3. Utilisation</a> ·
    <a href="#destinataires">4. Destinataires</a> ·
    <a href="#duree">5. Durée</a> ·
    <a href="#securite">6. Sécurité</a> ·
    <a href="#cookies">7. Cookies</a> ·
    <a href="#droits">8. Vos droits</a> ·
    <a href="#modifications">9. Modifications</a>
</nav>

<p>La présente politique explique comment <strong><?= $ecole ?></strong> collecte et protège les données
personnelles des élèves, des étudiants, de leurs parents et du personnel lorsqu'ils utilisent cette
application de gestion scolaire. Elle est établie conformément à la loi n° 29-2019 du 10 octobre 2019
portant protection des données à caractère personnel en République du Congo.</p>

<h2 id="responsable">1. Responsable du traitement</h2>
<p>Le responsable du traitement est <strong><?= $ecole ?></strong><?= VILLE_ECOLE !== "" ? ", " . e(VILLE_ECOLE) : "" ?>,
représenté par son directeur ou sa directrice. Pour toute question : <?= $contact ?>.</p>

<h2 id="donnees">2. Données que nous enregistrons</h2>
<h3>Élèves et étudiants</h3>
<ul>
    <li>Identité : nom, prénom, sexe, matricule, classe, photo d'identité (facultative) ;</li>
    <li>Coordonnées : téléphone et adresse e-mail (facultatifs) ;</li>
    <li>Scolarité : notes, moyennes, rangs, bulletins, emploi du temps, demandes de bulletin ;</li>
    <li>Paiements : frais d'inscription et de scolarité réglés (montants en FCFA, dates).</li>
</ul>
<h3>Parents ou tuteurs</h3>
<ul>
    <li>Nom, téléphone et adresse e-mail, pour être prévenus des résultats et des paiements.</li>
</ul>
<h3>Personnel (direction, secrétariat)</h3>
<ul>
    <li>Nom, identifiant de connexion, rôle, mot de passe (enregistré uniquement sous forme chiffrée,
        jamais en clair), réglage de la double authentification, signature et cachet scannés pour les bulletins.</li>
</ul>
<h3>Données techniques</h3>
<ul>
    <li>Adresse IP et date des connexions, des essais de connexion ratés et des recherches sur le portail
        des résultats (pour bloquer les attaques) ;</li>
    <li>Journal des actions importantes (qui a modifié une note, enregistré un paiement, etc.).</li>
</ul>
<p>Nous ne collectons <strong>aucune</strong> donnée à des fins publicitaires et ne revendons aucune donnée.</p>

<h2 id="finalites">3. Pourquoi nous utilisons ces données</h2>
<ul>
    <li>Gérer les inscriptions, les classes, les notes, les bulletins et les emplois du temps
        (mission d'enseignement de l'établissement) ;</li>
    <li>Suivre les paiements et la caisse de l'établissement (obligations comptables) ;</li>
    <li>Permettre aux élèves et aux parents de consulter les résultats en ligne avec le matricule et un code d'accès ;</li>
    <li>Prévenir les parents (par exemple un message WhatsApp lorsque les résultats sont publiés) ;</li>
    <li>Assurer la sécurité de l'application (connexion, blocage des attaques, traçabilité des modifications).</li>
</ul>

<h2 id="destinataires">4. Qui peut voir ces données</h2>
<ul>
    <li><strong>La direction</strong> : toutes les données de l'établissement ;</li>
    <li><strong>Le secrétariat</strong> : les données nécessaires à son travail (inscriptions, notes, classes) ;</li>
    <li><strong>Chaque élève ou étudiant</strong> : uniquement ses propres informations, notes et bulletins ;</li>
    <li><strong>Les parents</strong> : les résultats de leur enfant, avec le matricule et le code d'accès ;</li>
    <li><strong>L'hébergeur</strong> du site, qui stocke les données pour notre compte, sans droit de les utiliser.</li>
</ul>
<p>Aucune donnée n'est transmise à d'autres tiers, sauf obligation légale (demande d'une autorité).</p>

<h2 id="duree">5. Combien de temps nous les gardons</h2>
<ul>
    <li>Dossier scolaire (identité, notes, bulletins) : pendant la scolarité, puis le temps imposé par
        les règles d'archivage scolaire ;</li>
    <li>Données de paiement : le temps imposé par les obligations comptables ;</li>
    <li>Essais de connexion et de recherche : effacés automatiquement après 24 heures ;</li>
    <li>Comptes du personnel : supprimés au départ de la personne.</li>
</ul>

<h2 id="securite">6. Comment nous protégeons vos données</h2>
<ul>
    <li>Connexion chiffrée <strong>HTTPS</strong> obligatoire en ligne ;</li>
    <li>Mots de passe chiffrés, blocage après plusieurs essais ratés, double authentification possible ;</li>
    <li>Chaque compte ne voit que ce que son rôle autorise ;</li>
    <li>Portail des résultats protégé par un code d'accès personnel et une question de sécurité ;</li>
    <li>Photos et signatures stockées hors de la partie publique du site ;</li>
    <li>Historique des modifications de notes et journal des actions.</li>
</ul>

<h2 id="cookies">7. Cookies</h2>
<p>Un cookie est un petit fichier enregistré par votre navigateur. Ce site utilise <strong>uniquement</strong>
des cookies nécessaires à son fonctionnement :</p>
<div class="table-responsive">
    <table class="table table-sm table-bordered small">
        <thead class="table-light"><tr><th>Nom</th><th>Rôle</th><th>Durée</th></tr></thead>
        <tbody>
            <tr><td><code>GESTION_SCOLAIRE</code></td><td>Garder votre connexion ouverte et protéger les formulaires</td><td>Jusqu'à la fermeture du navigateur</td></tr>
            <tr><td><code>gs_cookies</code></td><td>Retenir votre choix dans le bandeau des cookies</td><td>6 mois</td></tr>
        </tbody>
    </table>
</div>
<p>Aucun cookie publicitaire, de réseau social ou de mesure d'audience n'est utilisé.
<a href="#" data-cookies-gerer>Gérer mes cookies</a></p>

<h2 id="droits">8. Vos droits</h2>
<p>Vous pouvez à tout moment demander à <strong>accéder</strong> à vos données, à les <strong>corriger</strong>,
à les <strong>effacer</strong> lorsque la loi le permet, ou vous <strong>opposer</strong> à leur utilisation
pour un motif légitime. Pour un élève mineur, ces droits sont exercés par ses parents ou son tuteur.</p>
<p>Écrivez à <?= $contact ?> en précisant votre nom et, pour un élève, son matricule. Nous répondons dans
un délai d'un mois. Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir l'autorité
congolaise chargée de la protection des données à caractère personnel.</p>

<h2 id="modifications">9. Modifications</h2>
<p>Cette politique peut évoluer (nouvelle fonction, changement de loi). La date de dernière mise à jour
est indiquée en haut de la page. Voir aussi nos <a href="<?= BASE_URL ?>/index.php?action=conditions">conditions générales d'utilisation</a>.</p>
<?php
$contenu = ob_get_clean();
require __DIR__ . "/_gabarit.php";
