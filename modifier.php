<?php
/* =====================================================================
   modifier.php — Modifier une citation
   ÉTAPE 6 du sujet : modification réservée à l'administrateur
   ---------------------------------------------------------------------
   GET  modifier.php?id=12 → formulaire prérempli
   POST modifier.php       → enregistrement (UPDATE préparé)
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';

// Contrôle côté serveur : seul le rôle admin passe
exigerAdmin();

// Identifiant de la citation : entier strictement positif
$idCitation = filter_var($_POST['id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($idCitation === false) {
    ajouterMessage('erreur', 'Citation introuvable.');
    rediriger('admin.php');
}


/* ---------- 1. Lecture de la citation à modifier ---------- */
$pdo = connexionBdd();
$requete = $pdo->prepare(
    'SELECT c.id_citation, c.texte, c.auteur, c.date_ajout, u.pseudo
       FROM citations AS c
       INNER JOIN utilisateurs AS u ON u.id_utilisateur = c.id_utilisateur
      WHERE c.id_citation = :id'
);
$requete->execute(['id' => $idCitation]);
$citation = $requete->fetch();

if (!$citation) {
    ajouterMessage('erreur', 'Cette citation n’existe plus.');
    rediriger('admin.php');
}

$texte   = $citation['texte'];
$auteur  = $citation['auteur'];
$erreurs = [];


/* ---------- 2. Enregistrement des modifications ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJetonCsrf('modifier.php?id=' . $idCitation);

    $texte   = nettoyerCitation(lireChamp('texte'));
    $auteur  = nettoyerEspaces(lireChamp('auteur'));
    $erreurs = validerCitation($texte, $auteur);

    if (!$erreurs) {
        // Requête de mise à jour préparée
        $requete = $pdo->prepare(
            'UPDATE citations SET texte = :texte, auteur = :auteur WHERE id_citation = :id'
        );
        $requete->execute([
            'texte'  => $texte,
            'auteur' => $auteur,
            'id'     => $idCitation,
        ]);
        $requete = null;
        $pdo = null;

        ajouterMessage('succes', 'Les modifications sont enregistrées.');
        rediriger('admin.php');
    }
}

// Fermeture de la connexion avant l'affichage
$requete = null;
$pdo = null;


/* ---------- 3. Affichage du formulaire ---------- */
$titrePage  = 'Modifier une citation';
$classePage = 'formulaire';
$fondPage   = imageFondAleatoire();
require __DIR__ . '/includes/entete.php';
?>

<main class="contenu-centre">
  <div class="panneau panneau-large">
    <h1>Modifier la citation</h1>
    <p class="chapeau">
      Déposée par <strong><?= e($citation['pseudo']) ?></strong>
      le <?= e(dateFr($citation['date_ajout'])) ?>. Le déposant et la date restent inchangés.
    </p>

    <?php if ($erreurs): ?>
    <div class="message message-erreur" role="alert">
      <div>
        <p>Les modifications n’ont pas été enregistrées :</p>
        <ul>
          <?php foreach ($erreurs as $texteErreur): ?>
          <li><?= e($texteErreur) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <form class="formulaire" method="post" action="modifier.php">
      <?= champJetonCsrf() ?>
      <input type="hidden" name="id" value="<?= (int) $idCitation ?>">

      <div class="champ">
        <label for="texte">La citation</label>
        <textarea id="texte" name="texte" rows="4" required minlength="3" maxlength="500"
                  aria-describedby="aide-texte"<?= isset($erreurs['texte']) ? ' aria-invalid="true"' : '' ?>><?= e($texte) ?></textarea>
        <p class="aide" id="aide-texte">500 caractères au maximum, sans guillemets.</p>
      </div>

      <div class="champ">
        <label for="auteur">Auteur</label>
        <input type="text" id="auteur" name="auteur" value="<?= e($auteur) ?>"
               required minlength="2" maxlength="100" autocomplete="off"<?= isset($erreurs['auteur']) ? ' aria-invalid="true"' : '' ?>>
      </div>

      <div class="formulaire-actions">
        <button type="submit" class="bouton bouton-principal">Enregistrer les modifications</button>
        <a class="bouton bouton-secondaire" href="admin.php">Annuler</a>
      </div>
    </form>
  </div>
</main>

<?php require __DIR__ . '/includes/pied.php'; ?>
