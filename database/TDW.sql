-- =============================================================================
-- TDW — Plateforme nationale de suivi des projets de recherche et de coopération
-- Base : TDW · utilisateur root, mot de passe vide · classement utf8mb4_bin
-- Import : phpMyAdmin > Importer > TDW.sql (crée la base et toutes les tables)
--
-- Comptes de démonstration (identifiant / mot de passe) :
--   admin / admin               administrateur
--   user / user                 porteuse de projet (USTHB)
--   gestionnaire / gestionnaire gestionnaire d'établissement (USTHB)
--   ministere / ministere       direction de la coopération (ministère)
--   autres porteurs             mot de passe : porteur
--
-- Règles métier portées par le schéma :
--   - aucune suppression : colonnes « archive » et clés étrangères en RESTRICT ;
--   - pas de budget pour les projets de mobilité (contrainte CHECK) ;
--   - un partenaire n'existe qu'une fois (clé unique nom + ville + pays).
-- Attention : utf8mb4_bin compare en tenant compte de la casse ; les recherches
-- textuelles doivent comparer LOWER(colonne) LIKE LOWER(?).
-- =============================================================================

DROP DATABASE IF EXISTS TDW;
CREATE DATABASE TDW CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
USE TDW;
SET NAMES utf8mb4 COLLATE utf8mb4_bin;

-- -----------------------------------------------------------------------------
-- Référentiels géographiques
-- -----------------------------------------------------------------------------

