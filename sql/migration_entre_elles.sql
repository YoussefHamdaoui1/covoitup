-- =====================================================================
-- CovoitUp - Ajout du mode "Entre Elles" sur une base déjà importée
-- (inutile si vous réimportez sql/covoiturage.sql, qui contient déjà ces colonnes)
-- À exécuter dans phpMyAdmin, onglet SQL, base covoitup.
-- =====================================================================

USE covoitup;

ALTER TABLE utilisateur
    ADD COLUMN genre            ENUM('femme','homme') DEFAULT NULL AFTER statut,
    ADD COLUMN mode_entre_elles TINYINT(1) NOT NULL DEFAULT 0       AFTER genre;

ALTER TABLE trajet
    ADD COLUMN entre_elles TINYINT(1) NOT NULL DEFAULT 0 AFTER statut;

-- Genre des comptes de démonstration (les autres membres le renseignent dans "Modifier mon profil")
UPDATE utilisateur SET genre = 'femme' WHERE email IN ('maria@covoitup.ma', 'hanaa@covoitup.ma', 'salma@covoitup.ma');
UPDATE utilisateur SET genre = 'homme' WHERE email IN ('youssef@covoitup.ma', 'adam@covoitup.ma', 'karim@covoitup.ma', 'omar@covoitup.ma');
