<?php
/* =====================================================================
   includes/pied.php — Fin de page commune
   ---------------------------------------------------------------------
   Variable facultative : $scriptsPage = liste des fichiers JS à charger
   (ex. : ['js/script.js']). Ils sont chargés avec « defer » : ils
   s'exécutent une fois la page entièrement lue.
   ===================================================================== */

$scriptsPage = $scriptsPage ?? [];
?>
<footer class="pied">
  <p>Dictionnaire de citations, <?= date('Y') ?>. Chaque citation est déposée par un lecteur du site.</p>
</footer>

<?php foreach ($scriptsPage as $fichierScript): ?>
<script src="<?= e($fichierScript) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
