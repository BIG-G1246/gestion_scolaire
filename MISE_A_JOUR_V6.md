# Mise à jour 6 : bulletins signés et cachetés par la direction

## 1. Ce que fait la fonction

1. L'élève demande son bulletin (comme avant, dans « Mes bulletins »).
2. Le directeur ouvre **📄 Demandes de bulletin**, vérifie le paiement et clique **✍ Valider et signer**.
3. Le bulletin reçoit alors, en bas :
   - à droite : la **signature du directeur** avec le **cachet de l'établissement** posé dessus ;
   - à gauche : la signature du **professeur principal** (collège, lycée) ou du **responsable pédagogique** (université) de la classe ;
   - la phrase « ✅ Bulletin validé et signé par la direction le … ».
4. L'élève reçoit une notification et peut imprimer ou télécharger son bulletin signé.

Tant que le directeur n'a pas validé, le bulletin garde les pointillés « ………… ».

## 2. Où mettre les images : ✍️ Signatures et cachet (menu Direction)

| Image | Qui | Conseil |
|---|---|---|
| Cachet de l'établissement | une seule pour l'école | tamponnez une feuille blanche, prenez-la en photo, recadrez |
| Signature du directeur | le directeur | signez au stylo bleu ou noir sur feuille blanche, photo, recadrez |
| Signature par classe | le professeur principal ou le responsable pédagogique | le directeur l'ajoute pour chaque classe, avec le nom |

Formats acceptés : PNG, JPG ou WebP, 1 Mo maximum. Un PNG à fond transparent est le plus joli, mais une photo sur fond blanc marche aussi : le fond blanc devient invisible sur le bulletin.

Sans la signature du directeur, le bouton « Valider et signer » refuse et vous envoie sur cette page. Si le cachet ou la signature de la classe manquent, le bulletin est quand même signé et un message vous dit ce qui manque.

## 3. Comment ça marche (pour la soutenance)

- **Nouvelle table `signatures`** : une ligne par image (`cachet`, `directeur`, `classe_12`…), avec le nom du signataire et le nom du fichier.
- **Nouvelles colonnes dans `demandes_bulletin`** : `signe_par`, `signe_le` et une **copie** des images utilisées. Un bulletin signé ne change donc plus, même si le directeur remplace sa signature plus tard (comme un vrai papier signé).
- **Sécurité** : les images sont rangées dans `stockage/signatures/`, **hors du dossier public** (un fichier `.htaccess` interdit l'accès direct). Elles sont affichées par `index.php?action=signature_image`, seulement pour une personne connectée, et le nom du fichier est vérifié par une expression régulière (on ne peut pas lire un autre fichier du serveur). Seul le directeur peut téléverser ; chaque envoi est vérifié (vrai fichier image, taille) et noté dans le journal d'activité.
- **Les anciens bulletins déjà validés** : dans l'historique des demandes, un bouton **✍ Signer** permet de les signer.

## 4. Installation

1. Sur github.com/BIG-G1246/gestion_scolaire : bouton vert **Code** > **Download ZIP**.
2. Ouvrez le ZIP, entrez dans le dossier `gestion_scolaire-main`, copiez **tout son contenu** dans `C:\xampp\htdocs\gestion_scolaire` (acceptez de remplacer les fichiers). Gardez votre `config\config.php` si vous l'aviez modifié.
3. Vérifiez qu'il existe bien le dossier `C:\xampp\htdocs\gestion_scolaire\stockage\signatures`.
4. XAMPP Control Panel : MySQL démarré, puis bouton **Shell**, et tapez :

```
mysql -u root --default-character-set=utf8mb4 < C:\xampp\htdocs\gestion_scolaire\sql\migration_signatures.sql
```

   Aucun message = réussi. Le script peut être relancé sans danger.
5. Connectez-vous en directeur > **✍️ Signatures et cachet** > ajoutez le cachet, votre signature, puis les signatures des classes.
6. **📄 Demandes de bulletin** > **✍ Valider et signer**, puis ouvrez le bulletin de l'élève.
