<?php
/* =====================================================================
   index.php — Page d'accueil
   ÉTAPE 5 du sujet : affichage des citations
   ---------------------------------------------------------------------
   - Zone du haut : une citation qui change toutes les 15 s sur un fond
     d'écran qui change toutes les 10 s (animation : js/script.js).
   - En dessous : toutes les citations, présentées en cartes.
   Les citations ET les noms des fonds viennent de la base : PHP les
   écrit dans des tableaux JavaScript.
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';


/* ---------- 1. Lecture des données dans la base ---------- */

// Connexion avec l'utilisateur MySQL adapté au rôle (visiteur ou admin)
$pdo = connexionBdd();

// Toutes les citations, avec le pseudo du compte qui les a déposées
$requete = $pdo->prepare(
    'SELECT c.id_citation, c.texte, c.auteur, c.date_ajout, u.pseudo
       FROM citations AS c
       INNER JOIN utilisateurs AS u ON u.id_utilisateur = c.id_utilisateur
      ORDER BY c.date_ajout DESC, c.id_citation DESC'
);
$requete->execute();
$listeCitations = $requete->fetchAll();

// Noms des images de fond présentes dans img/
$listeFonds = listerFonds($pdo);

// Fermeture de la connexion
$requete = null;
$pdo = null;


/* ---------- 2. Préparation des tableaux pour le JavaScript ---------- */

// Citation du moment : uniquement texte + auteur, dans un ordre aléatoire
$citationsJs = [];
foreach ($listeCitations as $citation) {
    $citationsJs[] = ['texte' => $citation['texte'], 'auteur' => $citation['auteur']];
}
shuffle($citationsJs);

// Fonds d'écran : chemins complets vers le dossier img/
$fondsJs = [];
foreach ($listeFonds as $nomFichier) {
    $fondsJs[] = 'img/' . $nomFichier;
}

// La première citation et le premier fond sont écrits directement dans
// le HTML : la page reste complète même sans JavaScript.
$premiereCitation = $citationsJs[0] ?? null;
$premierFond      = $fondsJs[0] ?? null;

// Quelques chiffres pour l'en-tête de la liste
$nbCitations = count($listeCitations);
$nbLecteurs  = count(array_unique(array_column($listeCitations, 'pseudo')));


/* ---------- 3. Affichage ---------- */
$titrePage   = 'Accueil';
$classePage  = 'accueil';
$scriptsPage = ['js/script.js'];
require __DIR__ . '/includes/entete.php';
?>

<!-- ===== Zone du haut : citation du moment sur fond photographique ===== -->
<section class="hero" aria-label="Citation du moment">
  <!-- Copie floutée du fond : remplit les bords quand l'image est affichée entière -->
  <div class="hero-flou" id="fondFlou"<?php if ($premierFond !== null): ?> style="background-image: url('<?= e($premierFond) ?>')"<?php endif; ?>></div>

  <!-- Deux calques d'image : on passe de l'un à l'autre en fondu -->
  <img class="fond visible" id="fondA"<?php if ($premierFond !== null): ?> src="<?= e($premierFond) ?>"<?php endif; ?> alt="">
  <img class="fond" id="fondB" alt="">
  <div class="voile"></div>

  <div class="hero-contenu">
    <figure class="citation-du-moment" id="citation">
      <?php if ($premiereCitation !== null): ?>
      <blockquote id="texte"><?= e($premiereCitation['texte']) ?></blockquote>
      <figcaption id="auteur"><?= e($premiereCitation['auteur']) ?></figcaption>
      <?php else: ?>
      <blockquote id="texte">Le dictionnaire attend sa première citation. Ce sera peut-être la vôtre.</blockquote>
      <figcaption id="auteur">La rédaction</figcaption>
      <?php endif; ?>
    </figure>
  </div>

  <div class="hero-pied">
    <a class="lien-descendre" href="#toutes-les-citations">Parcourir les citations</a>
    <!-- Bouton affiché par le JavaScript : met en pause les changements automatiques -->
    <div class="commandes-citation">
  <button type="button" class="bouton-pause" id="boutonPrecedent" aria-label="Citation précédente" hidden>←</button>
  <button type="button" class="bouton-pause" id="boutonPause" aria-pressed="false" hidden>Pause</button>
  <button type="button" class="bouton-pause" id="boutonSuivant" aria-label="Citation suivante" hidden>→</button>
</div>
  </div>
</section>

<!-- ===== ÉTAPE 5 : PHP remplit les tableaux JavaScript depuis la BDD ===== -->
<script>
  const citations = <?= json_encode($citationsJs, JSON_POUR_JS) ?>;
  const fonds = <?= json_encode($fondsJs, JSON_POUR_JS) ?>;
</script>

<!-- ===== Liste de toutes les citations ===== -->
<main class="suite" id="toutes-les-citations">
  <div class="suite-entete">
    <div>
      <h2>Toutes les citations</h2>
      <p>
        <?php if ($nbCitations > 0): ?>
          <?= e(pluriel($nbCitations, 'citation', 'citations')) ?>, choisies par <?= e(pluriel($nbLecteurs, 'lecteur', 'lecteurs')) ?>. Les plus récentes apparaissent en premier.
        <?php else: ?>
          Aucune citation pour le moment.
        <?php endif; ?>
      </p>
    </div>

    <div class="suite-actions">
      <!-- Champ de recherche : affiché par le JavaScript -->
      <div class="recherche" id="zoneRecherche" hidden>
        <label for="filtre" class="visuellement-cache">Rechercher dans les citations</label>
        <input type="search" id="filtre" placeholder="Un auteur, un mot…" autocomplete="off">
      </div>
      <?php if (estConnecte()): ?>
        <a class="bouton bouton-principal" href="ajouter.php">Déposer une citation</a>
      <?php else: ?>
        <a class="bouton bouton-secondaire" href="connexion.php?retour=ajouter.php">Se connecter pour déposer une citation</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($nbCitations > 0): ?>
  <div class="cartes" id="cartes">
    <?php foreach ($listeCitations as $citation): ?>
    <?php
      // Les citations courtes sont composées plus grand : rythme typographique
      $classeCarte = mb_strlen($citation['texte']) < 60 ? 'carte carte-courte' : 'carte';
      // Texte utilisé par la recherche (en minuscules)
      $texteRecherche = mb_strtolower($citation['texte'] . ' ' . $citation['auteur'] . ' ' . $citation['pseudo']);
    ?>
    <article class="<?= $classeCarte ?>" data-recherche="<?= e($texteRecherche) ?>">
      <blockquote class="carte-texte"><?= e($citation['texte']) ?></blockquote>
      <p class="carte-auteur"><?= e($citation['auteur']) ?></p>
      <p class="carte-meta">
        Déposée par <strong><?= e($citation['pseudo']) ?></strong>
        le <time datetime="<?= e(date('Y-m-d', strtotime($citation['date_ajout']))) ?>"><?= e(dateFr($citation['date_ajout'])) ?></time>
      </p>
    </article>
    <?php endforeach; ?>
  </div>
  <p class="vide" id="aucunResultat" hidden>Aucune citation ne correspond à cette recherche. Essayez un autre mot ou un nom d’auteur.</p>
  <?php else: ?>
  <div class="vide">
    <p>Le dictionnaire est encore vide.</p>
    <p><a href="<?= estConnecte() ? 'ajouter.php' : 'connexion.php?retour=ajouter.php' ?>">Déposez la première citation</a>.</p>
  </div>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/pied.php'; ?>
