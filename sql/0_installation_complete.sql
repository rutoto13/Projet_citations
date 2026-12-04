-- ==================================================================
--  INSTALLATION EN UN SEUL IMPORT (XAMPP / WAMP / MAMP / Laragon)
--  phpMyAdmin (root) > onglet « Importer » > choisir ce fichier > Importer
--  Crée la base « citations », les tables, les données et les 2 utilisateurs.
-- ==================================================================
CREATE DATABASE IF NOT EXISTS citations CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE citations;
-- =====================================================================
--  Dictionnaire de citations — sql/1_structure_donnees.sql
--  ÉTAPE 1 du sujet : modèle de la base de données
-- ---------------------------------------------------------------------
--  Ce fichier crée les 3 tables et insère les données d'exemple.
--  Il ne contient PAS d'instruction CREATE DATABASE : il s'importe dans
--  une base déjà créée et sélectionnée (en local comme sur alwaysdata,
--  où les bases se créent depuis l'interface d'administration).
--
--  phpMyAdmin : cliquer sur la base à gauche > onglet « Importer ».
--
--  ATTENTION : les DROP TABLE ci-dessous effacent les tables existantes.
--  Ne réimportez pas ce fichier sur un site en service.
-- =====================================================================

SET NAMES utf8mb4;

-- Ordre de suppression : d'abord la table qui contient la clé étrangère
DROP TABLE IF EXISTS citations;
DROP TABLE IF EXISTS images;
DROP TABLE IF EXISTS utilisateurs;


-- ---------------------------------------------------------------------
--  Table utilisateurs : les comptes du site et leur rôle
--  - pseudo unique (la collation _ci rend « Admin » et « admin » identiques)
--  - mot_de_passe : hachage produit par password_hash() (60 caractères
--    aujourd'hui, 255 prévus pour les algorithmes futurs)
--  - role : 'visiteur' par défaut ; seul l'admin a la valeur 'admin'
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs (
    id_utilisateur   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pseudo           VARCHAR(30)  NOT NULL,
    mot_de_passe     VARCHAR(255) NOT NULL,
    role             ENUM('visiteur', 'admin') NOT NULL DEFAULT 'visiteur',
    date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_utilisateurs PRIMARY KEY (id_utilisateur),
    CONSTRAINT uq_utilisateurs_pseudo UNIQUE (pseudo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
--  Table citations : chaque citation garde le compte qui l'a déposée
--  - id_utilisateur : clé étrangère vers utilisateurs (obligatoire)
--  - ON DELETE RESTRICT : impossible de supprimer un compte qui a
--    déposé des citations (la trace du déposant est conservée)
-- ---------------------------------------------------------------------
CREATE TABLE citations (
    id_citation    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    texte          VARCHAR(500) NOT NULL,
    auteur         VARCHAR(100) NOT NULL,
    date_ajout     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur INT UNSIGNED NOT NULL,
    CONSTRAINT pk_citations PRIMARY KEY (id_citation),
    CONSTRAINT fk_citations_utilisateurs
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs (id_utilisateur)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_citations_date (date_ajout)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
--  Table images : uniquement les NOMS des fonds d'écran.
--  Les fichiers eux-mêmes restent dans le dossier img/ du site.
-- ---------------------------------------------------------------------
CREATE TABLE images (
    id_image    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_fichier VARCHAR(100) NOT NULL,
    CONSTRAINT pk_images PRIMARY KEY (id_image),
    CONSTRAINT uq_images_nom UNIQUE (nom_fichier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  Données d'exemple
-- =====================================================================

-- Comptes de test (mots de passe en clair indiqués dans le README) :
--   admin   / Admin#2026    → rôle admin
--   lecteur / Lecteur#2026  → rôle visiteur
-- Les hachages ont été produits avec password_hash(..., PASSWORD_DEFAULT).
INSERT INTO utilisateurs (id_utilisateur, pseudo, mot_de_passe, role, date_inscription) VALUES
(1, 'admin',   '$2y$10$KjHz2wURJesV1ftQW6REjOAiwhUP9/0MKLeTRnidlo49bgF9A8the', 'admin',    '2026-10-01 10:00:00'),
(2, 'lecteur', '$2y$10$lVkIIwvLz9ORW5ZEmLj27uvn7jIEq/6jj6XoI5yTCycnBXNnDVlyG', 'visiteur', '2026-10-03 18:30:00');

-- Citations d'exemple, réparties entre les deux comptes
INSERT INTO citations (texte, auteur, date_ajout, id_utilisateur) VALUES
('La vie est un mystère qu’il faut vivre, et non un problème à résoudre.', 'Gandhi', '2026-10-02 09:00:00', 1),
('On ne voit bien qu’avec le cœur. L’essentiel est invisible pour les yeux.', 'Antoine de Saint-Exupéry', '2026-10-02 09:05:00', 1),
('Ceux qui vivent, ce sont ceux qui luttent.', 'Victor Hugo', '2026-10-02 09:10:00', 1),
('Il faut cultiver notre jardin.', 'Voltaire', '2026-10-02 09:15:00', 1),
('Je pense, donc je suis.', 'René Descartes', '2026-10-02 09:20:00', 1),
('Le cœur a ses raisons que la raison ne connaît point.', 'Blaise Pascal', '2026-10-04 20:12:00', 2),
('Parce que c’était lui, parce que c’était moi.', 'Michel de Montaigne', '2026-10-06 21:40:00', 2),
('Rien ne sert de courir ; il faut partir à point.', 'Jean de La Fontaine', '2026-10-09 08:25:00', 2),
('On n’est pas sérieux, quand on a dix-sept ans.', 'Arthur Rimbaud', '2026-10-15 22:03:00', 2),
('Les vrais paradis sont les paradis qu’on a perdus.', 'Marcel Proust', '2026-10-21 17:48:00', 2),
('Va, je ne te hais point.', 'Pierre Corneille', '2026-11-02 11:30:00', 1),
('Le style est l’homme même.', 'Buffon', '2026-11-14 16:05:00', 2);

-- Noms des images de fond (fichiers à placer dans img/)
INSERT INTO images (nom_fichier) VALUES
('fond1.jpg'), ('fond2.jpg'), ('fond3.jpg'),
('fond4.jpg'), ('fond5.jpg'), ('fond6.jpg'),
('fond7.jpg'), ('fond8.jpg'), ('fond9.jpg');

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

