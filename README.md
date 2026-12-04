# Dictionnaire de citations

Site dynamique en PHP et MySQL où chacun peut lire des citations littéraires et, une fois connecté, déposer ses préférées. Chaque citation garde en mémoire le compte qui l'a déposée. Un administrateur peut créer, modifier et supprimer n'importe quelle citation.

Technologies : PHP 7.4 ou plus récent (testé avec PHP 8.3), PDO, MySQL ou MariaDB (testé avec MariaDB 10.11), HTML, CSS et JavaScript sans framework. L'extension PHP `mbstring` est nécessaire (activée par défaut dans XAMPP et WAMP).

---

## Démarrage rapide en local (à lire en premier)

**À installer une seule fois** : un serveur local qui contient Apache, MySQL et PHP, par exemple [XAMPP](https://www.apachefriends.org) ou [WAMP](https://www.wampserver.com) (Windows), MAMP (Mac) ou Laragon. Sous Linux : `sudo apt install apache2 mysql-server php php-mysql php-mbstring libapache2-mod-php`.

**Puis, 3 étapes :**

1. **Copier le dossier `citations/`** dans le dossier web du serveur :
   - WAMP : `C:\wamp64\www\`
   - XAMPP : `C:\xampp\htdocs\`
   - MAMP : `/Applications/MAMP/htdocs/`
   - Linux : `/var/www/html/`
2. **Démarrer Apache ET MySQL** depuis le panneau de contrôle (les deux doivent être verts).
3. **Ouvrir `http://localhost/citations`** dans le navigateur.

C'est tout. Il n'y a **pas de base à créer ni de fichier SQL à importer** : au tout premier chargement, le site crée lui-même la base `citations`, les tables, les données d'exemple et les deux utilisateurs MySQL (il se connecte avec le compte `root` local, mot de passe vide ou `root`). Cela prend une seconde, et les chargements suivants ne refont rien.

**Comptes de test** : `admin` / `Admin#2026` (administration) et `lecteur` / `Lecteur#2026` (visiteur).

**Si ça ne démarre pas** :

- Page « Service momentanément indisponible » : MySQL n'est pas démarré, ou le compte `root` a un mot de passe particulier. Importez alors **une seule fois** le fichier `sql/0_installation_complete.sql` dans phpMyAdmin (`http://localhost/phpmyadmin`, onglet « Importer »), puis rechargez la page.
- **Sous Linux (Ubuntu/Debian)**, le compte `root` de MySQL n'accepte pas de mot de passe : l'installation automatique ne peut pas se faire, importez le fichier une fois avec `sudo mysql < /var/www/html/citations/sql/0_installation_complete.sql`.
- MAMP avec MySQL sur le port 8889 : mettre `8889` dans `BDD_PORT` (partie LOCAL de `includes/config.php`).
- Les détails sont aussi dans `LANCER.txt` et en section 11 (dépannage).

Le site choisit tout seul ses réglages : ouvert depuis `localhost` ou `127.0.0.1`, il utilise la base locale ; depuis un autre nom (le site en ligne), il utilise les réglages alwaysdata de `includes/config.php`.

---

## 1. Fonctionnalités par acteur

| Acteur | Ce qu'il peut faire |
|---|---|
| Visiteur non connecté | Lire la citation du moment et la liste complète, chercher une citation, créer un compte, se connecter. |
| Visiteur connecté | Tout ce qui précède, plus déposer une citation (publiée immédiatement, sans validation), se déconnecter. |
| Administrateur | Tout ce qui précède, plus la page Administration : lire toutes les citations dans un tableau, en ajouter, modifier n'importe laquelle, supprimer n'importe laquelle (avec confirmation). |

Sur la page d'accueil :

- la citation du moment change toutes les 15 secondes, en fondu ;
- le fond d'écran change toutes les 10 secondes, en fondu enchaîné ;
- un bouton « Pause » arrête ces deux changements ;
- en dessous, toutes les citations sont présentées en cartes, les plus récentes d'abord, avec un champ de recherche (auteur, mot, pseudo).

Le bloc en haut à droite affiche « Se connecter » et « Créer un compte » pour une personne non connectée ; sinon le pseudo, un lien pour déposer une citation, un lien vers l'administration pour l'admin, et « Se déconnecter ».

---

## 2. Arborescence

Voir `ARBORESCENCE.txt` pour l'arbre complet commenté. En résumé : les pages sont à la racine, les fichiers inclus dans `includes/`, le style dans `css/`, les scripts dans `js/`, les images de fond dans `img/` et les scripts SQL dans `sql/`.

---

## 3. Installation en local, en détail

Les trois étapes du « Démarrage rapide » en haut de ce document suffisent. Voici ce qui se passe réellement, et l'installation manuelle de secours.

**Ce que fait l'installation automatique** (`installerBaseAutomatiquement()` dans `includes/bdd.php`). Au chargement d'une page, si la connexion échoue parce que la base ou les utilisateurs n'existent pas (erreurs MySQL 1044, 1045 ou 1049), le site se connecte en `root`, puis :

- crée la base `citations` si elle n'existe pas ;
- importe `sql/1_structure_donnees.sql` **seulement si la table `utilisateurs` n'existe pas encore** (aucune donnée n'est jamais écrasée) ;
- crée les deux utilisateurs MySQL et leur donne exactement les droits de la section 5 ;
- réessaie la connexion.

