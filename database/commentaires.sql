-- Mise à jour « commentaires » (décembre 2026) : à importer UNE FOIS dans une base déjà en place, AVANT de déployer le code
-- (phpMyAdmin > base > Importer), après notifications.sql. Une installation neuve avec TDW.sql la contient déjà.

-- Le porteur est prévenu d'un commentaire sur son projet et d'un projet déclaré en son nom par le gestionnaire
ALTER TABLE notification
  MODIFY type ENUM('a_valider','validee','rejetee','accepte','refuse','echeance','commentaire','declaree') NOT NULL;
