-- =====================================================================
-- Miaro — Données de démonstration
-- Mot de passe de tous les comptes de démonstration : Miaro2026!
-- =====================================================================

-- ---------------------------------------------------------------------
-- Comptes : un par rôle, plus un compte inscrit en attente d'activation
-- ---------------------------------------------------------------------
INSERT INTO users (id, name, email, password_hash, role, is_active) VALUES
    (1, 'Dr Hery Rasoanaivo', 'veto@miaro.mg', '$2y$10$bewtxmpCrDxVTR0LEgwB3.JyteR2EA1wf.CC8TCHqsAKUkPkdsCr6', 'manager', 1),
    (2, 'Fanja Rakotomalala', 'accueil@miaro.mg', '$2y$10$bewtxmpCrDxVTR0LEgwB3.JyteR2EA1wf.CC8TCHqsAKUkPkdsCr6', 'user', 1),
    (3, 'Tiana Andriamanana', 'admin@miaro.mg', '$2y$10$bewtxmpCrDxVTR0LEgwB3.JyteR2EA1wf.CC8TCHqsAKUkPkdsCr6', 'admin', 1),
    (4, 'Mamy Randrianarisoa', 'mamy.r@gmail.com', '$2y$10$bewtxmpCrDxVTR0LEgwB3.JyteR2EA1wf.CC8TCHqsAKUkPkdsCr6', NULL, 0);

-- Comptes de démonstration : adresses déjà vérifiées
UPDATE users SET email_verified_at = datetime('now');

-- ---------------------------------------------------------------------
-- Catalogue
-- ---------------------------------------------------------------------
INSERT INTO categories (id, name) VALUES
    (1, 'Consultations'),
    (2, 'Vaccins'),
    (3, 'Chirurgie'),
    (4, 'Médicaments');

-- « Visite à domicile » est inactif : il n'apparaît plus dans les tarifs ni dans les formulaires.
INSERT INTO products (id, category_id, name, unit_price, is_active) VALUES
    (1, 1, 'Consultation générale', 20000, 1),
    (2, 1, 'Consultation d''urgence', 40000, 1),
    (3, 1, 'Visite à domicile', 50000, 0),
    (4, 2, 'Vaccin antirabique', 25000, 1),
    (5, 2, 'Vaccin CHPPiL (chien)', 35000, 1),
    (6, 2, 'Vaccin typhus-coryza (chat)', 30000, 1),
    (7, 2, 'Vaccin Newcastle (volaille, par dose)', 2000, 1),
    (8, 3, 'Castration (chat)', 80000, 1),
    (9, 3, 'Stérilisation (chienne)', 150000, 1),
    (10, 3, 'Suture de plaie', 45000, 1),
    (11, 4, 'Vermifuge (comprimé)', 5000, 1),
    (12, 4, 'Antibiotique injectable', 15000, 1),
    (13, 4, 'Pipette antipuces', 12000, 1);

