<?php
/* =====================================================================
   includes/fonctions.php — Inclus au début de CHAQUE page PHP
   ---------------------------------------------------------------------
   1. Charge la configuration et la connexion à la BDD
   2. Règle PHP (fuseau, erreurs, en-têtes de sécurité)
   3. Démarre une session sécurisée (elle mémorise le rôle)
   4. Fournit les fonctions utilisées partout :
      échappement XSS, redirection, messages, contrôle des rôles,
      jeton anti-CSRF, validation des citations, dates, images de fond
   ===================================================================== */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bdd.php';


/* =====================================================================
   2. Réglages généraux
   ===================================================================== */
date_default_timezone_set('Europe/Paris');
mb_internal_encoding('UTF-8');

// Les erreurs ne s'affichent qu'en développement
error_reporting(E_ALL);
ini_set('display_errors', MODE_DEVELOPPEMENT ? '1' : '0');

// Toute exception non prévue (ex. : droit MySQL refusé) donne une page propre
set_exception_handler(function (Throwable $exception): void {
    error_log((string) $exception);
    afficherPageErreur(MODE_DEVELOPPEMENT ? $exception->getMessage() : null);
});

// En-têtes de sécurité envoyés avec chaque page
header('X-Content-Type-Options: nosniff');   // pas de devinette du type de fichier
header('X-Frame-Options: DENY');             // le site ne peut pas être encadré (clickjacking)
header('Referrer-Policy: same-origin');

// Options d'encodage JSON pour écrire des données PHP dans un <script>
// sans risque (les caractères < > & ' " sont encodés).
const JSON_POUR_JS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                   | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;


