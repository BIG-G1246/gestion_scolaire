# Mise à jour 4 : validations, rapports, demandes de bulletin, notifications, toutes les classes

## 1. Ce qui est nouveau

| Qui | Nouveauté | Page (menu) |
|---|---|---|
| Secrétaire | Un étudiant qu'elle inscrit est **en attente** : il n'apparaît dans aucune liste tant que le directeur ne l'a pas validé. Si le directeur refuse, elle voit le motif, corrige la fiche, et l'inscription repart chez le directeur. | ✅ Inscriptions en attente |
| Directeur | Valide ou refuse (avec motif) chaque inscription. Quand c'est le directeur qui inscrit, l'étudiant est validé directement. | ✅ Inscriptions à valider |
| Secrétaire | Écrit un **rapport** : ce qui marche, ce qui ne marche pas, propositions. | 📋 Rapports au directeur |
| Directeur | Lit le rapport, le **valide** ou le **décline** avec un commentaire. Un rapport décliné revient à la secrétaire, qui le corrige et le renvoie. | 📋 Rapports reçus |
| Étudiant | Ne voit plus son bulletin directement : il **demande** le bulletin d'un trimestre. | 📄 Mes bulletins |
| Directeur | Voit chaque demande avec le **paiement du mois** (pris dans la caisse) : bordure verte si payé, rouge sinon. Il valide ou décline. | 📄 Demandes de bulletin |
| Étudiant | **Notifications** : ses 3 prochains cours, ses compositions des 7 prochains jours, et les décisions de la direction. | 🔔 Notifications + encadré « Rappels » |
| Tous | Pastilles rouges dans le menu (nombre de choses à traiter), cloche 🔔 sur téléphone, cartes « À traiter » sur le tableau de bord. | — |
| Tous | **29 classes** : collège 6e à 3e (A, B, C), lycée Seconde, Première, Terminale (séries A, C, D, avec C2 et D2), université L1 à L3 (A, B). Page Classes rangée par cycle, avec un filtre. | 🏫 Classes |

## 2. Récupérer le code sur ton PC

1. Sur GitHub, ouvre la Pull Request « Validations, rapports, demandes de bulletin… », vérifie, puis clique **Merge pull request** puis **Confirm merge**.
2. Sur la page d'accueil du dépôt : bouton vert **Code** puis **Download ZIP**.
3. Décompresse le ZIP. Copie **tout le contenu** du dossier `gestion_scolaire-main` dans `C:\xampp\htdocs\gestion_scolaire` et accepte de **remplacer** les fichiers.
   - Ne supprime pas ton dossier `public\uploads` (les photos) : la copie ne l'efface pas.
   - Si tu avais changé `config\config.php` (mot de passe MySQL), refais ce changement.

## 3. Mettre à jour la base (une seule fois)

Le fichier `sql\migration_validations.sql` ajoute les colonnes, les tables et les classes **sans rien effacer**. Il peut être relancé sans danger.

**Avec phpMyAdmin** : http://localhost/phpmyadmin, clique sur la base `gestion_scolaire` à gauche, onglet **Importer**, **Choisir un fichier** : `C:\xampp\htdocs\gestion_scolaire\sql\migration_validations.sql`, puis **Importer** en bas. Message vert attendu.

**Avec le terminal** (bouton Shell de XAMPP) :
```
cd C:\xampp\htdocs\gestion_scolaire
mysql -u root --default-character-set=utf8mb4 < sql\migration_validations.sql
```

Tes étudiants déjà inscrits restent visibles (ils sont considérés comme validés).

## 4. Tests à faire

1. Secrétaire : inscris un étudiant. Message « apparaîtra dans la liste dès que le directeur l'aura validé » ; il n'est pas dans la liste.
2. Directeur : pastille rouge sur « Inscriptions à valider ». Refuse sans motif (refusé : motif obligatoire), puis avec motif.
3. Secrétaire : 🔔 Notifications montre le refus. « Corriger et renvoyer » : l'inscription repart en attente.
4. Directeur : valide. L'étudiant apparaît dans la liste et dans sa classe.
5. Secrétaire : écris un rapport. Directeur : décline avec un commentaire. Secrétaire : corrige et renvoie. Directeur : valide.
6. Étudiant : « Mes bulletins », demande le trimestre 1. L'adresse `index.php?action=mon_bulletin&t=1` tapée à la main ne donne pas le bulletin.
7. Directeur : « Demandes de bulletin ». Sans paiement ce mois : carte rouge, décline. Ajoute un paiement dans la Caisse avec le matricule de l'étudiant, l'étudiant redemande, la carte est verte, valide.
8. Étudiant : notification « validée », bouton « Voir et imprimer ».
9. Étudiant d'une classe qui a des cours : l'encadré « Rappels » montre les prochains cours et les compositions des 7 prochains jours.

## 5. Erreurs probables

| Message | Cause | Solution |
|---|---|---|
| `Unknown column 'statut'` ou `Table 'gestion_scolaire.rapports' doesn't exist` | La migration n'a pas été importée | Étape 3 |
| `#1064` à la première ligne de l'import | Fichier SQL réenregistré avec BOM | Reprends le fichier d'origine du ZIP |
| `Class "RapportModel" not found` | `public\index.php` pas remplacé | Recopie les fichiers (étape 2) |
| Un étudiant ne peut plus se connecter | Son inscription n'est pas validée | Le directeur le valide |
| « Le bulletin n'est pas encore accordé » | Normal : il faut une demande validée | Étapes 6 et 7 des tests |

## 6. Comment ça marche (pour la soutenance)

- **Statut** : une colonne `ENUM('en_attente','valide','refuse')` dans `etudiants`. Toutes les listes ajoutent `WHERE statut = 'valide'`. C'est une **machine à états** : chaque décision fait passer d'un état à l'autre.
- **Notifications enregistrées** : table `notifications` (un message, un lien, `lue` 0 ou 1). On écrit une ligne à chaque décision du directeur ; ouvrir la page les marque lues.
- **Rappels calculés** : les prochains cours et compositions ne sont pas stockés. `NotificationModel::rappelsEtudiant()` les déduit de l'emploi du temps à chaque visite. Pas besoin de tâche planifiée (cron), donc ça marche sous XAMPP.
- **Paiement du mois** : une sous-requête `SUM(montant)` sur `mouvements` pour l'étudiant, limitée au mois de la demande (`DATE_FORMAT(date, '%Y-%m')`).
- **Sécurité** : chaque action est contrôlée dans le contrôleur (`exiger_admin()` pour décider, une secrétaire ne voit que *ses* rapports, l'étudiant ne voit que *ses* demandes car l'id vient de la session). Toutes les décisions sont en POST avec jeton CSRF et sont écrites dans le journal.
- **Deux boutons, un formulaire** : `<button name="decision" value="valider">` et `value="refuser"` : PHP reçoit la valeur du bouton cliqué dans `$_POST["decision"]`.