-- ---------------------------------------------------------------------
-- Propriétaires : 25, dont le dernier supprimé logiquement
-- (24 visibles = 3 pages de 10)
-- ---------------------------------------------------------------------
INSERT INTO customers (id, last_name, first_name, phone, address, deleted_at) VALUES
    (1, 'Rakoto', 'Jean', '0341122334', 'Analakely, Antananarivo', NULL),
    (2, 'Rabe', 'Voahangy', '0332233445', 'Ankorondrano, Antananarivo', NULL),
    (3, 'Randria', 'Faly', '0323344556', 'Ambohijatovo, Antananarivo', NULL),
    (4, 'Rasoa', 'Lalao', '0344455667', 'Isotry, Antananarivo', NULL),
    (5, 'Andrianjafy', 'Toky', '0335566778', 'Ivandry, Antananarivo', NULL),
    (6, 'Razafy', 'Nirina', '0346677889', 'Ampefiloha, Antananarivo', NULL),
    (7, 'Rakotonirina', 'Hanta', '0327788990', 'Andravoahangy, Antananarivo', NULL),
    (8, 'Ramaroson', 'Solo', '0348899001', 'Ankadifotsy, Antananarivo', NULL),
    (9, 'Ravelo', 'Mialy', '0339900112', 'Mahamasina, Antananarivo', NULL),
    (10, 'Rajaonarison', 'Andry', '0341010101', 'Ambanidia, Antananarivo', NULL),
    (11, 'Rakotoarisoa', 'Lova', '0322020202', 'Antanimena, Antananarivo', NULL),
    (12, 'Rasolofo', 'Haingo', '0343030303', 'Ampasampito, Antananarivo', NULL),
    (13, 'Randriamanana', 'Ony', '0334040404', 'Itaosy, Antananarivo', NULL),
    (14, 'Razanakoto', 'Fetra', '0345050505', 'Talatamaty, Antananarivo', NULL),
    (15, 'Ratsimba', 'Zo', '0326060606', 'Ivato, Antananarivo', NULL),
    (16, 'Rakotovao', 'Nomena', '0347070707', 'Ambohimanarina, Antananarivo', NULL),
    (17, 'Rasoarimanana', 'Tahina', '0338080808', 'Anosibe, Antananarivo', NULL),
    (18, 'Andriamihaja', 'Rado', '0349090909', 'Ankatso, Antananarivo', NULL),
    (19, 'Ranaivo', 'Sitraka', '0321112131', 'Ambatobe, Antananarivo', NULL),
    (20, 'Rabearisoa', 'Fanilo', '0341415161', 'Andraharo, Antananarivo', NULL),
    (21, 'Rakotomanga', 'Tojo', '0331718191', 'Alarobia, Antananarivo', NULL),
    (22, 'Ralambo', 'Malala', '0342021222', 'Antsahabe, Antananarivo', NULL),
    (23, 'Rafidison', 'Herizo', '0322324252', 'Ampandrana, Antananarivo', NULL),
    (24, 'Razafindrabe', 'Mirana', '0342627282', 'Behoririka, Antananarivo', NULL),
    (25, 'Ramanantsoa', 'Hasina', '0332930313', 'Andohalo, Antananarivo', datetime('now', '-5 days'));

-- ---------------------------------------------------------------------
-- Animaux : 30, plusieurs espèces ; Kiki (30) appartient au propriétaire
-- supprimé et n'a pas d'autre propriétaire : il est masqué lui aussi
-- ---------------------------------------------------------------------
INSERT INTO animals (id, name, species, breed, sex, birth_date, deleted_at) VALUES
    (1, 'Rex', 'chien', 'Berger allemand', 'M', '2021-03-14', NULL),
    (2, 'Mimi', 'chat', 'Européen', 'F', '2022-06-02', NULL),
    (3, 'Bobby', 'chien', 'Croisé', 'M', '2019-11-20', NULL),
    (4, 'Tsiky', 'chat', 'Siamois', 'F', '2023-01-09', NULL),
    (5, 'Kaly', 'chien', 'Labrador', 'F', '2020-08-30', NULL),
    (6, 'Zaza', 'chat', 'Croisé', 'M', '2021-12-12', NULL),
    (7, 'Voromahery', 'volaille', 'Poule pondeuse', 'F', NULL, NULL),
    (8, 'Omby', 'bovin', 'Zébu', 'M', '2018-05-01', NULL),
    (9, 'Lolo', 'lapin', 'Bélier', 'M', '2024-02-18', NULL),
    (10, 'Fotsy', 'chien', 'Croisé', 'F', '2022-04-07', NULL),
    (11, 'Mainty', 'chat', 'Européen', 'M', '2020-10-25', NULL),
    (12, 'Bijou', 'chien', 'Caniche', 'F', '2017-07-19', NULL),
    (13, 'Kotokely', 'porc', 'Large White', 'M', '2025-03-03', NULL),
    (14, 'Rosy', 'chèvre', 'Alpine', 'F', '2022-09-11', NULL),
    (15, 'Max', 'chien', 'Rottweiler', 'M', '2019-02-27', NULL),
    (16, 'Nala', 'chat', 'Persan', 'F', '2021-05-16', NULL),
    (17, 'Tigre', 'chat', 'Tigré', 'M', '2023-08-08', NULL),
    (18, 'Doudou', 'chien', 'Bichon', 'M', '2016-12-01', NULL),
    (19, 'Akoho', 'volaille', 'Coq', 'M', NULL, NULL),
    (20, 'Bella', 'chien', 'Boxer', 'F', '2020-01-21', NULL),
    (21, 'Minou', 'chat', 'Croisé', 'F', '2024-06-14', NULL),
    (22, 'Rocky', 'chien', 'Croisé', 'M', '2018-03-09', NULL),
    (23, 'Kitty', 'chat', 'Angora', 'F', '2022-11-30', NULL),
    (24, 'Sakay', 'chien', 'Jack Russell', 'M', '2021-07-04', NULL),
    (25, 'Pitchou', 'chien', 'Chihuahua', 'F', '2023-04-12', NULL),
    (26, 'Félix', 'chat', 'Européen', 'M', '2019-09-09', NULL),
    (27, 'Vary', 'bovin', 'Zébu', 'F', '2017-02-15', NULL),
    (28, 'Snow', 'lapin', 'Angora', 'F', '2024-10-01', NULL),
    (29, 'Rambo', 'chien', 'Pitbull', 'M', '2020-06-06', NULL),
    (30, 'Kiki', 'chat', 'Croisé', 'F', '2022-02-22', datetime('now', '-5 days'));

