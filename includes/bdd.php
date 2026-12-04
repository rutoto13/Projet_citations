<?php
/* =====================================================================
   includes/bdd.php — Connexion à la base de données
   ÉTAPE 3 du sujet : « deuxième BDD avec des droits différents »
   ---------------------------------------------------------------------
   Une seule base, deux utilisateurs MySQL (voir sql/2_utilisateurs_mysql.sql) :
   - rôle « admin » en session  → utilisateur MySQL admin (tous les droits)
   - sinon (visiteur connecté ou anonyme) → utilisateur MySQL visiteur
     (aucun droit de modification ni de suppression)

   Même si une page PHP oubliait un contrôle de rôle, un visiteur ne
   pourrait donc ni modifier ni supprimer une citation : MySQL refuserait.
   ===================================================================== */

/**
 * Ouvre et renvoie une connexion PDO avec l'utilisateur MySQL qui
 * correspond au rôle de la personne connectée.
 */
function connexionBdd(): PDO
{
    /* ---------- 1. Choix de l'utilisateur MySQL selon le rôle ---------- */
    if (($_SESSION['role'] ?? '') === 'admin') {
        $utilisateurMysql = BDD_ADMIN_UTILISATEUR;
        $motDePasseMysql  = BDD_ADMIN_MDP;
    } else {
        $utilisateurMysql = BDD_VISITEUR_UTILISATEUR;
        $motDePasseMysql  = BDD_VISITEUR_MDP;
    }

    /* ---------- 2. Description de la connexion (DSN) ----------
       Avec PDO, une seule chaîne réunit les deux premières étapes
       classiques de mysqli :
       - host + port → connexion au serveur MySQL  (mysqli_connect)
       - dbname      → sélection de la base         (mysqli_select_db)
       - charset     → utf8mb4 pour les accents et tous les caractères */
    $dsn = 'mysql:host=' . BDD_HOTE
         . ';port=' . BDD_PORT
         . ';dbname=' . BDD_NOM
         . ';charset=utf8mb4';

    /* ---------- 3. Options PDO ---------- */
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreurs → exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // tableaux associatifs
        PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées
    ];

    /* ---------- 4. Ouverture de la connexion ----------
       Si la base ou les utilisateurs n'existent pas encore (tout premier
       lancement en local), on les crée automatiquement puis on réessaie. */
    try {
        try {
            return new PDO($dsn, $utilisateurMysql, $motDePasseMysql, $options);
        } catch (PDOException $premiere) {
            $codeMysql = (int) ($premiere->errorInfo[1] ?? 0);
            if (in_array($codeMysql, [1044, 1045, 1049], true) && installerBaseAutomatiquement()) {
                return new PDO($dsn, $utilisateurMysql, $motDePasseMysql, $options);
            }
            throw $premiere;
        }
    } catch (PDOException $erreur) {
        // Le détail technique va dans le journal du serveur, pas à l'écran
        error_log('Connexion MySQL impossible : ' . $erreur->getMessage());
        afficherPageErreur(MODE_DEVELOPPEMENT ? $erreur->getMessage() : null);
    }
}

/**
 * Affiche une page d'erreur sobre puis arrête le script.
 * $detail n'est affiché qu'en mode développement.
 */
function afficherPageErreur(?string $detail = null): void
{
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }
    $detailHtml = $detail !== null
        ? '<p class="aide">Détail (mode développement) : '
          . htmlspecialchars($detail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
        : '';

    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Service indisponible | Dictionnaire de citations</title>'
       . '<link rel="stylesheet" href="css/style.css"></head>'
       . '<body class="page-formulaire"><main class="contenu-centre"><div class="panneau">'
       . '<h1>Service momentanément indisponible</h1>'
       . '<p class="chapeau">La base de données ne répond pas. Réessayez dans quelques minutes.</p>'
       . $detailHtml
       . '<p><a class="bouton bouton-secondaire" href="index.php">Revenir à l’accueil</a></p>'
       . '</div></main></body></html>';
    exit;
}


/* =====================================================================
   Installation automatique (premier lancement en local)
   ---------------------------------------------------------------------
   Se connecte à MySQL avec le compte « root » local (mot de passe vide
   sous XAMPP / WAMP / Laragon, « root » sous MAMP), crée la base, les
   tables et les deux utilisateurs MySQL avec leurs droits. Ne fait rien
   si tout existe déjà : aucune donnée n'est jamais écrasée.
   Renvoie true si l'installation a pu être faite.
   ===================================================================== */
