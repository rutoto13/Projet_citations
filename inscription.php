<?php
/* =====================================================================
   inscription.php — Création d'un compte
   ---------------------------------------------------------------------
   - Le mot de passe est haché avec password_hash() avant l'enregistrement.
   - Le rôle n'est JAMAIS envoyé par le formulaire ni écrit par le code :
     la base applique sa valeur par défaut 'visiteur'. L'utilisateur
     MySQL visiteur n'a d'ailleurs le droit d'insérer que les colonnes
     pseudo et mot_de_passe.
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';

// Déjà connecté : inutile de créer un compte
if (estConnecte()) {
    rediriger('index.php');
}

$erreurs  = [];
$pseudo   = '';
$nouvelId = 0;


/* ---------- Traitement du formulaire ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJetonCsrf('inscription.php');

    $pseudo       = lireChamp('pseudo');
    $motDePasse   = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
    $confirmation = is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '';

    // 1. Vérification des champs
    if (!preg_match('/^[\p{L}\p{N}_.-]{3,30}$/u', $pseudo)) {
        $erreurs['pseudo'] = 'Le pseudo doit faire de 3 à 30 caractères : lettres, chiffres, point, tiret ou tiret bas.';
    }
    if (mb_strlen($motDePasse) < 8) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit faire au moins 8 caractères.';
    } elseif (strlen($motDePasse) > 72) {
        // Limite de l'algorithme bcrypt utilisé par password_hash()
        $erreurs['mot_de_passe'] = 'Le mot de passe est trop long (72 caractères au maximum).';
    }
    if ($confirmation !== $motDePasse) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    if (!$erreurs) {
        $pdo = connexionBdd();

        // 2. Le pseudo est-il libre ?
        $requete = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE pseudo = :pseudo');
        $requete->execute(['pseudo' => $pseudo]);
        if ($requete->fetch()) {
            $erreurs['pseudo'] = 'Ce pseudo est déjà pris. Choisissez-en un autre.';
        } else {
            // 3. Création du compte : seuls le pseudo et le hachage sont insérés,
            //    le rôle prend la valeur par défaut 'visiteur'.
            $requete = $pdo->prepare(
                'INSERT INTO utilisateurs (pseudo, mot_de_passe) VALUES (:pseudo, :mot_de_passe)'
            );
            try {
                $requete->execute([
                    'pseudo'       => $pseudo,
                    'mot_de_passe' => password_hash($motDePasse, PASSWORD_DEFAULT),
                ]);
                $nouvelId = (int) $pdo->lastInsertId();
            } catch (PDOException $exception) {
                // 23000 = doublon (deux inscriptions simultanées avec le même pseudo)
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $erreurs['pseudo'] = 'Ce pseudo est déjà pris. Choisissez-en un autre.';
            }
        }
        $requete = null;
        $pdo = null;

        // 4. Connexion automatique du nouveau compte
        if (!$erreurs) {
            session_regenerate_id(true);
            unset($_SESSION['jeton_csrf']);
            $_SESSION['id_utilisateur'] = $nouvelId;
            $_SESSION['pseudo']         = $pseudo;
            $_SESSION['role']           = 'visiteur';

            ajouterMessage('succes', 'Compte créé. Bienvenue, ' . $pseudo . ' !');
            rediriger('index.php');
        }
    }
}


/* ---------- Affichage ---------- */
$titrePage  = 'Créer un compte';
$classePage = 'formulaire';
$fondPage   = imageFondAleatoire();
require __DIR__ . '/includes/entete.php';
?>

<main class="contenu-centre">
  <div class="panneau">
    <h1>Créer un compte</h1>
    <p class="chapeau">Un compte suffit pour déposer des citations. Elles sont publiées aussitôt, sous votre pseudo.</p>

    <?php if ($erreurs): ?>
    <div class="message message-erreur" role="alert">
      <div>
        <p>Le compte n’a pas été créé :</p>
        <ul>
          <?php foreach ($erreurs as $texteErreur): ?>
          <li><?= e($texteErreur) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <form class="formulaire" method="post" action="inscription.php">
      <?= champJetonCsrf() ?>

      <div class="champ">
        <label for="pseudo">Pseudo</label>
        <input type="text" id="pseudo" name="pseudo" value="<?= e($pseudo) ?>"
               autocomplete="username" required minlength="3" maxlength="30"
               aria-describedby="aide-pseudo"<?= isset($erreurs['pseudo']) ? ' aria-invalid="true"' : '' ?>>
        <p class="aide" id="aide-pseudo">De 3 à 30 caractères. Il apparaîtra sous vos citations.</p>
      </div>

      <div class="champ">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe"
               autocomplete="new-password" required minlength="8"
               aria-describedby="aide-mdp"<?= isset($erreurs['mot_de_passe']) ? ' aria-invalid="true"' : '' ?>>
        <p class="aide" id="aide-mdp">8 caractères au minimum.</p>
      </div>

      <div class="champ">
        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation"
               autocomplete="new-password" required minlength="8"<?= isset($erreurs['confirmation']) ? ' aria-invalid="true"' : '' ?>>
      </div>

      <button type="submit" class="bouton bouton-principal bouton-bloc">Créer mon compte</button>
    </form>

    <p class="panneau-bas">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
  </div>
</main>

<?php require __DIR__ . '/includes/pied.php'; ?>
