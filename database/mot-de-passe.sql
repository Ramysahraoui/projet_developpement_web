-- Mot de passe oublié (décembre 2026) : à importer UNE FOIS dans une base déjà en place, AVANT de déployer le code
-- (phpMyAdmin > base > Importer), après securite.sql. Une installation neuve avec TDW.sql contient déjà tout ceci.

-- 1. Journal des connexions : un mot de passe changé y est noté
ALTER TABLE journal_connexion
  MODIFY evenement ENUM('succes','echec','bloque','code_faux','code_bloque','2fa_activee','2fa_reinitialisee','deconnexion','expiration','mdp_change') NOT NULL;

-- 2. Lien de réinitialisation : seule son empreinte est gardée, avec sa date d'expiration
ALTER TABLE utilisateur
  ADD COLUMN jeton_mdp        CHAR(64) NULL AFTER jeton_confirmation,
  ADD COLUMN jeton_mdp_expire DATETIME NULL AFTER jeton_mdp;
