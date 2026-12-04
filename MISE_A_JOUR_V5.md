# Mise à jour 5 : système congolais, version Finale et version Premium

## 1. Ce qui est nouveau

### Adapté au Congo-Brazzaville

| Sujet | Ce qui change | Où le voir |
|---|---|---|
| **Coefficients réels** | Chaque classe a son **programme** : ses matières, leur coefficient et leurs heures par semaine. Pas de philosophie au collège. Au lycée, la **série** change tout : Maths coef 5 en Terminale C, 4 en Terminale D, 2 en Terminale A ; SVT coef 5 en D ; Philosophie coef 5 en A, 2 en C et D. | 🏫 Classes > ouvrir une classe |
| **Frais en FCFA** | Inscription + mensualités par classe. Collège : 25 000 + 15 000/mois (6e) jusqu'à 30 000 + 20 000/mois (3e). Lycée : 35 000 + 22 500/mois (Seconde) jusqu'à 40 000 + 30 000/mois (Terminale). Université privée : 100 000 d'inscription + 45 000 à 75 000/mois selon la filière (10 mois). | Page de la classe, espace étudiant, demandes de bulletin |
| **Université** | 7 filières de L1 à L3 : Génie logiciel, Développement Full stack, Réseaux et télécommunications, Maintenance industrielle, Biologie, Économie, Sciences juridiques. Chaque semestre = 5 UE pour 30 crédits (système LMD). L2 affiche « Semestre 3 et 4 », L3 « Semestre 5 et 6 ». | Classes > Université |
| **Semestres et sessions** | À l'université on ne parle plus de trimestres ni de compositions : **semestres**, **session normale** puis **session de rattrapage**. La meilleure note est retenue. Semestre validé si moyenne ≥ 10 (compensation), sinon crédits acquis UE par UE. | Saisie des notes, relevé de notes, 📝 Compositions |
| **Emplois du temps** | Les **44 classes** ont leur emploi du temps : 23 à 28 h par semaine au collège et au lycée (7h30-12h45, après-midi 15h-18h), blocs de 2 h à l'université (8h-18h15), un emploi du temps par semestre. Aucun enseignant ni salle (labo informatique, atelier, labo de biologie) n'est pris deux fois à la même heure. | 🗓️ Emploi du temps |
| **Compositions** | Compositions du 1er trimestre (14-17 décembre 2026) et du 2e (mars 2027) pour toutes les classes ; sessions de janvier, février, juin et juillet 2027 à l'université. Filtre par classe. | 📝 Compositions |
| **Les anciennes classes L1 A, L1 B…** | Elles deviennent « L1 Génie logiciel », « L1 Économie », etc. Leurs étudiants suivent. | — |

### Version Finale (toutes les fonctions d'une vraie école)

