-- Mise à jour de sécurité (décembre 2026) : à importer UNE FOIS dans la base existante
-- (phpMyAdmin > base > Importer). Déjà inclus dans TDW.sql pour une installation neuve.
-- Table de limitation du débit : tentatives de connexion échouées et inscriptions.
CREATE TABLE IF NOT EXISTS tentative (
  id      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  action  VARCHAR(20)  NOT NULL,                       -- 'connexion' ou 'inscription'
  cle     VARCHAR(190) NOT NULL,                       -- identifiant saisi (en minuscules) ou adresse IP
  moment  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentative (action, cle, moment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