Sur alwaysdata, la connexion en `root` est refusée : la tentative échoue sans effet et le site affiche simplement son message d'erreur.

**Installation manuelle de secours** (si le compte `root` a un mot de passe particulier ou sous Linux) :

1. Démarrer Apache et MySQL.
2. phpMyAdmin (`http://localhost/phpmyadmin`) connecté en `root` > onglet « Importer » > `sql/0_installation_complete.sql` > « Importer ». Ce fichier crée la base, les tables, les données et les deux utilisateurs en une seule fois. En ligne de commande : `sudo mysql < sql/0_installation_complete.sql`.
3. Ouvrir `http://localhost/citations/`.

(Les anciens fichiers `sql/1_structure_donnees.sql` et `sql/2_utilisateurs_mysql.sql` restent disponibles pour une installation en deux temps ou pour alwaysdata.)

**Images de fond.** Placez `fond1.jpg` à `fond9.jpg` dans `img/` (voir `img/LISEZMOI.txt`). Une image absente est simplement ignorée.

**Mots de passe MySQL locaux.** Ils sont définis dans la partie LOCAL de `includes/config.php` et doivent rester identiques à ceux de `sql/2_utilisateurs_mysql.sql` (et donc de `sql/0_installation_complete.sql`) si vous les changez.

En cas de message « Access denied for user 'citations_visiteur'@'127.0.0.1' » avec une installation manuelle, recréez les deux utilisateurs en remplaçant `'localhost'` par `'127.0.0.1'` dans la partie A de `sql/2_utilisateurs_mysql.sql`.

---

## 4. Déploiement sur alwaysdata, pas à pas

Dans les exemples, le compte alwaysdata s'appelle `moncompte` : remplacez-le partout par le vôtre.

1. **Créer le compte** sur alwaysdata (offre gratuite). Le site est alors accessible à l'adresse `https://moncompte.alwaysdata.net`, et ses fichiers se trouvent dans le dossier `www/`.
2. **Vérifier PHP.** Menu Environnement > PHP : choisissez une version 8.x.
3. **Créer la base.** Menu Bases de données > MySQL > « Ajouter une base de données ». Nom : `moncompte_citations` (alwaysdata impose le préfixe du compte).
4. **Créer les deux utilisateurs MySQL.** Menu Bases de données > MySQL > onglet Utilisateurs > « Ajouter un utilisateur » :
   - `moncompte_admin`, avec un mot de passe solide, droits « Tous les droits » sur `moncompte_citations` ;
   - `moncompte_visiteur`, avec un autre mot de passe, droits « Aucun droit » sur `moncompte_citations` pour l'instant (ils seront précisés à l'étape 6).
