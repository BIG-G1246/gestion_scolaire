<?php
/**
 * Conditions générales d'utilisation (V8), page publique : index.php?action=conditions
 * À relire par l'établissement (et idéalement un juriste) avant la mise en ligne.
 */
$seo = [
    "titre"       => "Conditions générales d'utilisation | " . nom_site(),
    "description" => "Règles d'utilisation de l'application de gestion scolaire de " . nom_site() . " : comptes, portail des résultats, responsabilités et droit applicable.",
    "action"      => "conditions",
    "indexer"     => true,
];
$titre_page = "Conditions générales d'utilisation";
$mise_a_jour = "18 décembre 2026";
$ecole = e(nom_site());
$contact = CONTACT_EMAIL !== ""
    ? '<a href="mailto:' . e(CONTACT_EMAIL) . '">' . e(CONTACT_EMAIL) . '</a>'
    : "le secrétariat de l'établissement";
ob_start();
?>
<nav class="sommaire small mb-4 p-3 rounded-3" style="background:#e8f0fd;">
    <strong>Sommaire :</strong>
    <a href="#objet">1. Objet</a> ·
    <a href="#acces">2. Accès</a> ·
    <a href="#comptes">3. Comptes</a> ·
    <a href="#portail">4. Résultats en ligne</a> ·
    <a href="#engagements">5. Engagements</a> ·
    <a href="#responsabilite">6. Responsabilité</a> ·
    <a href="#propriete">7. Propriété</a> ·
    <a href="#donnees">8. Données</a> ·
    <a href="#droit">9. Droit applicable</a>
</nav>

<h2 id="objet">1. Objet</h2>
<p>Les présentes conditions générales d'utilisation (CGU) fixent les règles d'utilisation de l'application
de gestion scolaire de <strong><?= $ecole ?></strong><?= VILLE_ECOLE !== "" ? " (" . e(VILLE_ECOLE) . ")" : "" ?> :
inscriptions, notes, bulletins, emplois du temps, paiements et consultation des résultats en ligne.
Utiliser l'application vaut acceptation de ces conditions.</p>

<h2 id="acces">2. Accès au service</h2>
<p>La page d'accueil, les présentes conditions et la politique de confidentialité sont accessibles à tous.
Les espaces de la direction, du secrétariat et des élèves sont réservés aux personnes disposant d'un compte
créé par l'établissement. L'établissement s'efforce de garder le service disponible en permanence, mais
peut l'interrompre pour maintenance, mise à jour ou en cas de panne de l'hébergeur ou du réseau.</p>

<h2 id="comptes">3. Comptes et mots de passe</h2>
<ul>
    <li>Chaque compte est <strong>personnel</strong> : il ne doit pas être prêté ni partagé ;</li>
    <li>À la première connexion, l'utilisateur choisit son propre mot de passe et le garde secret ;</li>
    <li>Après plusieurs essais ratés, le compte est bloqué temporairement pour le protéger ;</li>
    <li>Toute perte ou utilisation suspecte d'un compte doit être signalée sans attendre à <?= $contact ?> ;</li>
    <li>Les actions faites avec un compte sont enregistrées dans le journal de l'établissement.</li>
</ul>

<h2 id="portail">4. Consultation des résultats en ligne</h2>
<p>Les résultats publiés par la direction peuvent être consultés avec le <strong>matricule</strong> de l'élève
et son <strong>code d'accès</strong> personnel, remis par l'établissement. Ces informations sont confidentielles :
seuls l'élève, ses parents ou son tuteur peuvent les utiliser. Les résultats affichés en ligne sont donnés
à titre d'information ; seul le bulletin signé et cacheté par l'établissement fait foi.</p>

<h2 id="engagements">5. Engagements des utilisateurs</h2>
<p>Il est interdit :</p>
<ul>
    <li>d'essayer d'accéder aux données d'un autre élève ou à un espace qui n'est pas le sien ;</li>
    <li>de modifier, falsifier ou diffuser des notes, bulletins ou documents de l'établissement ;</li>
    <li>de perturber le fonctionnement du site (attaques, envois automatiques massifs, virus) ;</li>
    <li>de saisir des informations fausses ou appartenant à une autre personne.</li>
</ul>
<p>Tout manquement peut entraîner la suspension du compte, sans préjudice des sanctions disciplinaires
de l'établissement et des poursuites prévues par la loi.</p>

<h2 id="responsabilite">6. Responsabilité</h2>
<p>L'établissement est responsable de l'exactitude des informations qu'il publie et corrige toute erreur
qui lui est signalée. Il ne peut être tenu responsable d'un mauvais usage d'un compte dont le mot de passe
a été communiqué à un tiers, ni d'une interruption due à l'opérateur Internet ou à l'hébergeur.</p>

<h2 id="propriete">7. Propriété intellectuelle</h2>
<p>L'application, sa présentation, ses textes et son logo sont protégés. Les bulletins, relevés et documents
produits restent la propriété de l'établissement et ne peuvent être reproduits que pour un usage personnel
(dossier d'inscription, démarches administratives).</p>

<h2 id="donnees">8. Données personnelles et cookies</h2>
<p>Le traitement des données personnelles et l'usage des cookies sont décrits dans la
<a href="<?= BASE_URL ?>/index.php?action=confidentialite">politique de confidentialité</a>.</p>

<h2 id="droit">9. Droit applicable et litiges</h2>
<p>Les présentes conditions sont soumises au droit de la République du Congo. En cas de désaccord, une
solution amiable est d'abord recherchée avec la direction de l'établissement ; à défaut, les juridictions
compétentes de la République du Congo seront saisies.</p>
<p>L'établissement peut modifier ces conditions ; la date de dernière mise à jour figure en haut de la page.
Contact : <?= $contact ?>.</p>
<?php
$contenu = ob_get_clean();
require __DIR__ . "/_gabarit.php";
