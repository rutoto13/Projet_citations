<?php
/* =====================================================================
   includes/config.php — Identifiants de connexion à la base de données
   ÉTAPES 2 et 3 du sujet
   ---------------------------------------------------------------------
   Ce fichier est le SEUL endroit où figurent les identifiants MySQL.
   Il est protégé contre l'accès direct par includes/.htaccess.
   Ne le publiez jamais sur un dépôt public (GitHub...).

   Deux utilisateurs MySQL, une seule base :
   - l'utilisateur « visiteur » a des droits limités (lecture, ajout
     d'une citation, création de compte) ;
   - l'utilisateur « admin » a tous les droits.
   includes/bdd.php choisit le bon selon le rôle en session.
   ===================================================================== */

/* ---------- Local ou en ligne : choisi automatiquement ----------
   Ouvert depuis http://localhost (ou 127.0.0.1) : réglages locaux, la base et
   les deux utilisateurs MySQL sont créés tout seuls au premier chargement
   (voir includes/bdd.php). Sinon : réglages alwaysdata ci-dessous. */
$enLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1', '[::1]'], true);

if ($enLocal) {
    /* ---------- LOCAL (WAMP, XAMPP, MAMP, LAMP...) ---------- */
    define('BDD_HOTE', 'localhost');
    define('BDD_PORT', 3306);          // MAMP utilise souvent 8889
    define('BDD_NOM', 'citations');
    define('BDD_VISITEUR_UTILISATEUR', 'citations_visiteur');
    define('BDD_VISITEUR_MDP', 'Mdp-Visiteur-A-Changer');
    define('BDD_ADMIN_UTILISATEUR', 'citations_admin');
    define('BDD_ADMIN_MDP', 'Mdp-Admin-A-Changer');
    define('MODE_DEVELOPPEMENT', true);   // erreurs détaillées à l'écran
} else {
    /* ---------- ALWAYSDATA (site en ligne) ---------- */
    define('BDD_HOTE', 'mysql-mapsi.alwaysdata.net');
    define('BDD_PORT', 3306);
    define('BDD_NOM', 'mapsi_citations');
    /* Utilisateur MySQL « visiteur » (droits limités) */
    define('BDD_VISITEUR_UTILISATEUR', 'mapsi_visiteur');
    define('BDD_VISITEUR_MDP', 'Alwaysdatavisiteur203*');
    /* Utilisateur MySQL « admin » (tous les droits) */
    define('BDD_ADMIN_UTILISATEUR', 'mapsi_admin');
    define('BDD_ADMIN_MDP', 'Alwaysdatauser203*');
    define('MODE_DEVELOPPEMENT', false);  // messages neutres pour le public
}
unset($enLocal);