5. **Importer les tables.** Ouvrez phpMyAdmin depuis le menu Bases de données > MySQL, connectez-vous avec l'utilisateur principal du compte, sélectionnez `moncompte_citations`, onglet « Importer », fichier `sql/1_structure_donnees.sql`.
6. **Régler les droits du visiteur.** Voir la section 5 ci-dessous.
7. **Configurer le site.** Dans `includes/config.php`, modifiez le bloc ALWAYSDATA (celui qui s'applique quand le site n'est pas ouvert depuis `localhost`) :
   ```php
   define('BDD_HOTE', 'mysql-moncompte.alwaysdata.net');
   define('BDD_PORT', 3306);
   define('BDD_NOM', 'moncompte_citations');
   define('BDD_VISITEUR_UTILISATEUR', 'moncompte_visiteur');
   define('BDD_VISITEUR_MDP', 'MOT_DE_PASSE_DU_VISITEUR');   // choisi à l'étape 4
   define('BDD_ADMIN_UTILISATEUR', 'moncompte_admin');
   define('BDD_ADMIN_MDP', 'MOT_DE_PASSE_DE_L_ADMIN');       // choisi à l'étape 4
   define('MODE_DEVELOPPEMENT', false);
   ```
   Les valeurs exactes de l'hôte sont rappelées dans l'interface, menu Bases de données > MySQL.
8. **Envoyer les fichiers.** Avec FileZilla (ou tout client FTP/SFTP), connectez-vous avec les identifiants indiqués dans le menu Accès distant, et copiez le contenu du dossier `citations/` (pas le dossier lui-même) dans `www/`. N'oubliez pas les fichiers cachés `.htaccess` et vos images dans `www/img/`.
9. **Tester** sur `https://moncompte.alwaysdata.net` avec les comptes de test, puis **changez le mot de passe de l'admin** (section 6).

---

## 5. Configuration des deux utilisateurs MySQL

Le sujet demande une « deuxième BDD avec des droits différents ». Le projet l'implémente avec **une seule base et deux utilisateurs MySQL** aux privilèges différents. `includes/bdd.php` choisit l'utilisateur selon le rôle en session : `admin` → utilisateur admin ; visiteur connecté ou personne non connectée → utilisateur visiteur.

| Table | Utilisateur visiteur | Utilisateur admin |
|---|---|---|
| `citations` | SELECT ; INSERT sur `texte`, `auteur`, `id_utilisateur` | Tous les droits |
| `utilisateurs` | SELECT ; INSERT sur `pseudo`, `mot_de_passe` | Tous les droits |
| `images` | SELECT | Tous les droits |

Pourquoi ces droits colonne par colonne : l'utilisateur visiteur ne peut pas écrire dans la colonne `role`. Même si le code PHP comportait une faille, un nouveau compte prendrait toujours la valeur par défaut `visiteur`. De même, ce compte MySQL ne peut ni modifier (UPDATE) ni supprimer (DELETE) quoi que ce soit : MySQL refuserait la requête. Ces refus ont été vérifiés lors des tests (erreurs 1142 et 1143).

### En local

Créés automatiquement au premier chargement (section 3), ou par la partie A de `sql/2_utilisateurs_mysql.sql` exécutée en `root` (installation manuelle).

### Sur alwaysdata

L'interface d'alwaysdata ne propose que trois niveaux par base : tous les droits, lecture seule, ou aucun droit. Elle ne permet pas de créer un utilisateur en SQL (`CREATE USER`). Le niveau « lecture seule » ne suffit pas au visiteur, qui doit pouvoir ajouter une citation et créer un compte.

