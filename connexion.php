<?php
/* =====================================================================
   connexion.php — Connexion d'un utilisateur
   ---------------------------------------------------------------------
   Vérifie le pseudo et le mot de passe avec password_verify(), puis
   enregistre l'identifiant, le pseudo et le RÔLE dans la session.
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';

// Déjà connecté : inutile de rester ici
if (estConnecte()) {
    rediriger('index.php');
}

// Pages vers lesquelles on peut revenir après la connexion (liste fermée)
const PAGES_RETOUR_AUTORISEES = ['ajouter.php', 'admin.php'];
$retour = $_GET['retour'] ?? $_POST['retour'] ?? '';
if (!is_string($retour) || !in_array($retour, PAGES_RETOUR_AUTORISEES, true)) {
    $retour = '';
}

// Hachage factice : on calcule password_verify même si le pseudo n'existe
// pas, pour que le temps de réponse ne révèle pas les pseudos existants.
const HACHAGE_FACTICE = '$2y$10$EuKbOkpxBK7BYnHXY8c2YuJUOdIJex.7nDox5ZbrN58AsWTzbBtpK';

$erreur = '';
$pseudo = '';


/* ---------- Traitement du formulaire ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJetonCsrf('connexion.php');

    $pseudo     = lireChamp('pseudo');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $motDePasse = is_string($motDePasse) ? $motDePasse : '';

    if ($pseudo === '' || $motDePasse === '') {
        $erreur = 'Renseignez votre pseudo et votre mot de passe.';
    } else {
        // 1. Recherche du compte (requête préparée)
        $pdo = connexionBdd();
        $requete = $pdo->prepare(
            'SELECT id_utilisateur, pseudo, mot_de_passe, role
               FROM utilisateurs
              WHERE pseudo = :pseudo'
        );
        $requete->execute(['pseudo' => $pseudo]);
        $compte = $requete->fetch();
        $requete = null;
        $pdo = null;

        // 2. Vérification du mot de passe haché
        $hachage = $compte ? $compte['mot_de_passe'] : HACHAGE_FACTICE;
        $motDePasseCorrect = password_verify($motDePasse, $hachage);

        if ($compte && $motDePasseCorrect) {
            // 3. Connexion réussie : nouvel identifiant de session (anti-vol de session)
            session_regenerate_id(true);
            unset($_SESSION['jeton_csrf']);
            $_SESSION['id_utilisateur'] = (int) $compte['id_utilisateur'];
            $_SESSION['pseudo']         = $compte['pseudo'];
            $_SESSION['role']           = $compte['role']; // 'visiteur' ou 'admin'

            ajouterMessage('succes', 'Bienvenue, ' . $compte['pseudo'] . '.');
            rediriger($retour !== '' ? $retour : 'index.php');
        }

        // Message volontairement identique pour pseudo ou mot de passe faux
        $erreur = 'Pseudo ou mot de passe incorrect.';
    }
}


/* ---------- Affichage ---------- */
$titrePage  = 'Connexion';
$classePage = 'formulaire';
$fondPage   = imageFondAleatoire();
require __DIR__ . '/includes/entete.php';
?>

<main class="contenu-centre">
  <div class="panneau">
    <h1>Connexion</h1>
    <p class="chapeau">Connectez-vous pour déposer vos citations préférées.</p>

    <?php if ($erreur !== ''): ?>
    <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form class="formulaire" method="post" action="connexion.php">
      <?= champJetonCsrf() ?>
      <?php if ($retour !== ''): ?>
      <input type="hidden" name="retour" value="<?= e($retour) ?>">
      <?php endif; ?>

      <div class="champ">
        <label for="pseudo">Pseudo</label>
        <input type="text" id="pseudo" name="pseudo" value="<?= e($pseudo) ?>"
               autocomplete="username" required autofocus maxlength="30">
      </div>

      <div class="champ">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe"
               autocomplete="current-password" required>
      </div>

      <button type="submit" class="bouton bouton-principal bouton-bloc">Se connecter</button>
    </form>

    <p class="panneau-bas">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
  </div>
</main>

<?php require __DIR__ . '/includes/pied.php'; ?>
