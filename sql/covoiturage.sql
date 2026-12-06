-- =====================================================================
-- CovoitUp - Application web de covoiturage (Projet 11)
-- ENSA El Jadida - Encadrante : Pr. Hajar Lazar
-- Script de création de la base + données de démonstration
-- À importer dans phpMyAdmin (onglet "Importer") ou en ligne de commande :
--   mysql -u root < sql/covoiturage.sql
-- Les dates des trajets sont calculées par rapport au jour de l'import,
-- pour qu'il y ait toujours des trajets "à venir" pendant la démonstration.
-- =====================================================================

DROP DATABASE IF EXISTS covoitup;
CREATE DATABASE covoitup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE covoitup;

-- ---------------------------------------------------------------------
-- Tables
-- ---------------------------------------------------------------------

CREATE TABLE utilisateur (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(50)  NOT NULL,
    prenom           VARCHAR(50)  NOT NULL,
    email            VARCHAR(120) NOT NULL UNIQUE,              -- RG-01
    telephone        VARCHAR(20)  NOT NULL,
    mot_de_passe     VARCHAR(255) NOT NULL,                     -- hash password_hash()
    photo            VARCHAR(255) DEFAULT NULL,
    description      TEXT         DEFAULT NULL,
    role             ENUM('user','admin') NOT NULL DEFAULT 'user',
    statut           ENUM('actif','suspendu') NOT NULL DEFAULT 'actif',
    genre            ENUM('femme','homme') DEFAULT NULL,         -- mode Entre Elles
    mode_entre_elles TINYINT(1)   NOT NULL DEFAULT 0,             -- 1 = ne voir que les trajets entre femmes
    date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vehicule (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    marque           VARCHAR(50) NOT NULL,
    modele           VARCHAR(50) NOT NULL,
    couleur          VARCHAR(30) NOT NULL,
    nb_places        TINYINT     NOT NULL,
    immatriculation  VARCHAR(20) NOT NULL UNIQUE,
    id_conducteur    INT         NOT NULL,
    FOREIGN KEY (id_conducteur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE trajet (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    ville_depart       VARCHAR(60)  NOT NULL,
    ville_arrivee      VARCHAR(60)  NOT NULL,
    date_heure_depart  DATETIME     NOT NULL,
    nb_places_total    TINYINT      NOT NULL,
    places_disponibles TINYINT      NOT NULL,
    prix_par_passager  DECIMAL(7,2) NOT NULL,
    description        TEXT         DEFAULT NULL,
    statut             ENUM('ouvert','complet','annule','termine') NOT NULL DEFAULT 'ouvert',
    entre_elles        TINYINT(1)   NOT NULL DEFAULT 0,           -- 1 = conductrice + passagères uniquement
    id_conducteur      INT          NOT NULL,
    id_vehicule        INT          DEFAULT NULL,
    date_publication   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_conducteur) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (id_vehicule)   REFERENCES vehicule(id)    ON DELETE SET NULL,
    INDEX idx_recherche (ville_depart, ville_arrivee, date_heure_depart)
) ENGINE=InnoDB;

CREATE TABLE reservation (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nb_places        TINYINT  NOT NULL,
    date_reservation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut           ENUM('en_attente','confirmee','refusee','annulee','terminee') NOT NULL DEFAULT 'en_attente',
    id_passager      INT      NOT NULL,
    id_trajet        INT      NOT NULL,
    FOREIGN KEY (id_passager) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (id_trajet)   REFERENCES trajet(id)      ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE avis (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    note           TINYINT  NOT NULL CHECK (note BETWEEN 1 AND 5),
    commentaire    TEXT     DEFAULT NULL,
    date_avis      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_reservation INT      NOT NULL,
    id_auteur      INT      NOT NULL,
    id_cible       INT      NOT NULL,
    -- RG-10 : un seul avis par auteur et par réservation (passager -> conducteur, conducteur -> passager)
    UNIQUE KEY uq_avis_resa_auteur (id_reservation, id_auteur),
    FOREIGN KEY (id_reservation) REFERENCES reservation(id) ON DELETE CASCADE,
    FOREIGN KEY (id_auteur)      REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (id_cible)       REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE signalement (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    motif                VARCHAR(60) NOT NULL,
    description          TEXT        DEFAULT NULL,
    date_signalement     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut               ENUM('ouvert','traite') NOT NULL DEFAULT 'ouvert',
    id_auteur            INT         NOT NULL,
    id_utilisateur_cible INT         DEFAULT NULL,
    id_trajet_cible      INT         DEFAULT NULL,
    FOREIGN KEY (id_auteur)            REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (id_utilisateur_cible) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (id_trajet_cible)      REFERENCES trajet(id)      ON DELETE CASCADE
) ENGINE=InnoDB;

-- Bonus : notifications internes (réservation confirmée, refusée, etc.)
CREATE TABLE notification (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur    INT          NOT NULL,
    message           VARCHAR(255) NOT NULL,
    lien              VARCHAR(255) DEFAULT NULL,
    lu                TINYINT(1)   NOT NULL DEFAULT 0,
    date_notification DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Données de démonstration
-- Admin      : admin@covoitup.ma   / Admin123!
-- Autres     : <prenom>@covoitup.ma / Test1234
-- ---------------------------------------------------------------------

INSERT INTO utilisateur (id, nom, prenom, email, telephone, mot_de_passe, description, role, statut) VALUES
(1, 'CovoitUp',  'Admin',   'admin@covoitup.ma',   '0600000000', '$2y$10$VRryqX/6dEmam0tIm0DwQ.r0ResBF.oftG1.7ni6KDx1RD/apMnDe', 'Administrateur de la plateforme.', 'admin', 'actif'),
(2, 'Hamdaoui',  'Youssef', 'youssef@covoitup.ma', '0611223344', '$2y$10$5/aaoSfMU5i4vDEdTxk8Luoq6qWk15ZaysjUa3lOXdIHW8aFBQPxK', 'Étudiant à l''ENSA El Jadida, je fais souvent El Jadida - Casablanca le week-end.', 'user', 'actif'),
(3, 'Haddouch',  'Maria',   'maria@covoitup.ma',   '0622334455', '$2y$10$5/aaoSfMU5i4vDEdTxk8Luoq6qWk15ZaysjUa3lOXdIHW8aFBQPxK', 'Conductrice prudente, musique douce et bonne humeur.', 'user', 'actif'),
(4, 'Hajouni',   'Hanaa',   'hanaa@covoitup.ma',   '0633445566', '$2y$10$5/aaoSfMU5i4vDEdTxk8Luoq6qWk15ZaysjUa3lOXdIHW8aFBQPxK', 'Je cherche des trajets pour rentrer chez moi le vendredi.', 'user', 'actif'),
(5, 'Gharbal',   'Adam',    'adam@covoitup.ma',    '0644556677', '$2y$10$5/aaoSfMU5i4vDEdTxk8Luoq6qWk15ZaysjUa3lOXdIHW8aFBQPxK', 'Passager ponctuel.', 'user', 'actif'),
(6, 'Benali',    'Karim',   'karim@covoitup.ma',   '0655667788', '$2y$10$5/aaoSfMU5i4vDEdTxk8Luoq6qWk15ZaysjUa3lOXdIHW8aFBQPxK', 'Je travaille à Rabat, trajets réguliers depuis Casablanca.', 'user', 'actif'),
(7, 'Idrissi',   'Salma',   'salma@covoitup.ma',   '0666778899', '$2y$10$5/aaoSfMU5i4vDEdTxk8Luoq6qWk15ZaysjUa3lOXdIHW8aFBQPxK', 'Voyages entre Rabat, Fès et le Nord.', 'user', 'actif'),
(8, 'Tazi',      'Omar',    'omar@covoitup.ma',    '0677889900', '$2y$10$5/aaoSfMU5i4vDEdTxk8Luoq6qWk15ZaysjUa3lOXdIHW8aFBQPxK', NULL, 'user', 'actif');

INSERT INTO vehicule (id, marque, modele, couleur, nb_places, immatriculation, id_conducteur) VALUES
(1, 'Dacia',   'Logan',  'Gris',  5, '12345-A-6',  2),
(2, 'Renault', 'Clio',   'Blanc', 5, '23456-B-8',  3),
(3, 'Peugeot', '208',    'Noir',  5, '34567-D-1',  6),
(4, 'Hyundai', 'Tucson', 'Bleu',  5, '45678-H-26', 7);

INSERT INTO trajet (id, ville_depart, ville_arrivee, date_heure_depart, nb_places_total, places_disponibles, prix_par_passager, description, statut, id_conducteur, id_vehicule) VALUES
(1,  'El Jadida',  'Casablanca', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 10 DAY), '08:00:00'), 4, 2, 40,  'Départ devant l''ENSA, arrivée gare Casa Voyageurs.', 'termine', 2, 1),
(2,  'Casablanca', 'Rabat',      TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY),  '18:00:00'), 3, 2, 60,  'Par l''autoroute, arrêt possible à Mohammedia.', 'termine', 6, 3),
(3,  'El Jadida',  'Casablanca', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '08:00:00'), 4, 3, 40,  'Départ devant l''ENSA El Jadida. Un petit bagage par personne.', 'ouvert', 2, 1),
(4,  'El Jadida',  'Marrakech',  TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '07:30:00'), 3, 3, 120, 'Pause café à Settat.', 'ouvert', 3, 2),
(5,  'Casablanca', 'Rabat',      TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '18:00:00'), 2, 1, 60,  'Trajet du soir après le travail.', 'ouvert', 6, 3),
(6,  'Rabat',      'Fès',        TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '09:00:00'), 3, 3, 100, 'Voiture climatisée, non-fumeur.', 'ouvert', 7, 4),
(7,  'Casablanca', 'El Jadida',  TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '17:30:00'), 4, 4, 40,  'Retour du week-end, départ Casa Port.', 'ouvert', 2, 1),
(8,  'Marrakech',  'Agadir',     TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '10:00:00'), 3, 3, 110, NULL, 'ouvert', 3, 2),
(9,  'El Jadida',  'Rabat',      TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '06:45:00'), 3, 3, 80,  'Départ tôt, arrivée avant 9 h.', 'ouvert', 6, 3),
(10, 'Tanger',     'Tétouan',    TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '14:00:00'), 3, 3, 30,  NULL, 'ouvert', 7, 4),
(11, 'El Jadida',  'Casablanca', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '10:00:00'), 3, 3, 40,  'Trajet entre filles, départ devant la fac.', 'ouvert', 3, 2);