**Solution recommandée : GRANT en SQL.** Après avoir créé `moncompte_visiteur` avec « Aucun droit » (section 4, étape 4) :

1. dans phpMyAdmin, connecté avec l'utilisateur principal du compte, onglet « SQL » ;
2. collez la PARTIE B de `sql/2_utilisateurs_mysql.sql`, retirez les `-- ` en début de ligne, remplacez `moncompte` par le nom de votre compte, puis « Exécuter » ;
3. la dernière ligne (`SHOW GRANTS`) doit afficher les droits du tableau ci-dessus.

La documentation d'alwaysdata précise que si l'on modifie les droits d'un utilisateur par une application tierce, une nouvelle validation de cet utilisateur dans l'interface remet ses droits à ceux de l'interface. Cela laisse penser que les GRANT en SQL sont possibles, mais je n'ai pas pu le vérifier sur un compte réel. Conséquence pratique : après l'étape 2, ne revalidez plus `moncompte_visiteur` dans l'interface, sinon recommencez l'étape 2.

**Solution de repli, si MySQL répond « Access denied » (#1044 ou #1142) au GRANT :** l'hébergeur ne vous laisse pas distribuer de droits. Donnez alors à `moncompte_visiteur` le niveau « Tous les droits » dans l'interface (c'est le seul niveau qui autorise l'INSERT). Le site fonctionne de la même façon et le code garde les deux connexions, mais la séparation des droits ne repose plus que sur les contrôles PHP. Signalez-le dans votre rendu, ou demandez au support d'alwaysdata d'appliquer les GRANT de la partie B.

---

## 6. Comptes de test

| Pseudo | Mot de passe | Rôle |
|---|---|---|
| `admin` | `Admin#2026` | admin |
| `lecteur` | `Lecteur#2026` | visiteur |

Les mots de passe sont stockés hachés (bcrypt) dans `sql/1_structure_donnees.sql`.

Utilisateurs MySQL en local (à changer dans la partie LOCAL de `includes/config.php` et dans `sql/2_utilisateurs_mysql.sql`) : `citations_visiteur` / `Mdp-Visiteur-A-Changer` et `citations_admin` / `Mdp-Admin-A-Changer`.

**Changer le mot de passe de l'admin après la mise en ligne.** Le site n'a pas de page pour cela (ce n'est pas demandé par le sujet). Méthode :

1. créez un fichier temporaire `hash.php` contenant `<?php echo password_hash('VotreNouveauMotDePasse', PASSWORD_DEFAULT);`, ouvrez-le dans le navigateur et copiez le résultat ;
2. **supprimez immédiatement `hash.php`** du serveur ;
3. dans phpMyAdmin, table `utilisateurs`, ligne `admin` : collez le hachage dans `mot_de_passe`.

---

## 7. Correspondance entre les étapes du sujet et les fichiers

| Étape du sujet | Fichiers | Où regarder |
|---|---|---|
| 1. Modèle de la BDD (tables, clés, types, rôle) | `sql/1_structure_donnees.sql` | Tables `utilisateurs` (colonne `role ENUM('visiteur','admin')`), `citations` (clé étrangère `id_utilisateur`), `images` |
| 2. BDD hébergée sur alwaysdata | `includes/config.php`, ce README section 4 | Hôte `mysql-moncompte.alwaysdata.net`, base `moncompte_citations` |
| 3. Connexion à la BDD, deux utilisateurs aux droits différents | `includes/config.php`, `includes/bdd.php`, `sql/2_utilisateurs_mysql.sql` | Fonction `connexionBdd()` : choix de l'utilisateur selon `$_SESSION['role']` |
| 4. Ajout d'une citation via un formulaire, étapes commentées | `ajouter.php` | Commentaires « Étape 4.1 » (connexion au serveur), « 4.2 » (sélection de la base), « 4.3 » (requête d'insertion), « 4.4 » (fermeture) |
| 5. Affichage des citations | `index.php`, `js/script.js` | Requête SELECT avec jointure, tableaux JS `citations` et `fonds` remplis par PHP, cartes |
| 6. Suppression et modification (admin) | `admin.php`, `modifier.php`, `supprimer.php`, `js/admin.js` | `exigerAdmin()`, UPDATE et DELETE préparés, confirmation avant suppression |

---

## 8. Mesures de sécurité

- **Injection SQL** : toutes les requêtes passent par `prepare()` puis `execute()`, y compris celles sans paramètre. L'émulation des requêtes préparées est désactivée (`PDO::ATTR_EMULATE_PREPARES => false`).
- **Mots de passe** : `password_hash()` à l'inscription, `password_verify()` à la connexion. Jamais stockés ni affichés en clair. Minimum 8 caractères.
- **Rôles vérifiés côté serveur** : `exigerConnexion()` en tête de `ajouter.php`, `exigerAdmin()` en tête de `admin.php`, `modifier.php` et `supprimer.php`. Masquer un bouton ne suffit pas : un visiteur qui tape l'adresse directement est redirigé. Le rôle vient de la base au moment de la connexion, jamais d'un champ de formulaire.
- **Séparation des droits MySQL** : l'utilisateur visiteur n'a ni UPDATE, ni DELETE, ni le droit d'écrire la colonne `role` (section 5).
- **Inscription** : le rôle n'est ni envoyé par le formulaire ni écrit par le code ; la base applique sa valeur par défaut `visiteur`. Un champ `role` ajouté à la main dans la requête est ignoré (testé).
- **XSS** : tout affichage passe par `e()` (`htmlspecialchars` avec `ENT_QUOTES`). Les données écrites dans le `<script>` de l'accueil sont encodées avec `json_encode` et les options `JSON_HEX_*`, et le JavaScript les insère avec `textContent`. Une citation contenant `<script>` s'affiche comme du texte (testé).
- **CSRF** : chaque formulaire POST (connexion, inscription, ajout, modification, suppression, déconnexion) contient un jeton secret lié à la session, vérifié avec `hash_equals()`.
- **Session** : identifiant renouvelé à la connexion (`session_regenerate_id`), cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, mode strict activé. Déconnexion complète (données, cookie, session côté serveur).
- **Connexion** : même message d'erreur que le pseudo ou le mot de passe soit faux, et vérification d'un hachage factice quand le pseudo n'existe pas, pour ne pas révéler les pseudos existants.
- **Suppression** : uniquement en POST avec jeton, jamais par un lien.
- **Redirection après connexion** : liste fermée de pages autorisées (pas de redirection vers un autre site).
- **Fichiers** : identifiants MySQL dans `includes/config.php`, dossier `includes/` et `sql/` interdits au navigateur par `.htaccess`, fichiers `.sql`, `.md` et `.txt` bloqués à la racine, liste des dossiers désactivée.
- **Images** : les noms lus en base sont filtrés (lettres, chiffres, `.`, `-`, `_`, extension d'image) et le fichier doit exister dans `img/`, ce qui empêche tout chemin du type `../`.
- **Erreurs** : en production (`MODE_DEVELOPPEMENT = false`), aucun détail technique n'est affiché ; les erreurs vont dans le journal du serveur.
- **En-têtes HTTP** : `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` (le site ne peut pas être affiché dans une iframe), `Referrer-Policy: same-origin`.

Limites connues : pas de limitation du nombre de tentatives de connexion, pas d'en-tête Content-Security-Policy (le script de données de l'accueil est écrit dans la page), et le HTTPS dépend de l'hébergeur (alwaysdata le fournit).

---

## 9. Changements par rapport aux fichiers de départ

**index.html devient index.php.** La structure est conservée : zone du haut avec deux calques d'image et un voile, titre à gauche, bloc en haut à droite, `figure#citation` avec `blockquote` et `figcaption`, section des citations en dessous. Changements :

- le petit formulaire de connexion dans l'en-tête est remplacé par le bloc compte demandé (liens « Se connecter » et « Créer un compte », ou pseudo et déconnexion) ; le formulaire complet est sur `connexion.php` ;
- la première citation et le premier fond sont écrits par PHP dans le HTML (la page reste lisible sans JavaScript) ;
- PHP écrit les tableaux `citations` et `fonds` dans un `<script>` à partir de la base ;
- la section « Toutes les citations » affiche réellement les citations, en cartes, avec une recherche ;
- l'en-tête et le pied de page sont communs à toutes les pages (`includes/entete.php`, `includes/pied.php`).

**script.js devient js/script.js.**

- Les tableaux ne sont plus écrits à la main : ils viennent de PHP.
- Correction : les chemins pointaient vers `images/` alors que les images sont dans `img/`.
- Correction : le fond changeait toutes les 5 secondes (`setInterval(fondSuivant, 5000)`), le sujet demande 10 secondes.
- L'image suivante est préchargée avant le fondu (plus de flash vide), et une image introuvable est retirée de la rotation.
- Ajout d'une copie floutée du fond derrière l'image, d'un bouton Pause (bonne pratique d'accessibilité pour un contenu qui change tout seul), d'un arrêt quand l'onglet est caché, et de la recherche dans les cartes.
- Le code est enveloppé dans une fonction pour ne pas créer de variables globales.