| Fonction | Détail |
|---|---|
| Bulletin complet | En-tête « République du Congo, Unité * Travail * Progrès », appréciation par matière, rang, mention, **moyenne annuelle**, **décision du conseil de classe** (tableau d'honneur, encouragements, avertissement, blâme ; au 3e trimestre : admis ou redouble), signatures. |
| Portail public des résultats | Page sans connexion : le parent tape le matricule et voit moyenne, rang, mention, décision, **seulement pour les périodes publiées**. Protégé : 10 recherches au plus par 10 minutes. Bouton sur la page de connexion. |
| 📢 Publier les résultats | Le directeur publie ou retire chaque trimestre / semestre, par cycle. |
| Programmes modifiables | Le directeur change les coefficients, les heures et les frais d'une classe depuis sa page. |
| Page 500 | Une erreur imprévue affiche une page propre (plus de message technique à l'écran). |

### Version Premium (en plus de la Finale)

| Fonction | Détail |
|---|---|
| ⬇️ PDF direct | Le bouton « Télécharger le PDF » crée un vrai fichier PDF du bulletin (plus besoin de passer par l'impression). |
| 🔒 Code anti-fraude | Chaque bulletin porte un code (ex. `E9776-03063`). Sur le portail public, on tape matricule + code : « Bulletin authentique » ou « Code invalide » si quelqu'un a modifié la moyenne. |
| 📲 Prévenir le parent | Sur le bulletin, un bouton ouvre **WhatsApp** avec le message prêt (moyenne, rang, décision) vers le numéro du parent. La fiche étudiant a maintenant « Parent ou tuteur » (nom, téléphone, e-mail). |
| 📈 Statistiques avancées | Graphiques : réussite et moyenne par classe, répartition des mentions, **recouvrement des frais** (attendu / encaissé, élèves en retard), caisse par mois, filles / garçons, top 10 et élèves à suivre. |

### Choisir l'édition (démo, finale, premium)

Dans `config\config.php`, une seule ligne :
```php
define("EDITION", "premium");   // ou "finale" ou "demo"
```
- **demo** : pour présenter. Filigrane « DÉMO » sur les bulletins, 30 étudiants au maximum, pas de portail ni de statistiques.
- **finale** : l'école complète.
- **premium** : tout.

C'est ce qui te permet de **vendre** l'application en plusieurs prix : tu installes la même application, seule cette ligne change. Pense aussi à changer `CLE_SECRETE` et `NOM_ECOLE` pour chaque école cliente.

## 2. Récupérer le code sur ton PC

1. Sur GitHub, ouvre la Pull Request « Version 5 : système congolais… », vérifie, puis clique **Merge pull request** puis **Confirm merge**.
2. Sur la page d'accueil du dépôt : bouton vert **Code** puis **Download ZIP**.
3. Décompresse le ZIP. Copie **tout le contenu** du dossier `gestion_scolaire-main` dans `C:\xampp\htdocs\gestion_scolaire` et accepte de **remplacer** les fichiers.
   - Ton dossier `public\uploads` (les photos) n'est pas effacé.
   - Si tu avais changé `config\config.php` (mot de passe MySQL), refais ce changement : le fichier a de nouvelles lignes (EDITION, CLE_SECRETE, NOM_ECOLE).

## 3. Mettre à jour la base (une seule fois)

Ta base est en version 4. Le fichier `sql\migration_v5_congo.sql` ajoute tout **sans effacer** tes étudiants, tes notes ni ta caisse.

⚠️ Il **remplace** les emplois du temps et les compositions des 44 classes. Si tu avais ajouté des cours à la main, ils seront remplacés.

**Avec phpMyAdmin** : http://localhost/phpmyadmin, clique sur la base `gestion_scolaire` à gauche, onglet **Importer**, **Choisir un fichier** : `C:\xampp\htdocs\gestion_scolaire\sql\migration_v5_congo.sql`, puis **Importer** en bas. Message vert attendu (le fichier est gros : attends la fin).

**Avec le terminal** (bouton Shell de XAMPP) :
```
cd C:\xampp\htdocs\gestion_scolaire
mysql -u root --default-character-set=utf8mb4 < sql\migration_v5_congo.sql
```

Base toute neuve ? Importe dans l'ordre : `gestion_scolaire.sql`, `jeu_essai.sql`, `migration_validations.sql`, `migration_v5_congo.sql`.

**Élèves de démonstration ajoutés** (sans mot de passe depuis la version 7 : le directeur leur donne un accès depuis la page « Accès ») :
- université : `U2026001` (L1 Génie logiciel) à `U2026013` ;
- lycée : `E2026011` à `E2026016` (Terminale C, Première A, Seconde C) ;

## 4. Tests à faire

1. **Directeur** > 🏫 Classes > ouvre « Terminale C » puis « Terminale A » : compare les coefficients (Maths 5 contre 2, Philosophie 2 contre 5). Ouvre « 6e A » : pas de philosophie.
2. Ouvre « L1 Génie logiciel » : UE, crédits, semestre 1 et semestre 2, frais 100 000 + 10 × 65 000 FCFA.
3. 🗓️ Emploi du temps > choisis plusieurs classes ; pour une classe de licence, change de semestre.
4. Étudiants > U2026003 > Notes : il y a une colonne **Rattrapage**. Mets 8 en session normale et 12 en rattrapage : le relevé retient 12.
5. Ouvre un bulletin de lycée : appréciations, décision du conseil, moyenne annuelle, bouton **Télécharger le PDF**, code de vérification en bas.
6. Clique **📲 Prévenir le parent** : WhatsApp s'ouvre avec le message.
7. 📢 Publier les résultats : le 1er trimestre / semestre est déjà publié. Déconnecte-toi, clique « Consulter les résultats », tape `U2026001` et son code d'accès (affiché sur sa fiche depuis la version 7), puis teste le code de vérification copié du bulletin.
8. 📈 Statistiques avancées : regarde les graphiques et le recouvrement des frais.
9. Donne un accès à `U2026001` (page « Accès », en directeur), puis connecte-toi avec ce matricule : « Semestre 1 », « Session normale », frais payés et reste à payer.
10. Dans le fichier `.env`, mets `EDITION=demo` puis recharge un bulletin : filigrane DÉMO, plus de PDF ni de statistiques. Remets `EDITION=premium`.

## 5. Les nouvelles technologies, expliquées

**La table `programme` (base de données)**. Avant, une matière avait UN coefficient pour toute l'école. Maintenant, la table `programme` relie une **classe** et une **matière** avec leur coefficient : (Terminale C, Mathématiques, 5), (Terminale A, Mathématiques, 2). C'est une relation « plusieurs à plusieurs » : une classe a plusieurs matières, une matière est dans plusieurs classes. La contrainte `UNIQUE (classe_id, matiere_id)` empêche de mettre deux fois la même matière dans une classe.

**Une vue SQL (`v_notes`)**. Une vue est une requête `SELECT` enregistrée dans la base, que l'on interroge comme une table : `SELECT * FROM v_notes`. La nôtre donne, pour chaque note, le **bon coefficient** (celui de la classe de l'élève) et la **note retenue** (`GREATEST(normale, rattrapage)` = la plus grande). Ainsi les moyennes, les rangs et les statistiques utilisent tous la même règle, écrite à un seul endroit.

**Les tables temporaires (`CREATE TEMPORARY TABLE`)**. Dans le fichier de migration, on remplit d'abord une table provisoire avec des noms lisibles (« Terminale C », « Mathématiques »), puis un seul `INSERT … SELECT … JOIN` retrouve les vrais `id`. La table disparaît toute seule à la fin de l'import.

**Le générateur `bin\generer_migration_v5.php`**. Écrire 722 cours à la main est impossible sans erreur. Ce script PHP décrit les programmes dans des tableaux, puis **place chaque cours** dans la semaine : pour chaque créneau, il vérifie que la classe, l'enseignant et la salle sont libres (un tableau `$occupe` retient ce qui est pris). Tu n'as pas besoin de le lancer ; il sert si tu veux changer un programme et tout régénérer : `C:\xampp\php\php.exe bin\generer_migration_v5.php`.

**html2pdf.js (Premium)**. Une bibliothèque JavaScript (fichier `public\js\html2pdf.bundle.min.js`, déjà dans le projet, pas besoin d'Internet). Elle « photographie » le bloc du bulletin (avec html2canvas) et le met dans un fichier PDF (avec jsPDF), directement dans le navigateur. Le serveur PHP ne fait rien de plus.

**Chart.js (Premium)**. Une bibliothèque JavaScript qui dessine des graphiques dans une balise `<canvas>`. Le PHP calcule les chiffres, puis `json_encode()` les écrit au format JavaScript dans la page : `data: [80, 45, 100]`. Chart.js fait le dessin. Fichier : `public\js\chart.umd.min.js`.

**Le code de vérification (HMAC)**. `hash_hmac("sha256", matricule|période|moyenne, CLE_SECRETE)` calcule une « empreinte » de 64 caractères ; on en garde 10. Sans la clé secrète, personne ne peut fabriquer le bon code. Si quelqu'un change la moyenne sur un bulletin imprimé, le portail recalcule le code avec la vraie moyenne et répond « Code invalide ». `hash_equals()` compare les deux codes sans laisser deviner les caractères.

**Le lien WhatsApp (`wa.me`)**. `https://wa.me/242061234567?text=Bonjour…` ouvre WhatsApp (téléphone ou WhatsApp Web) avec le message déjà écrit. 242 est l'indicatif du Congo. Pas d'API payante : c'est la secrétaire qui appuie sur « Envoyer ».

**Les éditions (`EDITION` et `fonction_disponible()`)**. Dans `app\helpers.php`, `fonction_disponible("pdf")` répond vrai ou faux selon l'édition. Les vues cachent les boutons, et `exiger_fonction()` bloque la page si quelqu'un tape l'adresse à la main : la sécurité n'est pas seulement dans l'affichage.

**La page 500 (`set_exception_handler`)**. Dans `public\index.php`, PHP appelle notre fonction quand une erreur n'est pas attrapée : elle écrit le détail dans le journal du serveur et affiche `app\views\500.php`. `display_errors` est passé à `0` : le visiteur ne voit plus les messages techniques. Pour déboguer sur ton PC, remets `"1"` temporairement.

## 6. Pour la soutenance

- Montre la différence **Terminale A / C / D** (coefficients), puis un **relevé de licence** avec rattrapage : c'est ce qui prouve que l'application colle au vrai système congolais.
- Montre le **code anti-fraude** sur le portail : c'est un argument de vente fort pour une école.
- Explique les **3 éditions** : la même application se vend à trois prix.
- Les montants et coefficients sont réalistes ; chaque école peut les ajuster dans la page de la classe.