-- Conférences régionales des universités
CREATE TABLE region (
  id   TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nom  VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE wilaya (
  code       TINYINT UNSIGNED PRIMARY KEY,
  nom        VARCHAR(60) NOT NULL,
  region_id  TINYINT UNSIGNED NOT NULL,
  FOREIGN KEY (region_id) REFERENCES region(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE pays (
  code       CHAR(2) PRIMARY KEY,
  nom        VARCHAR(80) NOT NULL,
  continent  ENUM('Afrique','Amériques','Asie','Europe','Océanie') NOT NULL,
  latitude   DECIMAL(8,5) NOT NULL,
  longitude  DECIMAL(8,5) NOT NULL,
  INDEX idx_pays_continent (continent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- -----------------------------------------------------------------------------
-- Établissements et utilisateurs
-- -----------------------------------------------------------------------------

CREATE TABLE etablissement (
  id                  SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nom                 VARCHAR(150) NOT NULL UNIQUE,
  sigle               VARCHAR(20) NOT NULL,
  type                ENUM('université','école','centre universitaire','centre de recherche') NOT NULL,
  wilaya_code         TINYINT UNSIGNED NOT NULL,
  validation_requise  TINYINT(1) NOT NULL DEFAULT 0, -- réglage du gestionnaire
  archive             TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (wilaya_code) REFERENCES wilaya(code) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE utilisateur (
  id                   INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  login                VARCHAR(50) NOT NULL UNIQUE,
  email                VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe         VARCHAR(255) NOT NULL,           -- password_hash()
  nom                  VARCHAR(80) NOT NULL,
  prenom               VARCHAR(80) NOT NULL,
  role                 ENUM('porteur','gestionnaire','ministere','admin') NOT NULL,
  etablissement_id     SMALLINT UNSIGNED NULL,          -- NULL pour le ministère et l'admin
  email_verifie        TINYINT(1) NOT NULL DEFAULT 0,
  jeton_confirmation   CHAR(64) NULL,                   -- compte supprimé s'il n'est pas confirmé en 24 h
  jeton_mdp            CHAR(64) NULL,                   -- mot de passe oublié : empreinte SHA-256 du lien envoyé, jamais le lien
  jeton_mdp_expire     DATETIME NULL,                   -- 1 heure après la demande
  fournisseur_identite ENUM('local','dzds') NOT NULL DEFAULT 'local',
  nin                  CHAR(18) NULL UNIQUE,            -- lien avec DZDS (fictif)
  archive              TINYINT(1) NOT NULL DEFAULT 0,
  totp_secret          VARCHAR(64) NULL,                -- double authentification (admin, ministère) : clé partagée en base32
  totp_active          TINYINT(1) NOT NULL DEFAULT 0,
  totp_dernier_pas     BIGINT NULL,                     -- dernier code accepté : un même code ne sert qu'une fois
  cree_le              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (etablissement_id) REFERENCES etablissement(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_utilisateur_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Profil des utilisateurs (photo, grade, laboratoire…) : complété par l'utilisateur lui-même
CREATE TABLE IF NOT EXISTS profil (
  utilisateur_id  INT UNSIGNED PRIMARY KEY,
  photo           VARCHAR(120) NULL,                   -- fichier dans stockage/profils/ (carré 400 px, ré-encodé)
  grade           ENUM('doctorant','maitre_assistant_b','maitre_assistant_a','maitre_conferences_b','maitre_conferences_a',
                       'professeur','attache_recherche','charge_recherche','maitre_recherche','directeur_recherche',
                       'ingenieur','administratif','autre') NULL,
  fonction        VARCHAR(120) NULL,                   -- ex. « Responsable de la coopération internationale »
  laboratoire     VARCHAR(150) NULL,
  domaines        VARCHAR(255) NULL,                   -- mots-clés séparés par des virgules
  orcid           CHAR(19) NULL,                       -- 0000-0002-1825-0097 (clé de contrôle vérifiée)
  langues         VARCHAR(120) NULL,
  telephone       VARCHAR(20) NULL,                    -- affiché dans la carte « Votre interlocuteur »
  presentation    VARCHAR(600) NULL,
  maj_le          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- -----------------------------------------------------------------------------
-- DZDS simulé (Dzair Digital Services)
-- -----------------------------------------------------------------------------

CREATE TABLE dzds_identite_test (
  id           SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nin          CHAR(18) NOT NULL UNIQUE,  -- fictif
  nom          VARCHAR(80) NOT NULL,
  prenom       VARCHAR(80) NOT NULL,
  email        VARCHAR(150) NOT NULL,
  wilaya_code  TINYINT UNSIGNED NOT NULL,
  FOREIGN KEY (wilaya_code) REFERENCES wilaya(code) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Codes d'autorisation à usage unique (flux de type OAuth 2.0)
CREATE TABLE dzds_code_autorisation (
  code         CHAR(64) PRIMARY KEY,
  identite_id  SMALLINT UNSIGNED NOT NULL,
  expire_le    DATETIME NOT NULL,
  utilise      TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (identite_id) REFERENCES dzds_identite_test(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- -----------------------------------------------------------------------------
-- Programmes et appels
-- -----------------------------------------------------------------------------

CREATE TABLE programme (
  id           SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nom          VARCHAR(100) NOT NULL UNIQUE,
  organisme    VARCHAR(150) NOT NULL,
  description  VARCHAR(255) NULL,
  archive      TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Les critères servent aux « vérifications avant soumission »
CREATE TABLE appel (
  id              SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  programme_id    SMALLINT UNSIGNED NOT NULL,
  intitule        VARCHAR(150) NOT NULL,
  annee           SMALLINT UNSIGNED NOT NULL,
  date_ouverture  DATE NOT NULL,
  date_cloture    DATE NOT NULL,                 -- appel en cours si date_cloture >= aujourd'hui
  budget_requis   TINYINT(1) NOT NULL DEFAULT 1, -- 0 pour la mobilité (ICM)
  budget_max      DECIMAL(14,2) NULL,            -- en dinars
  partenaires_min TINYINT UNSIGNED NOT NULL DEFAULT 0,
  pays_min        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  duree_max_mois  TINYINT UNSIGNED NULL,
  archive         TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (programme_id) REFERENCES programme(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_appel_cloture (date_cloture),
  CHECK (date_cloture >= date_ouverture)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- -----------------------------------------------------------------------------
-- Projets
-- -----------------------------------------------------------------------------

CREATE TABLE projet (
  id                          INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  titre                       VARCHAR(255) NOT NULL,
  resume                      TEXT NULL,
  nature                      ENUM('recherche','cooperation','mobilite','formation') NOT NULL,
  portee                      ENUM('national','international') NOT NULL,
  statut                      ENUM('intention','draft','preparation','soumis','evaluation','accepte','refuse') NOT NULL DEFAULT 'intention',
  archive                     TINYINT(1) NOT NULL DEFAULT 0,  -- aucune suppression
  validation                  ENUM('non_requise','en_attente','validee','rejetee') NOT NULL DEFAULT 'non_requise',
  etablissement_id            SMALLINT UNSIGNED NOT NULL,     -- la région se déduit de l'établissement
  porteur_id                  INT UNSIGNED NOT NULL,
  appel_id                    SMALLINT UNSIGNED NULL,         -- une intention peut ne viser aucun appel
  budget_estime               DECIMAL(14,2) NULL,             -- estimation seulement
  duree_mois                  TINYINT UNSIGNED NULL,          -- comparée à appel.duree_max_mois
  besoin_precision            TEXT NULL,                      -- détail du besoin d'accompagnement
  accompagnement_contacte_le  DATE NULL,
  date_soumission             DATE NULL,
  date_decision               DATE NULL,
  decision_saisie_par         INT UNSIGNED NULL,              -- porteur, ou gestionnaire à sa place
  cree_le                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  maj_le                      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (etablissement_id)    REFERENCES etablissement(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (porteur_id)          REFERENCES utilisateur(id)   ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (appel_id)            REFERENCES appel(id)         ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (decision_saisie_par) REFERENCES utilisateur(id)   ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_projet_statut (statut),
  INDEX idx_projet_maj (maj_le),
  CHECK (nature <> 'mobilite' OR budget_estime IS NULL),
  CHECK (budget_estime IS NULL OR budget_estime >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Historique : changements de statut et autres actions (fiche projet, §2)
CREATE TABLE historique_projet (
  id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  projet_id       INT UNSIGNED NOT NULL,
  utilisateur_id  INT UNSIGNED NOT NULL,
  action          ENUM('creation','statut','partenaire','budget','document','retrait','accompagnement','validation','rejet','decision','archivage') NOT NULL,
  ancien_statut   ENUM('intention','draft','preparation','soumis','evaluation','accepte','refuse') NULL,
  nouveau_statut  ENUM('intention','draft','preparation','soumis','evaluation','accepte','refuse') NULL,
  description     VARCHAR(500) NOT NULL,                -- pour un rejet : le motif écrit par l'établissement
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (projet_id)      REFERENCES projet(id)      ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_historique_projet (projet_id, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Notifications (la cloche) : seul le type de l'événement est enregistré, la phrase est composée dans la langue du lecteur
CREATE TABLE IF NOT EXISTS notification (
  id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  utilisateur_id  INT UNSIGNED NOT NULL,                -- destinataire
  projet_id       INT UNSIGNED NOT NULL,
  type            ENUM('a_valider','validee','rejetee','accepte','refuse','echeance','commentaire','declaree') NOT NULL,
  echeance        DATE NULL,                            -- clôture rappelée ; la clé unique évite deux rappels pour la même date
  lue_le          DATETIME NULL,                        -- NULL : non lue
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (projet_id)      REFERENCES projet(id)      ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY uq_notification_echeance (utilisateur_id, projet_id, echeance),
  INDEX idx_notification_non_lues (utilisateur_id, lue_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Commentaires des évaluateurs, recommandations, notes d'accompagnement
CREATE TABLE commentaire (
  id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  projet_id       INT UNSIGNED NOT NULL,
  type            ENUM('evaluation','recommandation','accompagnement') NOT NULL,
  auteur          VARCHAR(150) NOT NULL,   -- un évaluateur externe n'a pas de compte
  utilisateur_id  INT UNSIGNED NULL,
  contenu         TEXT NOT NULL,
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (projet_id)      REFERENCES projet(id)      ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE document (
  id          INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  projet_id   INT UNSIGNED NOT NULL,
  nom         VARCHAR(150) NOT NULL,
  chemin      VARCHAR(255) NOT NULL,   -- relatif à stockage/ (hors du web, servi par le contrôleur)
  type_mime   VARCHAR(100) NOT NULL,
  taille      INT UNSIGNED NOT NULL,   -- en octets
  archive     TINYINT(1) NOT NULL DEFAULT 0,
  cree_le     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (projet_id) REFERENCES projet(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- -----------------------------------------------------------------------------
-- Causes d'échec et besoins d'accompagnement (§2, §5)
-- -----------------------------------------------------------------------------

CREATE TABLE cause_echec (
  id       TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  libelle  VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE projet_cause (
  projet_id  INT UNSIGNED NOT NULL,
  cause_id   TINYINT UNSIGNED NOT NULL,
  type       ENUM('abandon','non_soumission','refus') NOT NULL,
  precision_cause VARCHAR(255) NULL,
  PRIMARY KEY (projet_id, cause_id),
  FOREIGN KEY (projet_id) REFERENCES projet(id)      ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (cause_id)  REFERENCES cause_echec(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE besoin (
  id       TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  libelle  VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE projet_besoin (
  projet_id  INT UNSIGNED NOT NULL,
  besoin_id  TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (projet_id, besoin_id),
  FOREIGN KEY (projet_id) REFERENCES projet(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (besoin_id) REFERENCES besoin(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- -----------------------------------------------------------------------------
-- Partenaires internationaux (§6, §7)
-- -----------------------------------------------------------------------------

CREATE TABLE partenaire (
  id                INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nom               VARCHAR(150) NOT NULL,
  ville             VARCHAR(80) NOT NULL,
  pays_code         CHAR(2) NOT NULL,           -- le continent se déduit du pays
  etablissement_id  SMALLINT UNSIGNED NULL,     -- établissement algérien qui l'a enregistré
  latitude          DECIMAL(8,5) NULL,          -- position du marqueur sur la carte
  longitude         DECIMAL(8,5) NULL,
  archive           TINYINT(1) NOT NULL DEFAULT 0,
  cree_le           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_partenaire (nom, ville, pays_code), -- pas de doublon
  FOREIGN KEY (pays_code)        REFERENCES pays(code)          ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (etablissement_id) REFERENCES etablissement(id)   ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE projet_partenaire (
  projet_id      INT UNSIGNED NOT NULL,
  partenaire_id  INT UNSIGNED NOT NULL,
  role           ENUM('coordinateur','partenaire','accueil') NOT NULL DEFAULT 'partenaire',
  ajoute_le      DATE NOT NULL,
  PRIMARY KEY (projet_id, partenaire_id),
  FOREIGN KEY (projet_id)     REFERENCES projet(id)     ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (partenaire_id) REFERENCES partenaire(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- =============================================================================
-- Données de démonstration (situation au 06/12/2026)
-- =============================================================================

INSERT INTO region (id, nom) VALUES
(1, 'Centre'), (2, 'Est'), (3, 'Ouest');

-- Wilayas des établissements et identités de démonstration
INSERT INTO wilaya (code, nom, region_id) VALUES
(6, 'Béjaïa', 2), (9, 'Blida', 1), (13, 'Tlemcen', 3), (15, 'Tizi Ouzou', 1),
(16, 'Alger', 1), (19, 'Sétif', 2), (25, 'Constantine', 2), (31, 'Oran', 3), (35, 'Boumerdès', 1);

INSERT INTO pays (code, nom, continent, latitude, longitude) VALUES
('DZ', 'Algérie',     'Afrique',   28.03390,   1.65960),
('TN', 'Tunisie',     'Afrique',   33.88690,   9.53750),
('FR', 'France',      'Europe',    46.60340,   1.88830),
('ES', 'Espagne',     'Europe',    40.46370,  -3.74920),
('IT', 'Italie',      'Europe',    41.87190,  12.56740),
('DE', 'Allemagne',   'Europe',    51.16570,  10.45150),
('SE', 'Suède',       'Europe',    60.12820,  18.64350),
('PT', 'Portugal',    'Europe',    39.39990,  -8.22450),
('CA', 'Canada',      'Amériques', 56.13040,-106.34680),
('TR', 'Turquie',     'Asie',      38.96370,  35.24330),
('CN', 'Chine',       'Asie',      35.86170, 104.19540);

INSERT INTO etablissement (id, nom, sigle, type, wilaya_code, validation_requise) VALUES
(1,  'Université des sciences et de la technologie Houari Boumediene', 'USTHB', 'université', 16, 1),
(2,  'École nationale supérieure d''informatique',                     'ESI',   'école',      16, 0),
(3,  'Université M''Hamed Bougara de Boumerdès',                       'UMBB',  'université', 35, 0),
(4,  'Université Saad Dahlab Blida 1',                                 'UB1',   'université',  9, 0),
(5,  'Université Mouloud Mammeri de Tizi Ouzou',                       'UMMTO', 'université', 15, 1),
(6,  'Université Frères Mentouri Constantine 1',                       'UFMC1', 'université', 25, 1),
(7,  'Université Ferhat Abbas Sétif 1',                                'UFAS1', 'université', 19, 0),
(8,  'Université Abderrahmane Mira de Béjaïa',                         'UAMB',  'université',  6, 0),
(9,  'Université Oran 1 Ahmed Ben Bella',                              'UO1',   'université', 31, 0),
(10, 'Université Abou Bekr Belkaïd de Tlemcen',                        'UABT',  'université', 13, 0);

-- Mots de passe : password_hash() de PHP (bcrypt)
--   admin, user, gestionnaire (aussi pour farida.hamdi et omar.cherif), ministere ; « porteur » pour les autres porteurs
INSERT INTO utilisateur (id, login, email, mot_de_passe, nom, prenom, role, etablissement_id, email_verifie, jeton_confirmation, fournisseur_identite, nin, cree_le) VALUES
(1,  'admin',           'admin@tdw.dz',                    '$2y$10$/GbglRJviCqvoFO/Fh.NXuKuxBrJJsUgAMa2mtYKiQde0KyNCKt1e', 'Administrateur', 'TDW', 'admin', NULL, 1, NULL, 'local', NULL, '2026-09-01 08:00:00'),
(2,  'user',            's.benali@usthb.dz',               '$2y$10$zS/HPyu8jiFHH9dOhLsjcOo0i6AtCmF0E7ouP0rjexkVIETpsrf1C', 'Benali', 'Samira', 'porteur', 1, 1, NULL, 'local', '109900123456789012', '2026-09-15 10:12:00'),
(3,  'gestionnaire',    'k.haddad@usthb.dz',               '$2y$10$hgDyc0u3374IkXcuAIC18.BEHy5zap82WsMDG3XoRzd/4BseKfcXK', 'Haddad', 'Karim', 'gestionnaire', 1, 1, NULL, 'local', '109850456781234567', '2026-09-02 09:00:00'),
(4,  'ministere',       'y.mansouri@mesrs.dz',             '$2y$10$W/9jLQOdP/elK1o3Gn8uHeaLPNiKQAOiiF5NekGcUGi/7GIwfHfC.', 'Mansouri', 'Yacine', 'ministere', NULL, 1, NULL, 'local', NULL, '2026-09-01 08:30:00'),
(5,  'lyes.amrani',     'l.amrani@ummto.dz',               '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Amrani', 'Lyes', 'porteur', 5, 1, NULL, 'local', NULL, '2026-10-20 14:05:00'),
(6,  'meriem.saadi',    'm.saadi@usthb.dz',                '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Saadi', 'Meriem', 'porteur', 1, 1, NULL, 'local', NULL, '2026-09-28 11:40:00'),
(7,  'rachid.belkacem', 'r.belkacem@usthb.dz',             '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Belkacem', 'Rachid', 'porteur', 1, 1, NULL, 'local', NULL, '2026-10-02 09:15:00'),
(8,  'amine.zerrouki',  'a.zerrouki@esi.dz',               '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Zerrouki', 'Amine', 'porteur', 2, 1, NULL, 'local', NULL, '2025-01-10 16:20:00'),
(9,  'sofiane.rahmani', 's.rahmani@univ-boumerdes.dz',     '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Rahmani', 'Sofiane', 'porteur', 3, 1, NULL, 'local', NULL, '2026-10-05 08:50:00'),
(10, 'yasmine.khelifi', 'y.khelifi@univ-blida.dz',         '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Khelifi', 'Yasmine', 'porteur', 4, 1, NULL, 'local', NULL, '2026-02-14 10:00:00'),
(11, 'houda.mebarki',   'h.mebarki@umc.edu.dz',            '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Mebarki', 'Houda', 'porteur', 6, 1, NULL, 'local', NULL, '2025-11-03 13:30:00'),
(12, 'imane.boudiaf',   'i.boudiaf@univ-tlemcen.dz',       '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Boudiaf', 'Imane', 'porteur', 10, 1, NULL, 'local', NULL, '2025-12-01 09:45:00'),
(13, 'nadia.ouali',     'n.ouali@univ-oran1.dz',           '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Ouali', 'Nadia', 'porteur', 9, 1, NULL, 'dzds', '209910789123456789', '2025-02-20 15:10:00'),
(14, 'khaled.mansour',  'k.mansour@univ-setif.dz',         '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Mansour', 'Khaled', 'porteur', 7, 1, NULL, 'local', NULL, '2025-12-10 11:00:00'),
-- Compte non confirmé : supprimé automatiquement s'il n'est pas validé dans les 24 h
(15, 'ali.bensaid',     'a.bensaid@univ-bejaia.dz',        '$2y$10$ERBNB.pQmWr7TS0Ud7W8C.cTmnoDZuWd23EEXOohOrY0gOgoSpo.i', 'Bensaïd', 'Ali', 'porteur', 8, 0, 'f3a9c1d27b8e4065a1c2d3e4f5061728394a5b6c7d8e9f0a1b2c3d4e5f607182', 'local', NULL, '2026-12-06 09:30:00'),
-- Gestionnaires des autres établissements qui ont choisi de valider les déclarations
(16, 'farida.hamdi',    'f.hamdi@ummto.dz',                '$2y$10$hgDyc0u3374IkXcuAIC18.BEHy5zap82WsMDG3XoRzd/4BseKfcXK', 'Hamdi', 'Farida', 'gestionnaire', 5, 1, NULL, 'local', NULL, '2026-09-03 09:20:00'),
(17, 'omar.cherif',     'o.cherif@umc.edu.dz',             '$2y$10$hgDyc0u3374IkXcuAIC18.BEHy5zap82WsMDG3XoRzd/4BseKfcXK', 'Cherif', 'Omar', 'gestionnaire', 6, 1, NULL, 'local', NULL, '2026-09-03 10:10:00');

-- Identités fictives du DZDS simulé
INSERT INTO dzds_identite_test (id, nin, nom, prenom, email, wilaya_code) VALUES
(1, '109900123456789012', 'Benali',  'Samira', 's.benali@usthb.dz',     16),
(2, '109850456781234567', 'Haddad',  'Karim',  'k.haddad@usthb.dz',     19),
(3, '209910789123456789', 'Ouali',   'Nadia',  'n.ouali@univ-oran1.dz', 31),
(4, '109920345678901234', 'Kaci',    'Amine',  'a.kaci@umbb.dz',        35);

INSERT INTO dzds_code_autorisation (code, identite_id, expire_le, utilise) VALUES
('8c1f0e2a9b3d4c5e6f708192a3b4c5d6e7f8091a2b3c4d5e6f708192a3b4c5d6', 3, '2026-11-20 10:05:00', 1),
('2b7e9a4c1d3f5e6a8b0c2d4e6f8a0b1c3d5e7f9a1b3c5d7e9f1a3b5c7d9e1f3a', 1, '2026-12-01 08:47:00', 1),
('d4e6f8a0b2c4d6e8f0a2b4c6d8e0f2a4b6c8d0e2f4a6b8c0d2e4f6a8b0c2d4e6', 2, '2026-12-03 16:21:00', 0);

INSERT INTO programme (id, nom, organisme, description) VALUES
(1, 'PRIMA',          'Partenariat pour la recherche et l''innovation en Méditerranée', 'Eau, agriculture et systèmes alimentaires en Méditerranée'),
(2, 'Erasmus+ KA171', 'Commission européenne',                                       'Mobilité internationale de crédits (ICM) des étudiants et des personnels'),
(3, 'PHC Tassili',    'Partenariat Hubert Curien algéro-français',                    'Projets de recherche conjoints et formation doctorale'),
(4, 'Horizon Europe', 'Commission européenne',                                       'Programme-cadre de recherche et d''innovation'),
(5, 'PNR',            'DGRSDT',                                                       'Programmes nationaux de recherche');

INSERT INTO appel (id, programme_id, intitule, annee, date_ouverture, date_cloture, budget_requis, budget_max, partenaires_min, pays_min, duree_max_mois) VALUES
(1,  1, 'PRIMA 2027, section 2',              2027, '2026-09-15', '2026-12-11', 1, 15000000.00, 3, 3, 36),
(2,  2, 'Erasmus+ KA171 2027',                2027, '2026-10-01', '2026-12-30', 0, NULL,        1, 1, 24),
(3,  3, 'PHC Tassili 2027',                   2027, '2026-10-15', '2027-01-16', 1, 6000000.00,  1, 1, 36),
(4,  4, 'Horizon Europe Cluster 5, 2027',     2027, '2026-11-05', '2027-02-18', 1, 45000000.00, 3, 3, 48),
(5,  5, 'PNR 2026',                           2026, '2026-03-01', '2026-06-30', 1, 8000000.00,  0, 0, 24),
(6,  4, 'Horizon Europe Cluster 1, 2025',     2025, '2025-05-13', '2025-09-16', 1, 45000000.00, 3, 3, 48),
(7,  1, 'PRIMA 2026, section 2',              2026, '2025-09-20', '2025-12-10', 1, 15000000.00, 3, 3, 36),
(8,  2, 'Erasmus+ KA171 2026',                2026, '2025-10-01', '2026-02-05', 0, NULL,        1, 1, 24),
(9,  3, 'PHC Tassili 2026',                   2026, '2025-10-15', '2026-01-15', 1, 6000000.00,  1, 1, 36),
(10, 4, 'Horizon Europe Cluster 3, 2026',     2026, '2026-05-12', '2026-09-23', 1, 45000000.00, 3, 3, 48);

INSERT INTO cause_echec (id, libelle) VALUES
(1, 'Éligibilité'), (2, 'Manque de partenaires'), (3, 'Délais trop courts'),
(4, 'Budget non conforme'), (5, 'Qualité scientifique'), (6, 'Critères d''évaluation'), (7, 'Autre');

INSERT INTO besoin (id, libelle) VALUES
(1, 'Trouver des partenaires'), (2, 'Monter le budget'), (3, 'Rédiger la candidature'),
(4, 'Comprendre l''éligibilité'), (5, 'Choisir le programme');

INSERT INTO partenaire (id, nom, ville, pays_code, etablissement_id, latitude, longitude, cree_le) VALUES
(1,  'Université de Valence',               'Valence',   'ES', 1,  39.46990,  -0.37630, '2025-10-02 10:00:00'),
(2,  'Université Paris-Saclay',             'Orsay',     'FR', 1,  48.69850,   2.18750, '2025-10-20 10:00:00'),
(3,  'CIHEAM Bari',                         'Bari',      'IT', 10, 41.11710,  16.87190, '2025-09-25 10:00:00'),
(4,  'Université de Lund',                  'Lund',      'SE', 1,  55.70470,  13.19100, '2026-10-30 10:00:00'),
(5,  'KTH, Institut royal de technologie',  'Stockholm', 'SE', 2,  59.34980,  18.07070, '2025-03-11 10:00:00'),
(6,  'Université d''Uppsala',               'Uppsala',   'SE', 6,  59.85860,  17.63890, '2025-11-15 10:00:00'),
(7,  'Université de Sfax',                  'Sfax',      'TN', 10, 34.74060,  10.76030, '2025-09-28 10:00:00'),
(8,  'Politecnico di Torino',               'Turin',     'IT', 3,  45.06250,   7.66250, '2026-11-10 10:00:00'),
(9,  'Université de Montréal',              'Montréal',  'CA', 7,  45.50170, -73.56730, '2025-12-15 10:00:00'),
(10, 'Université technique de Munich',      'Munich',    'DE', 1,  48.14970,  11.56790, '2026-11-12 10:00:00');

-- Projets : tous les statuts, appels en cours et clos, intentions sans appel
INSERT INTO projet (id, titre, resume, nature, portee, statut, archive, validation, etablissement_id, porteur_id, appel_id, budget_estime, besoin_precision, accompagnement_contacte_le, date_soumission, date_decision, decision_saisie_par, cree_le, maj_le) VALUES
(1,  'Irrigation intelligente par capteurs pour les oasis', 'Réseau de capteurs d''humidité à bas coût et pilotage de l''irrigation goutte à goutte dans les palmeraies de Biskra et d''El Oued.', 'recherche', 'international', 'draft', 0, 'non_requise', 1, 2, 1, 12500000.00, NULL, '2026-11-18', NULL, NULL, NULL, '2026-11-12 09:20:00', '2026-12-03 17:45:00'),
(2,  'Mobilité doctorale vers l''Université de Lund', 'Séjours de six mois pour trois doctorants en hydrologie.', 'mobilite', 'international', 'preparation', 0, 'non_requise', 1, 2, 2, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-30 11:00:00', '2026-11-28 15:10:00'),
(3,  'Détection précoce du bayoud par imagerie', 'Classification d''images multispectrales pour repérer le bayoud avant les premiers symptômes visibles.', 'recherche', 'national', 'evaluation', 0, 'validee', 1, 2, 5, 6200000.00, NULL, NULL, '2026-06-20', NULL, NULL, '2026-03-12 10:00:00', '2026-10-14 09:00:00'),
(4,  'Télémédecine pour les wilayas du Grand Sud', 'Plateforme de téléconsultation entre CHU du Nord et établissements de santé du Sud.', 'recherche', 'international', 'refuse', 0, 'validee', 1, 2, 6, 38000000.00, NULL, NULL, '2025-09-15', '2026-02-03', 2, '2025-05-20 10:00:00', '2026-09-02 10:00:00'),
(5,  'Réseau d''enseignement des énergies renouvelables', 'Modules de master communs et écoles d''été sur le solaire et l''éolien.', 'formation', 'international', 'accepte', 0, 'validee', 1, 2, 9, 4800000.00, NULL, NULL, '2026-01-12', '2026-05-28', 2, '2025-10-20 10:00:00', '2026-06-15 10:00:00'),
(6,  'Jumeau numérique des réseaux d''eau urbains', NULL, 'recherche', 'international', 'intention', 0, 'non_requise', 1, 2, NULL, NULL, 'Trouver des partenaires européens et monter le budget', '2026-11-18', NULL, NULL, NULL, '2026-11-12 08:30:00', '2026-11-18 14:00:00'),
(7,  'Plateforme d''apprentissage en tamazight', NULL, 'formation', 'national', 'intention', 0, 'non_requise', 5, 5, NULL, NULL, 'Monter le dossier et choisir le programme adapté', NULL, NULL, NULL, NULL, '2026-10-26 10:00:00', '2026-10-26 10:00:00'),
(8,  'Capteurs de qualité de l''air pour Alger', NULL, 'recherche', 'international', 'intention', 0, 'non_requise', 1, 6, NULL, NULL, 'Trouver des partenaires européens', NULL, NULL, NULL, NULL, '2026-11-03 09:00:00', '2026-11-03 09:00:00'),
(9,  'Recyclage des batteries lithium', 'Procédés hydrométallurgiques de récupération du lithium et du cobalt.', 'recherche', 'international', 'draft', 0, 'non_requise', 1, 7, 4, 21000000.00, 'Rédiger la partie impact de la candidature', NULL, NULL, NULL, NULL, '2026-11-10 10:00:00', '2026-11-17 16:00:00'),
(10, 'Cybersécurité des réseaux électriques intelligents', 'Détection d''intrusions dans les compteurs communicants.', 'recherche', 'international', 'evaluation', 0, 'non_requise', 2, 8, 10, 32000000.00, NULL, NULL, '2026-09-20', NULL, NULL, '2026-06-01 10:00:00', '2026-11-27 10:00:00'),
(11, 'Dessalement solaire pour les petites communes côtières', 'Unités de dessalement par distillation solaire pour les communes de moins de 20 000 habitants.', 'recherche', 'international', 'soumis', 0, 'non_requise', 3, 9, 1, 14200000.00, NULL, NULL, '2026-12-05', NULL, NULL, '2026-10-05 09:00:00', '2026-12-05 18:00:00'),
(12, 'Matériaux composites à base de fibres de palmier', 'Composites biosourcés pour l''isolation thermique des bâtiments.', 'recherche', 'international', 'soumis', 0, 'en_attente', 1, 6, 4, 27500000.00, NULL, NULL, '2026-12-01', NULL, NULL, '2026-10-10 10:00:00', '2026-12-01 11:00:00'),
(13, 'Agrivoltaïsme dans les Hauts Plateaux', 'Cultures sous panneaux photovoltaïques surélevés.', 'recherche', 'national', 'evaluation', 0, 'non_requise', 4, 10, 5, 7400000.00, NULL, NULL, '2026-06-28', NULL, NULL, '2026-02-20 10:00:00', '2026-11-20 10:00:00'),
(14, 'Hydrologie des bassins sahariens', 'Modélisation de la recharge des nappes du Sahara septentrional.', 'recherche', 'international', 'accepte', 0, 'non_requise', 6, 11, 7, 13800000.00, NULL, NULL, '2025-12-08', '2026-04-22', 11, '2025-11-03 13:40:00', '2026-04-22 10:00:00'),
(15, 'Réseaux électriques intelligents et stockage', 'Pilotage du stockage par batteries dans les micro-réseaux.', 'recherche', 'international', 'accepte', 0, 'non_requise', 2, 8, 6, 41000000.00, NULL, NULL, '2025-09-10', '2026-01-28', 8, '2025-03-11 10:00:00', '2026-01-28 10:00:00'),
(16, 'Agriculture de précision par drones', 'Cartographie du stress hydrique par drones dans les vergers de Tlemcen.', 'recherche', 'international', 'accepte', 0, 'non_requise', 10, 12, 7, 11900000.00, NULL, NULL, '2025-12-05', '2026-10-02', 12, '2025-12-01 09:50:00', '2026-10-02 10:00:00'),
(17, 'Énergie solaire en milieu rural', 'Électrification de villages isolés par mini-centrales solaires.', 'recherche', 'national', 'refuse', 0, 'non_requise', 9, 13, 5, 7900000.00, NULL, NULL, '2026-06-25', '2026-10-30', 13, '2026-03-05 10:00:00', '2026-10-30 10:00:00'),
(18, 'Mobilité enseignante vers Montréal', 'Missions d''enseignement de deux semaines en génie des procédés.', 'mobilite', 'international', 'evaluation', 0, 'non_requise', 7, 14, 8, NULL, NULL, NULL, '2026-02-03', NULL, NULL, '2025-12-10 11:10:00', '2026-09-15 10:00:00'),
(19, 'Réseau maghrébin d''écoles doctorales', 'Codirections de thèses et séminaires doctoraux avec la Tunisie.', 'cooperation', 'international', 'draft', 0, 'en_attente', 6, 11, 2, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 10:00:00', '2026-11-25 10:00:00'),
(20, 'Cartographie des sols du Sahel', NULL, 'recherche', 'international', 'intention', 0, 'en_attente', 5, 5, NULL, NULL, 'Comprendre l''éligibilité aux programmes africains', NULL, NULL, NULL, NULL, '2026-12-02 10:00:00', '2026-12-02 10:00:00'),
(21, 'Robotique agricole libre', 'Robots de désherbage à bas coût construits avec des composants libres.', 'recherche', 'international', 'draft', 1, 'non_requise', 7, 14, 9, 5200000.00, NULL, NULL, NULL, NULL, NULL, '2025-11-02 10:00:00', '2026-01-20 10:00:00'),
(22, 'Biocapteurs pour la détection de la brucellose', 'Tests rapides pour l''élevage ovin.', 'recherche', 'international', 'preparation', 1, 'non_requise', 9, 13, 6, 52000000.00, NULL, NULL, NULL, NULL, NULL, '2025-05-25 10:00:00', '2025-09-20 10:00:00'),
(23, 'Ateliers doctoraux en intelligence artificielle', 'Écoles d''hiver communes avec l''université de Munich.', 'formation', 'international', 'intention', 0, 'non_requise', 1, 7, NULL, NULL, 'Trouver un partenaire allemand', '2026-11-20', NULL, NULL, NULL, '2026-11-14 10:00:00', '2026-11-20 10:00:00'),
-- Déclaration rejetée par l'établissement : le motif est dans l'historique, le porteur la corrige et la renvoie
(24, 'Banque de semences des zones arides', 'Collecte et conservation de variétés locales résistantes à la sécheresse.', 'recherche', 'international', 'draft', 0, 'rejetee', 1, 2, 3, 3200000.00, NULL, NULL, NULL, NULL, NULL, '2026-11-25 10:30:00', '2026-11-30 09:10:00');

-- Durées prévues (mois)
UPDATE projet SET maj_le = maj_le, duree_mois = 36 WHERE id IN (1, 4, 9, 12, 14, 16);
UPDATE projet SET maj_le = maj_le, duree_mois = 24 WHERE id IN (3, 5, 11, 13, 15, 17, 19, 21, 22);
UPDATE projet SET maj_le = maj_le, duree_mois = 6  WHERE id IN (2, 18);
UPDATE projet SET maj_le = maj_le, duree_mois = 30 WHERE id = 10;

INSERT INTO projet_partenaire (projet_id, partenaire_id, role, ajoute_le) VALUES
(1, 1, 'partenaire', '2026-11-24'), (1, 3, 'partenaire', '2026-11-28'),
(2, 4, 'accueil', '2026-10-30'),
(4, 2, 'partenaire', '2025-06-01'),
(5, 2, 'partenaire', '2025-10-20'),
(9, 10, 'partenaire', '2026-11-12'), (9, 8, 'partenaire', '2026-11-12'),
(10, 5, 'partenaire', '2026-06-10'), (10, 8, 'partenaire', '2026-06-10'),
(11, 1, 'partenaire', '2026-10-10'), (11, 7, 'partenaire', '2026-10-10'), (11, 3, 'partenaire', '2026-10-12'),
(12, 2, 'partenaire', '2026-10-15'), (12, 8, 'partenaire', '2026-11-10'), (12, 1, 'partenaire', '2026-11-10'),
(14, 6, 'partenaire', '2025-11-15'), (14, 1, 'partenaire', '2025-11-15'), (14, 7, 'partenaire', '2025-11-15'),
(15, 5, 'partenaire', '2025-03-11'), (15, 2, 'coordinateur', '2025-03-11'), (15, 1, 'partenaire', '2025-03-15'),
(16, 7, 'partenaire', '2025-12-01'), (16, 3, 'partenaire', '2025-12-01'), (16, 1, 'partenaire', '2025-12-02'),
(18, 9, 'accueil', '2025-12-15'),
(19, 7, 'partenaire', '2026-11-20'),
(21, 2, 'partenaire', '2025-11-05'),
(22, 1, 'partenaire', '2025-06-01');

INSERT INTO projet_besoin (projet_id, besoin_id) VALUES
(6, 1), (6, 2), (7, 3), (7, 5), (8, 1), (9, 3), (20, 4), (23, 1);

INSERT INTO projet_cause (projet_id, cause_id, type, precision_cause) VALUES
(4, 2, 'refus', 'Consortium jugé trop restreint : un seul partenaire européen'),
(4, 4, 'refus', 'Coûts de personnel surestimés'),
(17, 5, 'refus', 'Méthodologie insuffisamment détaillée'),
(17, 6, 'refus', 'Indicateurs d''impact trop généraux'),
(21, 3, 'abandon', 'Partenaire français trouvé trop tard pour la clôture du 15/01/2026'),
(22, 4, 'non_soumission', 'Budget au-dessus du plafond, impossible à réduire sans perdre un partenaire'),
(22, 2, 'non_soumission', 'Le troisième partenaire s''est retiré');

-- La description ne contient pas de phrase traduite : la page compose le texte dans la langue du lecteur
-- (statuts : colonnes dédiées ; document ou partenaire : son nom ; sinon le texte français de référence)
INSERT INTO historique_projet (projet_id, utilisateur_id, action, ancien_statut, nouveau_statut, description, cree_le) VALUES
(1, 2, 'creation',       NULL, 'intention', '', '2026-11-12 09:20:00'),
(1, 3, 'accompagnement', NULL, NULL, 'Porteur contacté par le service de coopération', '2026-11-18 10:00:00'),
(1, 2, 'statut', 'intention', 'draft', '', '2026-11-20 11:00:00'),
(1, 2, 'partenaire',     NULL, NULL, 'Université de Valence (Espagne)', '2026-11-24 15:00:00'),
(1, 2, 'partenaire',     NULL, NULL, 'CIHEAM Bari (Italie)', '2026-11-28 09:30:00'),
(1, 2, 'budget',         NULL, NULL, 'Informations du projet modifiées', '2026-12-03 17:45:00'),
(2, 2, 'creation', NULL, 'draft', '', '2026-10-30 11:00:00'),
(2, 2, 'statut', 'draft', 'preparation', '', '2026-11-28 15:10:00'),
(3, 2, 'creation', NULL, 'preparation', '', '2026-03-12 10:00:00'),
(3, 2, 'statut', 'preparation', 'soumis', '', '2026-06-20 16:00:00'),
(3, 3, 'validation',     NULL, NULL, 'Déclaration validée par le gestionnaire', '2026-06-22 09:00:00'),
(3, 2, 'statut', 'soumis', 'evaluation', '', '2026-10-14 09:00:00'),
(4, 2, 'creation', NULL, 'preparation', '', '2025-05-20 10:00:00'),
(4, 2, 'statut', 'preparation', 'soumis', '', '2025-09-15 16:20:00'),
(4, 2, 'statut', 'soumis', 'evaluation', '', '2025-10-06 09:00:00'),
(4, 2, 'decision', 'evaluation', 'refuse', '', '2026-02-03 10:00:00'),
(5, 2, 'creation', NULL, 'preparation', '', '2025-10-20 10:00:00'),
(5, 2, 'statut', 'preparation', 'soumis', '', '2026-01-12 14:00:00'),
(5, 2, 'statut', 'soumis', 'evaluation', '', '2026-02-09 09:30:00'),
(5, 2, 'decision', 'evaluation', 'accepte', '', '2026-05-28 10:00:00'),
(6, 2, 'creation', NULL, 'intention', '', '2026-11-12 08:30:00'),
(6, 3, 'accompagnement', NULL, NULL, 'Porteur contacté par le service de coopération', '2026-11-18 14:00:00'),
(7, 5, 'creation', NULL, 'intention', '', '2026-10-26 10:00:00'),
(8, 6, 'creation', NULL, 'intention', '', '2026-11-03 09:00:00'),
(9, 7, 'creation', NULL, 'intention', '', '2026-11-10 10:00:00'),
(9, 7, 'statut', 'intention', 'draft', '', '2026-11-17 16:00:00'),
(10, 8, 'creation', NULL, 'preparation', '', '2026-06-01 10:00:00'),
(10, 8, 'statut', 'preparation', 'soumis', '', '2026-09-20 17:30:00'),
(10, 8, 'statut', 'soumis', 'evaluation', '', '2026-11-27 10:00:00'),
(11, 9, 'creation', NULL, 'preparation', '', '2026-10-05 09:00:00'),
(11, 9, 'statut', 'preparation', 'soumis', '', '2026-12-05 18:00:00'),
(12, 6, 'creation', NULL, 'preparation', '', '2026-10-10 10:00:00'),
(12, 6, 'statut', 'preparation', 'soumis', '', '2026-12-01 11:00:00'),
(13, 10, 'creation', NULL, 'preparation', '', '2026-02-20 10:00:00'),
(13, 10, 'statut', 'preparation', 'soumis', '', '2026-06-28 11:00:00'),
(13, 10, 'statut', 'soumis', 'evaluation', '', '2026-11-20 10:00:00'),
(14, 11, 'creation', NULL, 'preparation', '', '2025-11-03 13:40:00'),
(14, 11, 'statut', 'preparation', 'soumis', '', '2025-12-08 15:00:00'),
(14, 11, 'statut', 'soumis', 'evaluation', '', '2026-01-19 09:00:00'),
(14, 11, 'decision', 'evaluation', 'accepte', '', '2026-04-22 10:00:00'),
(15, 8, 'creation', NULL, 'intention', '', '2025-03-11 10:00:00'),
(15, 8, 'statut', 'intention', 'preparation', '', '2025-05-14 10:00:00'),
(15, 8, 'statut', 'preparation', 'soumis', '', '2025-09-10 18:00:00'),
(15, 8, 'statut', 'soumis', 'evaluation', '', '2025-10-08 09:00:00'),
(15, 8, 'decision', 'evaluation', 'accepte', '', '2026-01-28 10:00:00'),
(16, 12, 'creation', NULL, 'preparation', '', '2025-12-01 09:50:00'),
(16, 12, 'statut', 'preparation', 'soumis', '', '2025-12-05 16:40:00'),
(16, 12, 'statut', 'soumis', 'evaluation', '', '2026-01-19 09:00:00'),
(16, 12, 'decision', 'evaluation', 'accepte', '', '2026-10-02 10:00:00'),
(17, 13, 'creation', NULL, 'preparation', '', '2026-03-05 10:00:00'),
(17, 13, 'statut', 'preparation', 'soumis', '', '2026-06-25 12:00:00'),
(17, 13, 'statut', 'soumis', 'evaluation', '', '2026-09-14 09:00:00'),
(17, 13, 'decision', 'evaluation', 'refuse', '', '2026-10-30 10:00:00'),
(18, 14, 'creation', NULL, 'preparation', '', '2025-12-10 11:10:00'),
(18, 14, 'statut', 'preparation', 'soumis', '', '2026-02-03 15:00:00'),
(18, 14, 'statut', 'soumis', 'evaluation', '', '2026-09-15 10:00:00'),
(19, 11, 'creation', NULL, 'intention', '', '2026-11-20 10:00:00'),
(19, 11, 'statut', 'intention', 'draft', '', '2026-11-25 10:00:00'),
(20, 5, 'creation', NULL, 'intention', '', '2026-12-02 10:00:00'),
(21, 14, 'creation', NULL, 'draft', '', '2025-11-02 10:00:00'),
(21, 14, 'archivage', NULL, NULL, 'Projet archivé : abandon', '2026-01-20 10:00:00'),
(22, 13, 'creation', NULL, 'draft', '', '2025-05-25 10:00:00'),
(22, 13, 'statut', 'draft', 'preparation', '', '2025-07-08 10:00:00'),
(22, 13, 'archivage', NULL, NULL, 'Projet archivé : non soumis', '2025-09-20 10:00:00'),
(23, 7, 'creation', NULL, 'intention', '', '2026-11-14 10:00:00'),
(23, 3, 'accompagnement', NULL, NULL, 'Porteur contacté par le service de coopération', '2026-11-20 10:00:00'),
(24, 2, 'creation',      NULL, 'draft', '', '2026-11-25 10:30:00'),
(24, 3, 'rejet',         NULL, NULL, 'Le budget ne précise pas la part de l''USTHB, et la convention avec le partenaire étranger manque. Joignez les deux, puis renvoyez la déclaration.', '2026-11-30 09:10:00');

INSERT INTO commentaire (projet_id, type, auteur, utilisateur_id, contenu, cree_le) VALUES
(1,  'accompagnement', 'Karim Haddad, service de coopération USTHB', 3, 'Associer un partenaire du sud de la Méditerranée renforcerait l''éligibilité PRIMA.', '2026-11-18 10:05:00'),
(4,  'evaluation', 'Panel d''évaluation Horizon Europe', NULL, 'Le plan de gestion des données doit préciser l''hébergement et l''accès ouvert.', '2026-02-01 10:00:00'),
(17, 'evaluation', 'Comité sectoriel PNR', NULL, 'Les indicateurs d''impact sont trop généraux pour un projet de 24 mois.', '2026-10-28 10:00:00'),
(16, 'recommandation', 'Panel d''évaluation PRIMA', NULL, 'Consortium équilibré, mais le rôle du partenaire tunisien reste à préciser.', '2026-09-30 10:00:00'),
(14, 'recommandation', 'Panel d''évaluation PRIMA', NULL, 'Prévoir un plan de diffusion des données hydrologiques vers les agences de bassin.', '2026-04-20 10:00:00');

-- -----------------------------------------------------------------------------
-- Limitation du débit (connexion, inscription)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tentative (
  id      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  action  VARCHAR(20)  NOT NULL,                       -- 'connexion' ou 'inscription'
  cle     VARCHAR(190) NOT NULL,                       -- identifiant saisi (en minuscules) ou adresse IP
  moment  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentative (action, cle, moment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Journal des connexions (consulté par l'administrateur)
CREATE TABLE IF NOT EXISTS journal_connexion (
  id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  utilisateur_id  INT UNSIGNED NULL,                    -- NULL si l'identifiant saisi n'existe pas
  identifiant     VARCHAR(150) NOT NULL,                -- tel que saisi
  evenement       ENUM('succes','echec','bloque','code_faux','code_bloque','2fa_activee','2fa_reinitialisee','deconnexion','expiration','mdp_change') NOT NULL,
  ip              VARCHAR(45)  NOT NULL,
  navigateur      VARCHAR(255) NOT NULL DEFAULT '',
  moment          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_journal_moment (moment),
  INDEX idx_journal_utilisateur (utilisateur_id, moment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Données de démonstration (le sujet exige au moins 3 lignes par table). Dates passées : elles ne bloquent personne
-- (les tentatives de plus de 24 heures sont ignorées et purgées à la première connexion).
INSERT INTO profil (utilisateur_id, grade, fonction, laboratoire, domaines, orcid, langues, telephone, presentation) VALUES
((SELECT id FROM utilisateur WHERE login = 'user'), 'maitre_conferences_b', NULL, 'Laboratoire des systèmes intelligents (LSI)',
 'Agriculture de précision, Internet des objets, Ressources en eau', '0000-0002-1825-0097', 'Arabe, Français, Anglais', NULL,
 'Je travaille sur les capteurs à bas coût pour l''irrigation dans les régions arides. Je cherche des partenaires méditerranéens pour passer du prototype au terrain.'),
((SELECT id FROM utilisateur WHERE login = 'gestionnaire'), 'administratif', 'Responsable de la coopération internationale', NULL,
 NULL, NULL, 'Arabe, Français, Anglais', '023 93 41 00',
 'J''accompagne les porteurs de l''USTHB du premier contact avec un programme jusqu''à la décision : montage du dossier, recherche de partenaires, calendrier.'),
((SELECT id FROM utilisateur WHERE login = 'meriem.saadi'), 'doctorant', NULL, 'Laboratoire de génie des procédés',
 'Énergies renouvelables, Dessalement solaire', NULL, 'Arabe, Français', NULL,
 'Doctorante en troisième année, je prépare une mobilité de six mois dans un laboratoire européen.'),
((SELECT id FROM utilisateur WHERE login = 'lyes.amrani'), 'professeur', NULL, 'Laboratoire d''informatique médicale',
 'Imagerie médicale, Apprentissage automatique', '0000-0001-5109-3700', 'Arabe, Français, Anglais', NULL, NULL);

INSERT INTO profil (utilisateur_id, grade, laboratoire, domaines, langues) VALUES
((SELECT id FROM utilisateur WHERE login = 'rachid.belkacem'), 'maitre_conferences_a', 'Laboratoire de chimie des matériaux', 'Recyclage des batteries, Hydrométallurgie, Énergies renouvelables', 'Arabe, Français, Anglais'),
((SELECT id FROM utilisateur WHERE login = 'amine.zerrouki'), 'professeur', 'Laboratoire des méthodes de conception de systèmes (LMCS)', 'Cybersécurité, Réseaux électriques intelligents, Apprentissage automatique', 'Arabe, Français, Anglais'),
((SELECT id FROM utilisateur WHERE login = 'sofiane.rahmani'), 'maitre_conferences_a', 'Laboratoire énergétique et environnement', 'Dessalement solaire, Ressources en eau, Énergies renouvelables', 'Arabe, Français, Anglais'),
((SELECT id FROM utilisateur WHERE login = 'yasmine.khelifi'), 'maitre_conferences_b', 'Laboratoire des productions végétales', 'Agrivoltaïsme, Agriculture de précision', 'Arabe, Français, Anglais'),
((SELECT id FROM utilisateur WHERE login = 'houda.mebarki'), 'directeur_recherche', 'Laboratoire de géologie et environnement', 'Hydrologie, Ressources en eau, Changement climatique', 'Arabe, Français, Anglais'),
((SELECT id FROM utilisateur WHERE login = 'imane.boudiaf'), 'maitre_conferences_a', 'Laboratoire de télédétection', 'Agriculture de précision, Télédétection par drones, Ressources en eau', 'Arabe, Français, Anglais'),
((SELECT id FROM utilisateur WHERE login = 'nadia.ouali'), 'maitre_recherche', 'Laboratoire de microbiologie appliquée', 'Biocapteurs, Santé animale, Énergies renouvelables', 'Arabe, Français, Anglais'),
((SELECT id FROM utilisateur WHERE login = 'khaled.mansour'), 'professeur', 'Laboratoire de génie des procédés', 'Robotique agricole, Génie des procédés', 'Arabe, Français, Anglais');

INSERT INTO notification (utilisateur_id, projet_id, type, echeance, lue_le, cree_le) VALUES
(2, 3,  'validee',   NULL,         '2026-06-22 11:20:00', '2026-06-22 09:00:00'),
(2, 1,  'commentaire', NULL,       '2026-11-18 15:30:00', '2026-11-18 10:05:00'),
(2, 24, 'rejetee',   NULL,         NULL,                  '2026-11-30 09:10:00'),
(2, 1,  'echeance',  '2026-12-11', NULL,                  '2026-12-04 08:15:00'),
(3, 5,  'accepte',   NULL,         '2026-05-29 08:40:00', '2026-05-28 10:00:00'),
(3, 12, 'a_valider', NULL,         NULL,                  '2026-10-10 10:00:00'),
(3, 1,  'echeance',  '2026-12-11', NULL,                  '2026-12-04 08:32:00'),
(17, 19, 'a_valider', NULL,        NULL,                  '2026-11-20 10:00:00'),
(16, 20, 'a_valider', NULL,        NULL,                  '2026-12-02 10:00:00'),
(4, 16, 'accepte',   NULL,         '2026-10-04 09:05:00', '2026-10-02 10:00:00'),
(4, 17, 'refuse',    NULL,         NULL,                  '2026-10-30 10:00:00');

INSERT INTO tentative (action, cle, moment) VALUES
('connexion',   'id:admin',            '2026-11-28 22:14:05'),
('connexion',   'ip:197.112.34.18',    '2026-11-28 22:14:05'),
('inscription', 'ip:105.98.211.4',     '2026-12-02 09:31:40');

INSERT INTO journal_connexion (utilisateur_id, identifiant, evenement, ip, navigateur, moment) VALUES
((SELECT id FROM utilisateur WHERE login = 'ministere'), 'ministere', 'succes',      '41.111.20.7',    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/133.0', '2026-12-03 08:42:10'),
((SELECT id FROM utilisateur WHERE login = 'admin'),     'admin',     'echec',       '197.112.34.18',  'Mozilla/5.0 (X11; Linux x86_64) Chrome/131.0',            '2026-11-28 22:14:05'),
((SELECT id FROM utilisateur WHERE login = 'user'),      'user',      'deconnexion', '105.235.130.92', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1) Safari/604.1',   '2026-12-04 17:05:51');

INSERT INTO document (projet_id, nom, chemin, type_mime, taille, cree_le) VALUES
(1,  'Note de cadrage.pdf',        'projets/1/note-de-cadrage.pdf',        'application/pdf', 845, '2026-11-20 11:10:00'),
(1,  'Budget prévisionnel.csv',    'projets/1/budget-previsionnel.csv',    'text/csv', 151, '2026-12-03 17:40:00'),
(3,  'Accusé de soumission.pdf',   'projets/3/accuse-de-soumission.pdf',   'application/pdf', 748, '2026-06-20 16:05:00'),
(16, 'Notification d''acceptation.pdf', 'projets/16/notification-acceptation.pdf', 'application/pdf', 776, '2026-10-02 10:05:00');

-- Dates de démonstration : le scénario est écrit au 06/12/2026, puis tout est décalé au jour de l'import. Le jour où le
-- script est importé, l'appel PRIMA 2027 clôt toujours à J-5, les autres échéances et l'historique suivent.
SET @j = DATEDIFF(CURDATE(), '2026-12-06');
UPDATE appel SET date_cloture = date_cloture + INTERVAL @j DAY, date_ouverture = date_ouverture + INTERVAL @j DAY;
UPDATE utilisateur SET cree_le = cree_le + INTERVAL @j DAY;
UPDATE partenaire SET cree_le = cree_le + INTERVAL @j DAY;
UPDATE projet SET cree_le = cree_le + INTERVAL @j DAY, maj_le = maj_le + INTERVAL @j DAY, date_soumission = date_soumission + INTERVAL @j DAY,
  date_decision = date_decision + INTERVAL @j DAY, accompagnement_contacte_le = accompagnement_contacte_le + INTERVAL @j DAY;
UPDATE projet_partenaire SET ajoute_le = ajoute_le + INTERVAL @j DAY;
UPDATE historique_projet SET cree_le = cree_le + INTERVAL @j DAY;
UPDATE commentaire SET cree_le = cree_le + INTERVAL @j DAY;
UPDATE document SET cree_le = cree_le + INTERVAL @j DAY;
UPDATE notification SET cree_le = cree_le + INTERVAL @j DAY, lue_le = lue_le + INTERVAL @j DAY, echeance = echeance + INTERVAL @j DAY;
UPDATE tentative SET moment = moment + INTERVAL @j DAY;
UPDATE journal_connexion SET moment = moment + INTERVAL @j DAY;