**style.css devient css/style.css** (une seule feuille pour tout le site).

- Gardé : les polices Cormorant Garamond (citations, titres) et Karla (texte), l'accent doré, les guillemets « » colorés, le trait doré devant l'auteur, le fondu de 2,5 s entre les fonds, l'image affichée entière (`object-fit: contain`) dans une zone au format 16/9, le verre dépoli du bloc de connexion.
- Ajouté : variables complètes en tête de fichier, bloc de verre dépoli derrière la citation avec un grand guillemet décoratif, copie floutée de l'image pour habiller les bandes autour de l'image entière, cartes, formulaires, messages, tableau d'administration, boîte de confirmation, version mobile du tableau, notifications.
- Palette retravaillée : fond bleu nuit d'encre au lieu du brun, texte couleur papier, or légèrement plus profond (`#e2b764` au lieu de `#ffc46b`) pour mieux ressortir sur les photographies claires.

**Nouveaux fichiers** : toutes les pages PHP autres que l'accueil, le dossier `includes/`, `js/admin.js`, les scripts SQL (dont `sql/0_installation_complete.sql`, installation en un seul import), les `.htaccess`, `img/LISEZMOI.txt`, `LANCER.txt` (mode d'emploi en une page), ce README et `ARBORESCENCE.txt`.