function installerBaseAutomatiquement(): bool
{
    $dsnServeur = 'mysql:host=' . BDD_HOTE . ';port=' . BDD_PORT . ';charset=utf8mb4';
    $racine = null;
    foreach (['', 'root'] as $motDePasseRoot) {
        try {
            $racine = new PDO($dsnServeur, 'root', $motDePasseRoot, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            break;
        } catch (PDOException $e) {
            // on essaie le mot de passe suivant
        }
    }
    if ($racine === null) {
        return false; // pas de compte root utilisable : import manuel (voir LANCER.txt)
    }

    try {
        $base = '`' . str_replace('`', '', BDD_NOM) . '`';
        $racine->exec('CREATE DATABASE IF NOT EXISTS ' . $base . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $racine->exec('USE ' . $base);

        // Tables et données d'exemple : seulement si la base est encore vide
        $existe = $racine->query("SHOW TABLES LIKE 'utilisateurs'")->fetch();
        if (!$existe) {
            $sql = file_get_contents(__DIR__ . '/../sql/1_structure_donnees.sql');
            foreach (decouperRequetesSql($sql) as $requete) {
                $racine->exec($requete);
            }
        }

        // Les deux utilisateurs MySQL et leurs droits (mêmes que sql/2_utilisateurs_mysql.sql)
        $hotes = in_array(BDD_HOTE, ['localhost', '127.0.0.1', '::1'], true)
            ? ['localhost', '127.0.0.1']
            : ['%'];
        $nomBase = str_replace('`', '', BDD_NOM);
        foreach ($hotes as $hote) {
            $visiteur = $racine->quote(BDD_VISITEUR_UTILISATEUR) . '@' . $racine->quote($hote);
            $admin    = $racine->quote(BDD_ADMIN_UTILISATEUR) . '@' . $racine->quote($hote);
            $racine->exec("CREATE USER IF NOT EXISTS $visiteur IDENTIFIED BY " . $racine->quote(BDD_VISITEUR_MDP));
            $racine->exec("CREATE USER IF NOT EXISTS $admin IDENTIFIED BY " . $racine->quote(BDD_ADMIN_MDP));
            $racine->exec("GRANT SELECT ON `$nomBase`.citations TO $visiteur");
            $racine->exec("GRANT INSERT (texte, auteur, id_utilisateur) ON `$nomBase`.citations TO $visiteur");
            $racine->exec("GRANT SELECT ON `$nomBase`.utilisateurs TO $visiteur");
            $racine->exec("GRANT INSERT (pseudo, mot_de_passe) ON `$nomBase`.utilisateurs TO $visiteur");
            $racine->exec("GRANT SELECT ON `$nomBase`.images TO $visiteur");
            $racine->exec("GRANT ALL PRIVILEGES ON `$nomBase`.* TO $admin");
        }
        $racine->exec('FLUSH PRIVILEGES');
        return true;
    } catch (PDOException $e) {
        error_log('Installation automatique impossible : ' . $e->getMessage());
        return false;
    }
}

/**
 * Découpe un script SQL en requêtes séparées par « ; », en ignorant les
 * commentaires (-- ...) et les « ; » situés dans des textes entre apostrophes.
 */
function decouperRequetesSql(string $sql): array
{
    $requetes = [];
    $courante = '';
    $dansTexte = false;
    $longueur = strlen($sql);
    for ($i = 0; $i < $longueur; $i++) {
        $c = $sql[$i];
        if ($dansTexte) {
            $courante .= $c;
            if ($c === '\\' && $i + 1 < $longueur) {          // caractère échappé
                $courante .= $sql[++$i];
            } elseif ($c === "'") {
                if ($i + 1 < $longueur && $sql[$i + 1] === "'") { // '' = apostrophe dans le texte
                    $courante .= $sql[++$i];
                } else {
                    $dansTexte = false;
                }
            }
            continue;
        }
        if ($c === '-' && ($sql[$i + 1] ?? '') === '-') {       // commentaire : jusqu'à la fin de ligne
            while ($i < $longueur && $sql[$i] !== "\n") {
                $i++;
            }
            $courante .= "\n";
            continue;
        }
        if ($c === "'") {
            $dansTexte = true;
            $courante .= $c;
        } elseif ($c === ';') {
            if (trim($courante) !== '') {
                $requetes[] = trim($courante);
            }
            $courante = '';
        } else {
            $courante .= $c;
        }
    }
    if (trim($courante) !== '') {
        $requetes[] = trim($courante);
    }
    return $requetes;
}
