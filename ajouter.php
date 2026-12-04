<?php
/* =====================================================================
   ajouter.php — Déposer une citation
   ÉTAPE 4 du sujet : ajout d'une citation via un formulaire
   ---------------------------------------------------------------------
   Réservé aux personnes connectées (visiteur ou admin). La citation est
   publiée immédiatement, sans validation, et garde l'identifiant du
   compte qui l'a déposée.
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';

// Contrôle côté serveur : sans connexion, pas d'ajout possible
exigerConnexion('ajouter.php');

$erreurs = [];
$texte   = '';
$auteur  = '';


/* ---------- Traitement du formulaire ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJetonCsrf('ajouter.php');

    // Lecture et nettoyage des champs
    $texte  = nettoyerCitation(lireChamp('texte'));
    $auteur = nettoyerEspaces(lireChamp('auteur'));
    $erreurs = validerCitation($texte, $auteur);

    if (!$erreurs) {
        /* ----- Étape 4.1 : connexion au serveur MySQL -----
           (équivalent PDO de mysqli_connect)
           connexionBdd() crée l'objet PDO avec l'hôte et le port du serveur
           (includes/config.php) et l'utilisateur MySQL qui correspond au
           rôle en session : « visiteur » ou « admin ».

           ----- Étape 4.2 : sélection de la base -----
           (équivalent PDO de mysqli_select_db)
           Avec PDO, la base est sélectionnée dans la même instruction,
           grâce au paramètre dbname du DSN (voir includes/bdd.php). */
        $pdo = connexionBdd();

        /* ----- Étape 4.3 : requête d'insertion -----
           Requête préparée : les valeurs sont envoyées séparément de la
           requête, ce qui rend l'injection SQL impossible. La date est
           remplie automatiquement par MySQL (DEFAULT CURRENT_TIMESTAMP). */
        $requete = $pdo->prepare(
            'INSERT INTO citations (texte, auteur, id_utilisateur)
             VALUES (:texte, :auteur, :id_utilisateur)'
        );
        $requete->execute([
            'texte'          => $texte,
            'auteur'         => $auteur,
            'id_utilisateur' => $_SESSION['id_utilisateur'], // compte qui dépose
        ]);

        /* ----- Étape 4.4 : fermeture de la connexion -----
           (équivalent PDO de mysqli_close)
           On libère la requête puis l'objet PDO : la connexion se ferme. */
        $requete = null;
        $pdo = null;

        // Retour à l'accueil, où la nouvelle citation apparaît en premier
        ajouterMessage('succes', 'Votre citation est publiée.');
        rediriger('index.php#toutes-les-citations');
    }
}


/* ---------- Affichage du formulaire ---------- */
$titrePage  = 'Déposer une citation';
$classePage = 'formulaire';
$fondPage   = imageFondAleatoire();
require __DIR__ . '/includes/entete.php';
?>

<main class="contenu-centre">
  <div class="panneau panneau-large">
    <h1>Déposer une citation</h1>
    <p class="chapeau">Elle sera publiée tout de suite, sous votre pseudo <strong><?= e($_SESSION['pseudo']) ?></strong>.</p>

    <?php if ($erreurs): ?>
    <div class="message message-erreur" role="alert">
      <div>
        <p>La citation n’a pas été publiée :</p>
        <ul>
          <?php foreach ($erreurs as $texteErreur): ?>
          <li><?= e($texteErreur) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <form class="formulaire" method="post" action="ajouter.php">
      <?= champJetonCsrf() ?>

      <div class="champ">
        <label for="texte">La citation</label>
        <textarea id="texte" name="texte" rows="4" required minlength="3" maxlength="500"
                  placeholder="Il faut cultiver notre jardin."
                  aria-describedby="aide-texte"<?= isset($erreurs['texte']) ? ' aria-invalid="true"' : '' ?>><?= e($texte) ?></textarea>
        <p class="aide" id="aide-texte">500 caractères au maximum. Inutile d’ajouter des guillemets : le site s’en charge.</p>
      </div>

      <div class="champ">
        <label for="auteur">Auteur</label>
        <input type="text" id="auteur" name="auteur" value="<?= e($auteur) ?>"
               required minlength="2" maxlength="100" autocomplete="off"
               placeholder="Voltaire"<?= isset($erreurs['auteur']) ? ' aria-invalid="true"' : '' ?>>
      </div>

      <div class="formulaire-actions">
        <button type="submit" class="bouton bouton-principal">Publier la citation</button>
        <a class="bouton bouton-secondaire" href="index.php">Annuler</a>
      </div>
    </form>
  </div>
</main>

<?php require __DIR__ . '/includes/pied.php'; ?>
