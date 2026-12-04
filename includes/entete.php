<?php
/* =====================================================================
   includes/entete.php — Début de page commun à toutes les pages
   ---------------------------------------------------------------------
   Variables à définir AVANT d'inclure ce fichier :
   - $titrePage  : titre de l'onglet
   - $classePage : 'accueil', 'formulaire' ou 'admin' (style de la page)
   - $fondPage   : nom d'une image de img/ pour le fond (facultatif)
   Affiche aussi le bloc compte en haut à droite et les messages.
   ===================================================================== */

$titrePage  = $titrePage  ?? '';
$classePage = $classePage ?? 'formulaire';
$fondPage   = $fondPage   ?? null;
$pageCourante = basename($_SERVER['SCRIPT_NAME'] ?? '');

// Titre de l'onglet : « Connexion | Dictionnaire de citations »
$titreOnglet = ($classePage === 'accueil' || $titrePage === '')
    ? 'Dictionnaire de citations'
    : $titrePage . ' | Dictionnaire de citations';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Un dictionnaire de citations littéraires, enrichi par ses lecteurs.">
<meta name="theme-color" content="#11151d">
<title><?= e($titreOnglet) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.82em' font-size='96' font-family='Georgia' fill='%23e2b764'%3E%C2%AB%3C/text%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500;1,600&family=Karla:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="page-<?= e($classePage) ?>">

<?php if ($fondPage !== null): ?>
<!-- Fond d'écran des pages intérieures (voilé pour rester lisible) -->
<div class="fond-fixe" style="background-image: url('img/<?= e($fondPage) ?>')" aria-hidden="true"></div>
<?php endif; ?>

<!-- ===== Barre du haut : titre du site + bloc compte ===== -->
<header class="barre">
  <?php $baliseTitre = $classePage === 'accueil' ? 'h1' : 'p'; ?>
  <<?= $baliseTitre ?> class="marque">
    <a href="index.php">Dictionnaire de citations</a>
    <small>Les phrases qui restent, choisies par ceux qui les lisent</small>
  </<?= $baliseTitre ?>>

  <nav class="compte" aria-label="Votre compte">
  <?php if (estConnecte()): ?>
    <!-- Personne connectée : nom, liens utiles, déconnexion -->
    <span class="compte-nom">
      Bonjour, <strong><?= e($_SESSION['pseudo']) ?></strong>
      <?php if (estAdmin()): ?><span class="badge-admin">admin</span><?php endif; ?>
    </span>
    <a class="lien-compte" href="ajouter.php"<?= $pageCourante === 'ajouter.php' ? ' aria-current="page"' : '' ?>>Déposer une citation</a>
    <?php if (estAdmin()): ?>
    <a class="lien-compte" href="admin.php"<?= $pageCourante === 'admin.php' ? ' aria-current="page"' : '' ?>>Administration</a>
    <?php endif; ?>
    <!-- La déconnexion passe par un petit formulaire POST protégé par jeton -->
    <form class="form-lien" method="post" action="deconnexion.php">
      <?= champJetonCsrf() ?>
      <button type="submit" class="lien-compte">Se déconnecter</button>
    </form>
  <?php else: ?>
    <!-- Personne non connectée : connexion et inscription -->
    <a class="bouton bouton-principal bouton-petit" href="connexion.php"<?= $pageCourante === 'connexion.php' ? ' aria-current="page"' : '' ?>>Se connecter</a>
    <a class="lien-compte" href="inscription.php"<?= $pageCourante === 'inscription.php' ? ' aria-current="page"' : '' ?>>Créer un compte</a>
  <?php endif; ?>
  </nav>
</header>

<?php
/* ===== Messages flash (succès / erreur) affichés en notification ===== */
$messagesFlash = recupererMessages();
if ($messagesFlash): ?>
<div class="notifications" role="status">
  <?php foreach ($messagesFlash as $message): ?>
  <p class="message message-<?= $message['type'] === 'succes' ? 'succes' : 'erreur' ?>"><?= e($message['texte']) ?></p>
  <?php endforeach; ?>
</div>
<?php endif; ?>