-- ---------------------------------------------------------------------
-- Propriété : chaque animal a un contact principal.
-- Les propriétaires 1 à 5 ont deux animaux (ex. Rakoto : Rex et Pitchou).
-- Rex, Mimi et Bobby ont un second propriétaire (relation N à N).
-- Fotsy (10) a changé de contact principal : l'ancien a une date `until`.
-- ---------------------------------------------------------------------
INSERT INTO animal_owners (animal_id, customer_id, is_primary, since, until) VALUES
    (1, 1, 1, NULL, NULL),
    (2, 2, 1, NULL, NULL),
    (3, 3, 1, NULL, NULL),
    (4, 4, 1, NULL, NULL),
    (5, 5, 1, NULL, NULL),
    (6, 6, 1, NULL, NULL),
    (7, 7, 1, NULL, NULL),
    (8, 8, 1, NULL, NULL),
    (9, 9, 1, NULL, NULL),
    (10, 10, 1, '2022-05-01', date('now', '-60 days')),
    (10, 11, 1, date('now', '-60 days'), NULL),
    (11, 11, 1, NULL, NULL),
    (12, 12, 1, NULL, NULL),
    (13, 13, 1, NULL, NULL),
    (14, 14, 1, NULL, NULL),
    (15, 15, 1, NULL, NULL),
    (16, 16, 1, NULL, NULL),
    (17, 17, 1, NULL, NULL),
    (18, 18, 1, NULL, NULL),
    (19, 19, 1, NULL, NULL),
    (20, 20, 1, NULL, NULL),
    (21, 21, 1, NULL, NULL),
    (22, 22, 1, NULL, NULL),
    (23, 23, 1, NULL, NULL),
    (24, 24, 1, NULL, NULL),
    (25, 1, 1, NULL, NULL),
    (26, 2, 1, NULL, NULL),
    (27, 3, 1, NULL, NULL),
    (28, 4, 1, NULL, NULL),
    (29, 5, 1, NULL, NULL),
    (30, 25, 1, NULL, NULL),
    (1, 2, 0, NULL, NULL),
    (2, 3, 0, NULL, NULL),
    (3, 4, 0, NULL, NULL);

