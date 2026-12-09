-- Mise à jour de sécurité (décembre 2026) : à importer UNE FOIS dans une base déjà en place
-- (phpMyAdmin > base > Importer). Une installation neuve avec TDW.sql contient déjà tout ceci.

-- 1. Limitation du débit : tentatives de connexion échouées, codes de double authentification, inscriptions
CREATE TABLE IF NOT EXISTS tentative (
  id      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  action  VARCHAR(20)  NOT NULL,                       -- 'connexion', 'code' ou 'inscription'
  cle     VARCHAR(190) NOT NULL,                       -- identifiant saisi (en minuscules), compte ou adresse IP
  moment  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentative (action, cle, moment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- 2. Double authentification (administrateur et ministère)
ALTER TABLE utilisateur
  ADD COLUMN totp_secret      VARCHAR(64) NULL AFTER archive,
  ADD COLUMN totp_active      TINYINT(1) NOT NULL DEFAULT 0 AFTER totp_secret,
  ADD COLUMN totp_dernier_pas BIGINT NULL AFTER totp_active;

-- 3. Journal des connexions
CREATE TABLE IF NOT EXISTS journal_connexion (
  id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  utilisateur_id  INT UNSIGNED NULL,                    -- NULL si l'identifiant saisi n'existe pas
  identifiant     VARCHAR(150) NOT NULL,                -- tel que saisi
  evenement       ENUM('succes','echec','bloque','code_faux','code_bloque','2fa_activee','2fa_reinitialisee','deconnexion','expiration') NOT NULL,
  ip              VARCHAR(45)  NOT NULL,
  navigateur      VARCHAR(255) NOT NULL DEFAULT '',
  moment          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_journal_moment (moment),
  INDEX idx_journal_utilisateur (utilisateur_id, moment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