/* =====================================================================
   3. Session sécurisée
   Le cookie de session est inaccessible au JavaScript (httponly),
   n'est pas envoyé par les autres sites (SameSite=Lax) et passe
   uniquement en HTTPS quand le site est en HTTPS.
   ===================================================================== */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('citations_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}


/* =====================================================================
   4a. Affichage et navigation
   ===================================================================== */

/** Protège un texte avant de l'afficher dans le HTML (anti-XSS). */
function e(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirige vers une page du site puis arrête le script. */
function rediriger(string $page): void
{
    header('Location: ' . $page);
    exit;
}

/** Renvoie « 1 citation » ou « 3 citations ». */
function pluriel(int $nombre, string $singulier, string $pluriel): string
{
    return $nombre . ' ' . ($nombre > 1 ? $pluriel : $singulier);
}

/** Transforme une date MySQL en « 3 mars 2026 ». */
function dateFr(string $dateMysql): string
{
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
             'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $horodatage = strtotime($dateMysql);
    if ($horodatage === false) {
        return '';
    }
    $jour = (int) date('j', $horodatage);
    return ($jour === 1 ? '1er' : $jour) . ' ' . $mois[(int) date('n', $horodatage) - 1]
         . ' ' . date('Y', $horodatage);
}


/* =====================================================================
   4b. Messages « flash » : affichés une fois, à la page suivante
   (ex. : « Votre citation est publiée. » après une redirection)
   ===================================================================== */

/** Enregistre un message. $type vaut 'succes' ou 'erreur'. */
function ajouterMessage(string $type, string $texte): void
{
    $_SESSION['messages'][] = ['type' => $type, 'texte' => $texte];
}

/** Renvoie les messages en attente et les efface de la session. */
function recupererMessages(): array
{
    $messages = $_SESSION['messages'] ?? [];
    unset($_SESSION['messages']);
    return $messages;
}


/* =====================================================================
   4c. Rôles : contrôles faits CÔTÉ SERVEUR avant chaque action sensible
   ===================================================================== */

function estConnecte(): bool
{
    return isset($_SESSION['id_utilisateur']);
}

function estAdmin(): bool
{
    return estConnecte() && ($_SESSION['role'] ?? '') === 'admin';
}

/** Page réservée aux personnes connectées : sinon, direction la connexion. */
function exigerConnexion(string $pageDemandee): void
{
    if (!estConnecte()) {
        ajouterMessage('erreur', 'Connectez-vous pour accéder à cette page.');
        rediriger('connexion.php?retour=' . rawurlencode($pageDemandee));
    }
}

/** Page réservée à l'administrateur. */
function exigerAdmin(): void
{
    exigerConnexion('admin.php');
    if (!estAdmin()) {
        ajouterMessage('erreur', 'Cette page est réservée à l’administrateur.');
        rediriger('index.php');
    }
}


/* =====================================================================
   4d. Jeton anti-CSRF
   Chaque formulaire envoie un jeton secret propre à la session :
   un autre site ne peut donc pas soumettre un formulaire à votre place.
   ===================================================================== */

function jetonCsrf(): string
{
    if (empty($_SESSION['jeton_csrf'])) {
        $_SESSION['jeton_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['jeton_csrf'];
}

/** Champ caché à placer dans chaque formulaire POST. */
function champJetonCsrf(): string
{
    return '<input type="hidden" name="jeton" value="' . e(jetonCsrf()) . '">';
}

/** Vérifie le jeton reçu ; s'il est faux, retour à $pageRetour. */
function verifierJetonCsrf(string $pageRetour): void
{
    $jetonRecu = $_POST['jeton'] ?? '';
    if (!is_string($jetonRecu) || empty($_SESSION['jeton_csrf'])
        || !hash_equals($_SESSION['jeton_csrf'], $jetonRecu)) {
        ajouterMessage('erreur', 'Le formulaire a expiré. Renvoyez-le.');
        rediriger($pageRetour);
    }
}


/* =====================================================================
   4e. Lecture et validation des formulaires
   ===================================================================== */

/** Lit un champ texte envoyé en POST (chaîne vide s'il manque). */
function lireChamp(string $nom): string
{
    $valeur = $_POST[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

/** Réduit les espaces multiples (et retours à la ligne) à un seul espace. */
function nettoyerEspaces(string $texte): string
{
    return trim(preg_replace('/\s+/u', ' ', $texte) ?? '');
}

/** Nettoie une citation. Si elle est entièrement entourée de guillemets
    (« ... » ou "..."), on les retire : le site les ajoute à l'affichage.
    Les guillemets à l'intérieur de la phrase sont conservés. */
function nettoyerCitation(string $texte): string
{
    $texte = nettoyerEspaces($texte);
    if (preg_match('/^[«"“„]\s*([^«»"“”„]+?)\s*[»"”]$/u', $texte, $morceaux)) {
        $texte = $morceaux[1];
    }
    return $texte;
}

/** Vérifie une citation ; renvoie les erreurs par champ (tableau vide si tout va bien). */
function validerCitation(string $texte, string $auteur): array
{
    $erreurs = [];
    $longueurTexte  = mb_strlen($texte);
    $longueurAuteur = mb_strlen($auteur);

    if ($longueurTexte < 3) {
        $erreurs['texte'] = 'Écrivez la citation (3 caractères au minimum).';
    } elseif ($longueurTexte > 500) {
        $erreurs['texte'] = 'La citation dépasse 500 caractères (' . $longueurTexte . ').';
    }

    if ($longueurAuteur < 2) {
        $erreurs['auteur'] = 'Indiquez l’auteur de la citation.';
    } elseif ($longueurAuteur > 100) {
        $erreurs['auteur'] = 'Le nom de l’auteur dépasse 100 caractères.';
    }

    return $erreurs;
}


/* =====================================================================
   4f. Images de fond : la BDD stocke les noms, les fichiers sont dans img/
   ===================================================================== */

/** Renvoie les noms des images de fond valides ET présentes dans img/. */
function listerFonds(PDO $pdo): array
{
    $requete = $pdo->prepare('SELECT nom_fichier FROM images ORDER BY id_image');
    $requete->execute();
    $noms = $requete->fetchAll(PDO::FETCH_COLUMN);

    $dossierImages = __DIR__ . '/../img/';
    $valides = [];
    foreach ($noms as $nom) {
        // Nom simple uniquement (pas de « ../ ») et extension d'image
        $nomCorrect = preg_match('/^[A-Za-z0-9_-][A-Za-z0-9._-]*\.(jpe?g|png|webp|avif)$/i', $nom);
        if ($nomCorrect && is_file($dossierImages . $nom)) {
            $valides[] = $nom;
        }
    }
    return $valides;
}

/** Choisit une image de fond au hasard pour les pages intérieures. */
function imageFondAleatoire(): ?string
{
    $pdo = connexionBdd();
    $fonds = listerFonds($pdo);
    $pdo = null; // fermeture de la connexion
    return $fonds ? $fonds[array_rand($fonds)] : null;
}