-- ---------------------------------------------------------------------
-- Passages (factures) sur les 8 dernières semaines.
-- Passage 9 : Rakoto amène deux animaux (Rex et Pitchou), une seule facture.
-- Passages 13, 15, 16 terminés mais non payés ; 18 à 20 ouverts ;
-- passage 7 annulé.
-- ---------------------------------------------------------------------
INSERT INTO orders (id, customer_id, created_by, visit_date, status) VALUES
    (1, 1, 2, date('now', '-52 days'), 'paid'),
    (2, 6, 2, date('now', '-48 days'), 'paid'),
    (3, 8, 1, date('now', '-45 days'), 'paid'),
    (4, 2, 2, date('now', '-41 days'), 'paid'),
    (5, 7, 2, date('now', '-37 days'), 'paid'),
    (6, 12, 1, date('now', '-33 days'), 'paid'),
    (7, 15, 2, date('now', '-30 days'), 'cancelled'),
    (8, 3, 2, date('now', '-27 days'), 'paid'),
    (9, 1, 1, date('now', '-24 days'), 'paid'),
    (10, 16, 2, date('now', '-20 days'), 'paid'),
    (11, 20, 2, date('now', '-17 days'), 'paid'),
    (12, 9, 1, date('now', '-14 days'), 'paid'),
    (13, 14, 2, date('now', '-12 days'), 'done'),
    (14, 11, 2, date('now', '-10 days'), 'paid'),
    (15, 22, 1, date('now', '-8 days'), 'done'),
    (16, 5, 2, date('now', '-6 days'), 'done'),
    (17, 13, 2, date('now', '-5 days'), 'paid'),
    (18, 4, 1, date('now', '-3 days'), 'open'),
    (19, 18, 2, date('now', '-2 days'), 'open'),
    (20, 24, 2, date('now', '-0 days'), 'open');

-- ---------------------------------------------------------------------
-- Consultations : une par animal examiné. Diagnostic vide = en attente
-- du vétérinaire (passages ouverts).
-- ---------------------------------------------------------------------
INSERT INTO consultations (id, order_id, animal_id, reason, weight_kg, diagnosis, treatment, diagnosed_by) VALUES
    (1, 1, 1, 'Vaccination annuelle', 34.5, 'Animal en bonne santé', 'Rappel dans un an', 1),
    (2, 2, 6, 'Perte d''appétit', 4.2, 'Parasitose intestinale', 'Vermifuge, contrôle dans 15 jours', 1),
    (3, 3, 8, 'Boiterie', 310.0, 'Entorse du membre antérieur', 'Repos et anti-inflammatoire', 1),
    (4, 4, 2, 'Stérilisation', 3.8, 'Intervention sans complication', 'Surveillance de la cicatrice', 1),
    (5, 5, 7, 'Vaccination de la basse-cour', 1.9, 'Lot en bonne santé', 'Rappel dans 6 mois', 1),
    (6, 6, 12, 'Plaie à la patte', 6.1, 'Coupure superficielle', 'Suture, pansement à changer', 1),
    (7, 7, 15, 'Contrôle', NULL, NULL, NULL, NULL),
    (8, 8, 3, 'Démangeaisons', 18.0, 'Puces', 'Pipette antipuces mensuelle', 1),
    (9, 9, 1, 'Contrôle annuel', 35.0, 'RAS', 'Aucun', 1),
    (10, 9, 25, 'Vaccination', 2.4, 'Chiot en bonne santé', 'Rappel dans 3 semaines', 1),
    (11, 10, 16, 'Yeux qui coulent', 3.5, 'Conjonctivite', 'Collyre 7 jours', 1),
    (12, 11, 20, 'Stérilisation', 27.0, 'Intervention sans complication', 'Collerette 10 jours', 1),
    (13, 12, 9, 'Diarrhée', 2.1, 'Changement alimentaire brutal', 'Diète puis alimentation progressive', 1),
    (14, 13, 14, 'Mise bas difficile', 48.0, 'Mise bas assistée, deux chevreaux', 'Surveillance 48 h', 1),
    (15, 14, 10, 'Vaccination', 19.5, 'Bonne santé', 'Rappel dans un an', 1),
    (16, 15, 22, 'Toux', 29.0, 'Trachéite', 'Antibiotique 5 jours', 1),
    (17, 16, 5, 'Contrôle de poids', 31.5, 'Surpoids léger', 'Réduire les rations de 10 %', 1),
    (18, 17, 13, 'Vaccination', 62.0, 'Bonne santé', 'Aucun', 1),
    (19, 18, 4, 'Vomissements', 3.1, NULL, NULL, NULL),
    (20, 18, 28, 'Vaccination', 1.6, NULL, NULL, NULL),
    (21, 19, 18, 'Fatigue', 8.4, NULL, NULL, NULL),
    (22, 20, 24, 'Contrôle après morsure', 7.2, NULL, NULL, NULL);

