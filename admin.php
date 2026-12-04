<?php
/* =====================================================================
   admin.php — Administration des citations
   ÉTAPE 6 du sujet : modification et suppression (réservées à l'admin)
   ---------------------------------------------------------------------
   CRUD complet :
   - Créer    : bouton « Ajouter une citation » → ajouter.php
   - Lire     : tableau ci-dessous
   - Modifier : modifier.php
   - Supprimer: supprimer.php (formulaire POST + confirmation)
   La connexion utilise l'utilisateur MySQL admin (tous les droits).
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';

// Contrôle côté serveur : seul le rôle admin passe
exigerAdmin();


/* ---------- Lecture des citations et du nombre de comptes ---------- */
$pdo = connexionBdd();

$requete = $pdo->prepare(
    'SELECT c.id_citation, c.texte, c.auteur, c.date_ajout, u.pseudo
       FROM citations AS c
       INNER JOIN utilisateurs AS u ON u.id_utilisateur = c.id_utilisateur
      ORDER BY c.date_ajout DESC, c.id_citation DESC'
);
$requete->execute();
$listeCitations = $requete->fetchAll();

$requete = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs');
$requete->execute();
$nbComptes = (int) $requete->fetchColumn();

$requete = null;
$pdo = null;


/* ---------- Affichage ---------- */
$titrePage   = 'Administration';
$classePage  = 'admin';
$fondPage    = imageFondAleatoire();
$scriptsPage = ['js/admin.js'];
require __DIR__ . '/includes/entete.php';
?>

<main class="contenu-admin">
  <div class="panneau panneau-admin">
    <div class="admin-entete">
      <div>
        <h1>Administration</h1>
        <p class="chapeau">
          <?= e(pluriel(count($listeCitations), 'citation publiée', 'citations publiées')) ?>,
          <?= e(pluriel($nbComptes, 'compte inscrit', 'comptes inscrits')) ?>.
        </p>
      </div>
      <a class="bouton bouton-principal" href="ajouter.php">Ajouter une citation</a>
    </div>

    <?php if ($listeCitations): ?>
    <div class="tableau-conteneur">
      <table class="tableau">
        <caption class="visuellement-cache">Liste des citations, de la plus récente à la plus ancienne</caption>
        <thead>
          <tr>
            <th scope="col">N°</th>
            <th scope="col">Citation</th>
            <th scope="col">Déposée par</th>
            <th scope="col">Date</th>
            <th scope="col"><span class="visuellement-cache">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($listeCitations as $citation): ?>
          <?php
            // Résumé affiché dans la confirmation de suppression
            $resume = mb_strimwidth($citation['texte'], 0, 140, '…') . ' (' . $citation['auteur'] . ')';
          ?>
          <tr>
            <td class="colonne-id" data-label="N°"><?= (int) $citation['id_citation'] ?></td>
            <td data-label="Citation">
              <p class="tableau-citation"><?= e($citation['texte']) ?></p>
              <p class="tableau-auteur"><?= e($citation['auteur']) ?></p>
            </td>
            <td data-label="Déposée par"><?= e($citation['pseudo']) ?></td>
            <td data-label="Date" class="colonne-date">
              <time datetime="<?= e(date('Y-m-d', strtotime($citation['date_ajout']))) ?>"><?= e(dateFr($citation['date_ajout'])) ?></time>
            </td>
            <td>
              <div class="tableau-actions">
                <a class="bouton bouton-secondaire bouton-petit"
                   href="modifier.php?id=<?= (int) $citation['id_citation'] ?>">Modifier</a>

                <!-- Suppression : POST + jeton ; admin.js demande confirmation -->
                <form class="form-suppression" method="post" action="supprimer.php"
                      data-resume="<?= e($resume) ?>">
                  <?= champJetonCsrf() ?>
                  <input type="hidden" name="id" value="<?= (int) $citation['id_citation'] ?>">
                  <button type="submit" class="bouton bouton-danger bouton-petit">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="vide">
      <p>Aucune citation pour le moment.</p>
      <p><a href="ajouter.php">Ajouter la première citation</a>.</p>
    </div>
    <?php endif; ?>
  </div>
</main>

<!-- Boîte de confirmation de suppression (ouverte par js/admin.js) -->
<dialog class="dialogue" id="dialogueSuppression" aria-labelledby="titreDialogue">
  <div class="dialogue-contenu">
    <h2 id="titreDialogue">Supprimer cette citation ?</h2>
    <blockquote id="extraitSuppression"></blockquote>
    <p class="aide">La suppression est définitive.</p>
    <div class="formulaire-actions">
      <button type="button" class="bouton bouton-secondaire" id="annulerSuppression">Annuler</button>
      <button type="button" class="bouton bouton-danger-plein" id="confirmerSuppression">Supprimer la citation</button>
    </div>
  </div>
</dialog>

<?php require __DIR__ . '/includes/pied.php'; ?>
