/* =====================================================================
   js/script.js — Animation de la page d'accueil
   ---------------------------------------------------------------------
   Les tableaux « citations » et « fonds » sont écrits par index.php à
   partir de la base de données (juste avant le chargement de ce fichier).
   1. la citation change toutes les 15 secondes (fondu)
   2. le fond d'écran change toutes les 10 secondes (fondu enchaîné)
   3. un bouton met les deux en pause
   4. un champ filtre la liste des citations
   ===================================================================== */

(function () {
  "use strict";

  // ---------- 1. Réglages ----------
  const DUREE_CITATION = 15000;   // 15 s entre deux citations
  const DUREE_FOND = 10000;       // 10 s entre deux fonds
  const DUREE_SORTIE = 900;       // durée du fondu de sortie (identique au CSS)

  // Données fournies par PHP (tableaux vides si la page n'en a pas)
  const listeCitations = typeof citations !== "undefined" ? citations : [];
  const listeFonds = typeof fonds !== "undefined" ? fonds.slice() : [];

  // ---------- 2. Les éléments de la page ----------
  const figure = document.getElementById("citation");
  const texte = document.getElementById("texte");
  const auteur = document.getElementById("auteur");
  const calques = [document.getElementById("fondA"), document.getElementById("fondB")];
  const fondFlou = document.getElementById("fondFlou");
  const boutonPause = document.getElementById("boutonPause");

  let iCitation = 0;     // la citation n° 0 est déjà écrite dans le HTML par PHP
  let iFond = 0;         // idem pour le premier fond
  let calqueActif = 0;
  let minuterieCitation = null;
  let minuterieFond = null;
  let enPause = false;

    // ---------- 3. Changer de citation ----------
  function afficherCitation(i) {
    texte.textContent = listeCitations[i].texte;   // textContent : aucun HTML interprété
    auteur.textContent = listeCitations[i].auteur;
  }

  let enTransition = false;   // évite de cliquer 5 fois pendant le fondu

    // Fondu vers la citation n° « indice »
  function afficherAvecFondu(indice) {
    if (enTransition) {
      return;
    }
    enTransition = true;
    figure.classList.add("sortie");
    setTimeout(function () {
      iCitation = indice;
      afficherCitation(iCitation);
      figure.classList.remove("sortie");
      enTransition = false;
    }, DUREE_SORTIE);
  }

  // Avance (pas = 1) ou recule (pas = -1) d'une citation
  function changerCitation(pas) {
    afficherAvecFondu((iCitation + pas + listeCitations.length) % listeCitations.length);
  }

  function citationSuivante() {
    changerCitation(1);   // la minuterie continue d'appeler ce nom
  }

  // ---------- 4. Changer de fond ----------
  // L'image suivante est d'abord préchargée : le fondu ne commence que
  // lorsqu'elle est prête. Une image introuvable est retirée de la liste.
  function fondSuivant() {
    if (listeFonds.length < 2) {
      return;
    }
    const indice = (iFond + 1) % listeFonds.length;
    const chemin = listeFonds[indice];
    const prechargement = new Image();

    prechargement.onload = function () {
      iFond = indice;
      const prochain = 1 - calqueActif;
      calques[prochain].src = chemin;
      calques[prochain].classList.add("visible");
      calques[calqueActif].classList.remove("visible");
      calqueActif = prochain;
      fondFlou.style.backgroundImage = 'url("' + chemin + '")';
    };
    prechargement.onerror = function () {
      listeFonds.splice(indice, 1);
      if (indice <= iFond) {
        iFond = Math.max(0, iFond - 1);
      }
    };
    prechargement.src = chemin;
  }

  // ---------- 5. Démarrage, pause et reprise ----------
  function demarrer() {
    arreter();
    if (listeCitations.length > 1) {
      minuterieCitation = setInterval(citationSuivante, DUREE_CITATION);
    }
    if (listeFonds.length > 1) {
      minuterieFond = setInterval(fondSuivant, DUREE_FOND);
    }
  }

  function arreter() {
    clearInterval(minuterieCitation);
    clearInterval(minuterieFond);
  }

  if (figure && texte && auteur && calques[0] && calques[1] && fondFlou) {
    demarrer();

    // Le bouton pause n'est utile que s'il y a quelque chose qui bouge
    if (boutonPause && (listeCitations.length > 1 || listeFonds.length > 1)) {
      boutonPause.hidden = false;
      boutonPause.addEventListener("click", function () {
        enPause = !enPause;
        boutonPause.setAttribute("aria-pressed", String(enPause));
        boutonPause.textContent = enPause ? "Reprendre" : "Pause";
        if (enPause) {
          arreter();
        } else {
          demarrer();
        }
      });
    }
        const boutonPrecedent = document.getElementById("boutonPrecedent");
    const boutonSuivant = document.getElementById("boutonSuivant");

    function cliquerNavigation(pas) {
      changerCitation(pas);
      if (!enPause) {
        demarrer();   // les 15 s repartent de zéro
      }
    }

    if (boutonPrecedent && boutonSuivant && listeCitations.length > 1) {
      boutonPrecedent.hidden = false;
      boutonSuivant.hidden = false;
      boutonPrecedent.addEventListener("click", function () { cliquerNavigation(-1); });
      boutonSuivant.addEventListener("click", function () { cliquerNavigation(1); });
    }

    // Onglet caché : on arrête tout, on reprend au retour (sauf si en pause)
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) {
        arreter();
      } else if (!enPause) {
        demarrer();
      }
    });
  }

  // ---------- 6. Recherche dans la liste des citations ----------
  const zoneRecherche = document.getElementById("zoneRecherche");
  const champFiltre = document.getElementById("filtre");
  const cartes = document.querySelectorAll(".carte");
  const aucunResultat = document.getElementById("aucunResultat");

  // Minuscules et sans accents : « eluard » trouve « Éluard »
  function normaliser(chaine) {
    return chaine.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
  }

  if (zoneRecherche && champFiltre && cartes.length > 1) {
    zoneRecherche.hidden = false;
    champFiltre.addEventListener("input", function () {
      const terme = normaliser(champFiltre.value.trim());
      let nbVisibles = 0;
      cartes.forEach(function (carte) {
        const correspond = terme === "" || normaliser(carte.dataset.recherche || "").includes(terme);
        carte.hidden = !correspond;
        if (correspond) {
          nbVisibles++;
        }
      });
      if (aucunResultat) {
        aucunResultat.hidden = nbVisibles > 0;
      }
    });
  }

  // ---------- 7. Clic sur une carte : l'afficher en haut ----------
  cartes.forEach(function (carte) {
    carte.addEventListener("click", function () {
      const texteCarte = carte.querySelector(".carte-texte").textContent.trim();
      const auteurCarte = carte.querySelector(".carte-auteur").textContent.trim();

      // Position de cette citation dans le tableau du carrousel
      const indice = listeCitations.findIndex(function (c) {
        return c.texte === texteCarte && c.auteur === auteurCarte;
      });

      if (indice === -1 || enTransition) {
        return;
      }
            afficherAvecFondu(indice);
      window.scrollTo({ top: 0, behavior: "smooth" });   // remonte en douceur
      if (!enPause) {
        demarrer();   // les 15 s repartent de zéro
      }
    });
  });
})();