-- ---------------------------------------------------------------------
-- Lignes facturées. consultation_id NULL = vente seule (croquettes).
-- Le prix est copié depuis le catalogue au moment du passage.
-- ---------------------------------------------------------------------
INSERT INTO order_lines (order_id, consultation_id, product_id, quantity, unit_price) VALUES
    (1, 1, 1, 1, 20000),
    (1, 1, 5, 1, 35000),
    (2, 2, 1, 1, 20000),
    (2, 2, 11, 2, 5000),
    (3, 3, 1, 1, 20000),
    (3, 3, 12, 1, 15000),
    (4, 4, 1, 1, 20000),
    (4, 4, 8, 1, 80000),
    (5, 5, 7, 12, 2000),
    (6, 6, 2, 1, 40000),
    (6, 6, 10, 1, 45000),
    (6, 6, 12, 1, 15000),
    (8, 8, 1, 1, 20000),
    (8, 8, 13, 2, 12000),
    (9, 9, 1, 1, 20000),
    (9, 10, 5, 1, 35000),
    (9, 10, 11, 1, 5000),
    (10, 11, 1, 1, 20000),
    (10, 11, 12, 1, 15000),
    (11, 12, 1, 1, 20000),
    (11, 12, 9, 1, 150000),
    (12, 13, 1, 1, 20000),
    (13, 14, 2, 1, 40000),
    (13, 14, 12, 1, 15000),
    (14, 15, 4, 1, 25000),
    (14, 15, 5, 1, 35000),
    (15, 16, 1, 1, 20000),
    (15, 16, 12, 1, 15000),
    (16, 17, 1, 1, 20000),
    (17, 18, 4, 1, 25000),
    (18, 19, 1, 1, 20000),
    (19, 21, 1, 1, 20000),
    (20, 22, 2, 1, 40000);

    -- ---------------------------------------------------------------------
-- Historique des statuts, cohérent avec le statut actuel de chaque passage :
-- création (NULL → open) par l'auteur le jour du passage, puis validation
-- (open → done) et paiement (done → paid) par l'auteur ; l'annulation
-- (passage 7) est faite par le gestionnaire (Dr Rasoanaivo, id 1).
-- ---------------------------------------------------------------------
INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
SELECT id, NULL, 'open', created_by, datetime(visit_date, '+8 hours', '+' || (id * 7 % 50) || ' minutes')
  FROM orders;

INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
SELECT id, 'open', 'done', created_by, datetime(visit_date, '+9 hours', '+' || (id * 11 % 50) || ' minutes')
  FROM orders WHERE status IN ('done', 'paid');

INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
SELECT id, 'done', 'paid', created_by, datetime(visit_date, '+10 hours', '+' || (id * 13 % 50) || ' minutes')
  FROM orders WHERE status = 'paid';

INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
SELECT id, 'open', 'cancelled', 1, datetime(visit_date, '+9 hours', '+' || (id * 11 % 50) || ' minutes')
  FROM orders WHERE status = 'cancelled';