-- Mode Entre Elles : genre des membres, Hanaa a activé le mode,
-- trajets 4, 10 et 11 réservés aux femmes (conductrices Maria et Salma)
UPDATE utilisateur SET genre = 'femme' WHERE id IN (3, 4, 7);
UPDATE utilisateur SET genre = 'homme' WHERE id IN (2, 5, 6, 8);
UPDATE utilisateur SET mode_entre_elles = 1 WHERE id = 4;
UPDATE trajet SET entre_elles = 1 WHERE id IN (4, 10, 11);

INSERT INTO reservation (id, nb_places, date_reservation, statut, id_passager, id_trajet) VALUES
(1, 1, DATE_SUB(NOW(), INTERVAL 14 DAY), 'terminee',   4, 1),
(2, 1, DATE_SUB(NOW(), INTERVAL 13 DAY), 'terminee',   5, 1),
(3, 1, DATE_SUB(NOW(), INTERVAL 7 DAY),  'terminee',   4, 2),
(4, 1, DATE_SUB(NOW(), INTERVAL 1 DAY),  'confirmee',  5, 3),
(5, 2, DATE_SUB(NOW(), INTERVAL 1 DAY),  'en_attente', 4, 4),
(6, 1, DATE_SUB(NOW(), INTERVAL 2 DAY),  'confirmee',  8, 5),
(7, 1, DATE_SUB(NOW(), INTERVAL 2 DAY),  'refusee',    5, 6),
(8, 1, DATE_SUB(NOW(), INTERVAL 3 DAY),  'annulee',    8, 3),
(9, 1, NOW(),                            'en_attente', 7, 3);