**Installation automatique en local.** `includes/bdd.php` crée la base et les deux utilisateurs MySQL au premier chargement, et `includes/config.php` choisit les réglages locaux ou alwaysdata selon le nom d'hôte (`localhost` ou non).

---

## 10. Choix faits là où le sujet était ambigu

1. **Pièces jointes non reçues.** Le diagramme des cas d'utilisation et les maquettes n'étaient pas joints à la demande, seuls `index.html`, `script.js` et `style.css` l'étaient. Les pages suivent donc la description écrite du sujet et l'esprit des fichiers de départ. Si les maquettes diffèrent (disposition, textes), les ajustements se feront surtout dans `css/style.css` et dans le HTML des pages.
2. **« Deuxième BDD »** : une seule base, deux utilisateurs MySQL, comme demandé. Les personnes non connectées utilisent l'utilisateur visiteur.
3. **Deux fichiers SQL au lieu d'un.** alwaysdata interdit `CREATE DATABASE` et `CREATE USER` en SQL. Séparer la structure (importable partout) des utilisateurs MySQL (partie locale et partie alwaysdata) évite qu'un import échoue à moitié. Ensemble, ils forment le script SQL complet.
4. **Identifiant de connexion** : un pseudo (3 à 30 caractères), pas d'adresse e-mail, car le sujet ne parle pas d'e-mail. Le pseudo est insensible à la casse (« Admin » et « admin » sont le même compte).
5. **Inscription** : la personne est connectée automatiquement après la création de son compte.
6. **Création par l'admin** : l'admin utilise le même formulaire `ajouter.php` que les visiteurs ; la page d'administration y renvoie par le bouton « Ajouter une citation ».
7. **Déposant conservé** : `id_utilisateur` est obligatoire et la clé étrangère est en `ON DELETE RESTRICT`, on ne peut donc pas supprimer un compte qui a déposé des citations. Une modification par l'admin ne change ni le déposant ni la date.
8. **Longueurs** : citation de 3 à 500 caractères, auteur de 2 à 100. Les espaces multiples sont réduits ; si toute la citation est entourée de guillemets, ils sont retirés, car le site les ajoute à l'affichage.
9. **Ordre d'affichage** : la citation du moment suit un ordre aléatoire à chaque visite ; la liste en cartes montre les plus récentes d'abord. Pas de pagination : elle deviendrait utile au-delà de quelques centaines de citations.
10. **Fonds des autres pages** : connexion, inscription, ajout, modification et administration affichent un fond tiré au hasard dans la table `images`, fortement voilé. Sans image disponible, un dégradé prend le relais.
11. **Déconnexion** : un bouton présenté comme un lien, dans un petit formulaire POST avec jeton, plutôt qu'un simple lien (une image piégée sur un autre site ne peut pas déconnecter quelqu'un).
12. **Confirmation de suppression** : une boîte de dialogue (élément `<dialog>`), avec `confirm()` en secours sur les vieux navigateurs. Sans JavaScript, la suppression part sans confirmation, mais reste protégée par le rôle et le jeton côté serveur.
13. **Rôle en session** : il est lu dans la base à la connexion. Si l'on change le rôle d'un compte dans phpMyAdmin, le changement s'applique à sa prochaine connexion.
14. **Ajouts non demandés** : recherche dans les cartes et bouton Pause. Ils peuvent être retirés sans toucher au reste (section 6 de `js/script.js` et le bouton dans `index.php`).
15. **Citation d'exemple « La vie est un mystère… »** : reprise de vos fichiers avec l'attribution à Gandhi. Cette attribution est souvent discutée ; vérifiez-la si le contenu doit être irréprochable.

