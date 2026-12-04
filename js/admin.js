/* =====================================================================
   js/admin.js — Confirmation avant suppression (page admin.php)
   ---------------------------------------------------------------------
   Chaque bouton « Supprimer » est dans un formulaire .form-suppression.
   Au clic, on bloque l'envoi et on ouvre une boîte de dialogue qui
   rappelle la citation. Le formulaire n'est envoyé qu'après
   confirmation. Si le navigateur ne connaît pas <dialog>, on utilise
   la fenêtre confirm() classique.
   Rappel : la vraie protection reste côté serveur (supprimer.php
   vérifie le rôle admin et le jeton).
   ===================================================================== */

(function () {
  "use strict";

  const dialogue = document.getElementById("dialogueSuppression");
  const extrait = document.getElementById("extraitSuppression");
  const boutonConfirmer = document.getElementById("confirmerSuppression");
  const boutonAnnuler = document.getElementById("annulerSuppression");
  const dialogueDisponible = dialogue && typeof dialogue.showModal === "function";

  let formulaireEnAttente = null;   // formulaire à envoyer si l'on confirme

  // ---------- 1. Interception des formulaires de suppression ----------
  document.querySelectorAll(".form-suppression").forEach(function (formulaire) {
    formulaire.addEventListener("submit", function (evenement) {
      evenement.preventDefault();
      const resume = formulaire.dataset.resume || "";

      if (dialogueDisponible) {
        formulaireEnAttente = formulaire;
        extrait.textContent = resume;
        dialogue.showModal();
        boutonAnnuler.focus();   // le choix le moins risqué a le focus
      } else if (window.confirm("Supprimer définitivement cette citation ?\n\n" + resume)) {
        formulaire.submit();
      }
    });
  });

  // ---------- 2. Boutons de la boîte de dialogue ----------
  if (dialogueDisponible) {
    boutonConfirmer.addEventListener("click", function () {
      if (formulaireEnAttente) {
        boutonConfirmer.disabled = true;   // évite un double envoi
        formulaireEnAttente.submit();      // submit() ne redéclenche pas l'événement
      }
    });

    boutonAnnuler.addEventListener("click", function () {
      dialogue.close();
    });

    // Fermeture (Échap ou Annuler) : on oublie le formulaire en attente
    dialogue.addEventListener("close", function () {
      formulaireEnAttente = null;
    });

    // Clic sur le fond assombri autour de la boîte : on ferme
    dialogue.addEventListener("click", function (evenement) {
      if (evenement.target === dialogue) {
        dialogue.close();
      }
    });
  }
})();
