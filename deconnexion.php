<?php
/* =====================================================================
   deconnexion.php — Fin de session
   ---------------------------------------------------------------------
   Appelé par le petit formulaire « Se déconnecter » (POST + jeton) :
   un lien piégé sur un autre site ne peut pas déconnecter quelqu'un.
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';

// Accès direct par l'adresse : retour à l'accueil
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('index.php');
}
verifierJetonCsrf('index.php');

// 1. On vide les données de la session
$_SESSION = [];

// 2. On supprime le cookie de session dans le navigateur
$parametres = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $parametres['path'],
    'domain'   => $parametres['domain'],
    'secure'   => $parametres['secure'],
    'httponly' => $parametres['httponly'],
    'samesite' => $parametres['samesite'],
]);

// 3. On détruit la session côté serveur
session_destroy();

// 4. Nouvelle session vierge, uniquement pour afficher le message d'au revoir
session_start();
session_regenerate_id(true);
ajouterMessage('succes', 'Vous êtes déconnecté. À bientôt.');
rediriger('index.php');