INSERT INTO avis (note, commentaire, id_reservation, id_auteur, id_cible) VALUES
(5, 'Très ponctuel et conduite agréable, je recommande !', 1, 4, 2),
(4, 'Bon trajet, voiture propre.',                         2, 5, 2),
(5, 'Karim est très sympa, trajet rapide.',                3, 4, 6),
(5, 'Hanaa était à l''heure au point de rendez-vous, merci !', 1, 2, 4);

INSERT INTO signalement (motif, description, statut, id_auteur, id_utilisateur_cible, id_trajet_cible) VALUES
('Comportement inapproprié', 'Annulation au dernier moment sans prévenir.', 'ouvert', 2, 8, NULL),
('Annonce incorrecte',       'Le prix affiché ne correspond pas à ce qui a été demandé.', 'traite', 5, NULL, 2);

INSERT INTO notification (id_utilisateur, message, lien, lu) VALUES
(5, 'Votre réservation El Jadida → Casablanca a été confirmée.', 'reservations/mes_reservations.php', 0),
(5, 'Votre réservation Rabat → Fès a été refusée.',               'reservations/mes_reservations.php', 0),
(2, 'Nouvelle demande de réservation pour El Jadida → Casablanca.', 'reservations/gerer.php', 0),
(3, 'Nouvelle demande de réservation pour El Jadida → Marrakech.',  'reservations/gerer.php', 0);
