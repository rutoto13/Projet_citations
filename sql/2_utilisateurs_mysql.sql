-- =====================================================================
--  Dictionnaire de citations — sql/2_utilisateurs_mysql.sql
--  ÉTAPE 3 du sujet : « deuxième BDD avec des droits différents »
-- ---------------------------------------------------------------------
--  Deux utilisateurs MySQL accèdent à la MÊME base, avec des privilèges
--  différents. Le site choisit l'un ou l'autre selon le rôle en session
--  (voir includes/bdd.php).
--
--  citations_visiteur : visiteurs anonymes et comptes « visiteur »
--      - lire les citations, les comptes (connexion) et les images
--      - ajouter une citation (colonnes texte, auteur, id_utilisateur)
--      - créer un compte (colonnes pseudo, mot_de_passe uniquement :
--        la colonne role prend donc TOUJOURS sa valeur par défaut
--        'visiteur', même en cas de faille dans le code PHP)
--      - aucun UPDATE, aucun DELETE
--
--  citations_admin : compte « admin » uniquement
--      - tous les droits sur la base
--
--  PARTIE A : en local (XAMPP, WAMP, MAMP, Laragon...), à exécuter dans
--             phpMyAdmin connecté en root, onglet « SQL ».
--  PARTIE B : sur alwaysdata (voir aussi le README, section 5).
--
--  Les mots de passe ci-dessous doivent être identiques à ceux de
--  includes/config.php. Changez-les dans les deux fichiers.
-- =====================================================================


-- =====================================================================
--  PARTIE A — EN LOCAL (base nommée « citations »)
-- =====================================================================

-- 1. Création des deux utilisateurs MySQL
CREATE USER IF NOT EXISTS 'citations_visiteur'@'localhost' IDENTIFIED BY 'Mdp-Visiteur-A-Changer';
CREATE USER IF NOT EXISTS 'citations_admin'@'localhost'    IDENTIFIED BY 'Mdp-Admin-A-Changer';

-- 2. Droits de l'utilisateur visiteur : le strict nécessaire
--    a) consulter les citations / en ajouter une
GRANT SELECT ON citations.citations TO 'citations_visiteur'@'localhost';
GRANT INSERT (texte, auteur, id_utilisateur) ON citations.citations TO 'citations_visiteur'@'localhost';
--    b) se connecter (lecture des comptes) / créer un compte
GRANT SELECT ON citations.utilisateurs TO 'citations_visiteur'@'localhost';
GRANT INSERT (pseudo, mot_de_passe) ON citations.utilisateurs TO 'citations_visiteur'@'localhost';
--    c) lire les noms des images de fond
GRANT SELECT ON citations.images TO 'citations_visiteur'@'localhost';

-- 3. Droits de l'utilisateur administrateur : tous les droits sur la base
GRANT ALL PRIVILEGES ON citations.* TO 'citations_admin'@'localhost';

-- 4. Vérification (affiche les droits accordés)
SHOW GRANTS FOR 'citations_visiteur'@'localhost';
SHOW GRANTS FOR 'citations_admin'@'localhost';


-- =====================================================================
--  PARTIE B — SUR ALWAYSDATA (à décommenter et adapter)
-- ---------------------------------------------------------------------
--  Sur alwaysdata, on ne peut pas faire CREATE USER en SQL : les deux
--  utilisateurs se créent dans l'interface (Bases de données > MySQL >
--  Utilisateurs). Leur nom commence obligatoirement par le nom du compte.
--  Exemple ci-dessous avec un compte nommé « moncompte » :
--     base        : moncompte_citations
--     visiteur    : moncompte_visiteur  (interface : « Aucun droit »)
--     admin       : moncompte_admin     (interface : « Tous les droits »)
--
--  Ensuite, dans phpMyAdmin connecté avec l'utilisateur principal du
--  compte, exécuter les GRANT ci-dessous (remplacer « moncompte »).
--  Si MySQL répond « Access denied » (#1044 ou #1142), l'hébergeur
--  n'autorise pas les GRANT : suivre la solution de repli du README.
--
--  Attention : si vous revalidez plus tard l'utilisateur visiteur dans
--  l'interface d'alwaysdata, ses droits sont remis à ceux de l'interface.
-- =====================================================================

-- GRANT SELECT ON moncompte_citations.citations TO 'moncompte_visiteur'@'%';
-- GRANT INSERT (texte, auteur, id_utilisateur) ON moncompte_citations.citations TO 'moncompte_visiteur'@'%';
-- GRANT SELECT ON moncompte_citations.utilisateurs TO 'moncompte_visiteur'@'%';
-- GRANT INSERT (pseudo, mot_de_passe) ON moncompte_citations.utilisateurs TO 'moncompte_visiteur'@'%';
-- GRANT SELECT ON moncompte_citations.images TO 'moncompte_visiteur'@'%';
-- SHOW GRANTS FOR 'moncompte_visiteur'@'%';
