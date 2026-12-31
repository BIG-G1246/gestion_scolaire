# Version 11 : des mises à jour sans danger

Ce guide explique comment installer une nouvelle version dans une école **qui travaille déjà**, sans perdre un élève, une note ou un paiement.

## La règle d'or

**On copie les nouveaux fichiers PAR-DESSUS les anciens. On ne supprime jamais l'ancien dossier, et on ne vide jamais la base.**

Trois choses appartiennent à l'école et ne sont jamais dans le ZIP :

| À garder | Pourquoi |
|---|---|
| le fichier `.env` | mot de passe de la base et clé secrète des bulletins |
| le dossier `stockage/` | photos, signatures, sauvegardes |
| la base MySQL | toutes les données |

## Faire une mise à jour

### Avant
1. Connectez-vous comme directeur, menu **Sauvegardes** (à partir de la version 11), **Faire une sauvegarde maintenant**, puis **Base et photos (ZIP)**. Gardez le fichier sur une clé USB.
   *Pour passer de la version 10 ou moins à la 11, ce menu n'existe pas encore : exportez la base dans phpMyAdmin (onglet Exporter).*
2. Faites une copie du dossier du projet (elle contient `.env` et les photos).
3. Choisissez un moment calme, par exemple le soir.

### Sur XAMPP
1. Ouvrez le ZIP de la nouvelle version et copiez son contenu dans `C:\xampp\htdocs\gestion_scolaire`. Répondez **Remplacer les fichiers**.
2. Ouvrez `http://localhost/gestion_scolaire/public/`.

### En ligne (InfinityFree et autres)
1. Avec FileZilla, envoyez le contenu du ZIP dans `htdocs/`. Répondez **Écraser**.
2. Attendez que la file d'attente soit vide, puis regardez l'onglet **Transferts échoués** : il doit être vide.
3. Ouvrez le site.

### Terminer
- **Le site s'ouvre normalement** : c'est fini.
- **La page « Mise à jour en cours » s'affiche** : cliquez sur le lien du directeur, entrez votre identifiant et votre mot de passe, puis **Sauvegarder et mettre à jour**.
  - Sur XAMPP, laissez `root` et un mot de passe MySQL vide.
  - En ligne, laissez les deux cases MySQL vides.

## Ce que l'application fait toute seule

1. Elle vérifie que tous les fichiers sont bien arrivés. S'il en manque, elle donne leur nom et ne commence pas.
2. Elle met l'école en attente : personne n'écrit pendant le travail.
3. Elle copie toute la base dans `stockage/sauvegardes/`, puis relit la copie.
4. Elle ajoute les nouvelles tables et colonnes.
5. Elle compte les lignes. S'il en manque une seule, ou en cas d'erreur, **elle remet la base comme avant**.

## Remettre une sauvegarde à la main

phpMyAdmin, base de l'école, onglet **Importer**, choisissez le fichier `base_….sql.gz`, **Importer**. La base revient au jour de la sauvegarde. Ce qui a été saisi depuis est remplacé.
Pour revenir aussi à l'ancien code, remettez la copie du dossier faite avant.

## Si quelque chose ne va pas

| Vous voyez | À faire |
|---|---|
| L'assistant d'installation s'ouvre | Le fichier `.env` a disparu. Remettez l'ancien. Ne videz pas la base. |
| « L'envoi des fichiers n'est pas complet » | Renvoyez les fichiers indiqués avec FileZilla. |
| « pas le droit de modifier les tables » | Sur XAMPP : `root` dans « Administrateur MySQL ». |
| « Cette base est plus ancienne que la version 5 » | Exportez la base, puis suivez `MISE_A_JOUR_V5.md`. |
| Page 500 | Ouvrez `stockage/logs/php_erreurs.log` : la dernière ligne dit quel fichier est en cause. |

## Problèmes corrigés dans la version 11

- `gestion_scolaire.sql` effaçait toute la base s'il était importé une deuxième fois. Il s'arrête maintenant.
- `migration_v5_congo.sql` remplaçait les emplois du temps et ajoutait des élèves de démonstration s'il était relancé. Il s'arrête maintenant.
- L'assistant d'installation conseillait de vider la base quand elle contenait déjà des données. Il demande maintenant de remettre le `.env`.
- Une matière au nom de plus de 50 lettres ne pouvait plus être modifiée.
- Une note de rattrapage sans note de session normale disparaissait sans message.
- L'heure affichée dépendait du pays de l'hébergeur. C'est maintenant l'heure du Congo.
- Après une mise à jour, le navigateur pouvait garder l'ancien JavaScript.
- Un fichier manquant donnait une page blanche. Il y a maintenant une page claire et une ligne dans le journal.

## Pour le développeur : préparer la prochaine version

Les étapes sont écrites en haut de `app/mises_a_jour.php`. En résumé : un script `sql/migration_v12_….sql` qui **ajoute** seulement, une ligne dans `MISES_A_JOUR`, une dans `INSTALLATION_SCRIPTS`, le nouveau numéro de version, puis :

```
php bin/preparer_version.php
php tests/test_mise_a_jour.php
```

Le test fabrique une école temporaire en version 6, provoque des pannes, fait la vraie mise à jour et ouvre les pages. GitHub le lance aussi à chaque pull request.
