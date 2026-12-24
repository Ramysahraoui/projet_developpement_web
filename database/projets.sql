-- Mise à jour « projets » (décembre 2026) : à importer UNE FOIS dans une base déjà en place, AVANT de déployer le code
-- (phpMyAdmin > base > Importer), après notifications.sql. Une installation neuve avec TDW.sql la contient déjà.

-- Partenaire ou document retiré d'un projet avant sa soumission : le retrait reste dans l'historique
ALTER TABLE historique_projet
  MODIFY action ENUM('creation','statut','partenaire','budget','document','retrait','accompagnement','validation','rejet','decision','archivage') NOT NULL;