---

## 11. Dépannage

| Symptôme | Cause probable et solution |
|---|---|
| « Service momentanément indisponible » en local | MySQL n'est pas démarré, ou le compte `root` a un mot de passe particulier (ou, sous Linux, utilise l'authentification système) : importez `sql/0_installation_complete.sql` dans phpMyAdmin (ou `sudo mysql < …`). Ouvert depuis `localhost`, le site affiche le détail de l'erreur. |
| « Service momentanément indisponible » en ligne | Identifiants ou hôte faux dans le bloc ALWAYSDATA de `includes/config.php`. Mettez `MODE_DEVELOPPEMENT` à `true` un instant pour voir le détail. |
| « Access denied … for user 'citations_visiteur'@'127.0.0.1' » | Seulement en installation manuelle : recréez les utilisateurs avec `'127.0.0.1'` au lieu de `'localhost'` (section 3). |
| « INSERT command denied » à l'ajout d'une citation | Les GRANT du visiteur n'ont pas été appliqués (section 5). |
| Erreur 500 sur toutes les pages | Le serveur refuse la directive `Options` : supprimez la ligne `Options -Indexes` du `.htaccess` racine. |
| Pas d'image de fond | Les fichiers ne sont pas dans `img/`, ou leurs noms ne correspondent pas exactement à ceux de la table `images` (majuscules comprises). |
| Accents mal affichés | La base n'est pas en `utf8mb4_unicode_ci`, ou le fichier SQL a été importé avec un autre jeu de caractères : réimportez en UTF-8. |
