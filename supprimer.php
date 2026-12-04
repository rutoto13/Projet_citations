<?php
/* =====================================================================
   supprimer.php — Supprimer une citation
   ÉTAPE 6 du sujet : suppression réservée à l'administrateur
   ---------------------------------------------------------------------
   Reçoit uniquement des requêtes POST (bouton « Supprimer » de
   admin.php, après confirmation), jamais un simple lien : un lien
   piégé ne peut donc pas supprimer une citation.
   ===================================================================== */

require_once __DIR__ . '/includes/fonctions.php';

// Contrôle côté serveur : seul le rôle admin passe
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('admin.php');
}
verifierJetonCsrf('admin.php');

// Identifiant de la citation : entier strictement positif
$idCitation = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($idCitation === false) {
    ajouterMessage('erreur', 'Citation introuvable.');
    rediriger('admin.php');
}

// Requête de suppression préparée (utilisateur MySQL admin)
$pdo = connexionBdd();
$requete = $pdo->prepare('DELETE FROM citations WHERE id_citation = :id');
$requete->execute(['id' => $idCitation]);
$nbSupprimees = $requete->rowCount();
$requete = null;
$pdo = null;

if ($nbSupprimees === 1) {
    ajouterMessage('succes', 'La citation est supprimée.');
} else {
    ajouterMessage('erreur', 'Cette citation avait déjà été supprimée.');
}
rediriger('admin.php');
