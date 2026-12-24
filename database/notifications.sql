-- Mise à jour « notifications » (décembre 2026) : à importer UNE FOIS dans une base déjà en place, AVANT de déployer le code
-- (phpMyAdmin > base > Importer). Une installation neuve avec TDW.sql la contient déjà ; la réimporter ne change rien.
SET NAMES utf8mb4 COLLATE utf8mb4_bin;

-- 1. Motif du rejet : écrit par l'établissement, gardé dans l'historique du projet
ALTER TABLE historique_projet
  MODIFY action ENUM('creation','statut','partenaire','budget','document','accompagnement','validation','rejet','decision','archivage') NOT NULL,
  MODIFY description VARCHAR(500) NOT NULL;

-- 2. Notifications (la cloche) : seul le type de l'événement est enregistré, la phrase est composée dans la langue du lecteur
CREATE TABLE IF NOT EXISTS notification (
  id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  utilisateur_id  INT UNSIGNED NOT NULL,                -- destinataire
  projet_id       INT UNSIGNED NOT NULL,
  type            ENUM('a_valider','validee','rejetee','accepte','refuse','echeance') NOT NULL,
  echeance        DATE NULL,                            -- clôture rappelée ; la clé unique évite deux rappels pour la même date
  lue_le          DATETIME NULL,                        -- NULL : non lue
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (projet_id)      REFERENCES projet(id)      ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY uq_notification_echeance (utilisateur_id, projet_id, echeance),
  INDEX idx_notification_non_lues (utilisateur_id, lue_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Reprise de l'existant, seulement au premier import : les déclarations en attente sont signalées aux gestionnaires de
-- l'établissement ; les décisions déjà rendues entrent dans la liste du ministère et des gestionnaires comme déjà lues.
SET @premier_import = (SELECT COUNT(*) = 0 FROM notification);
INSERT INTO notification (utilisateur_id, projet_id, type, cree_le)
SELECT u.id, p.id, 'a_valider', p.cree_le FROM projet p
  JOIN utilisateur u ON u.role = 'gestionnaire' AND u.archive = 0 AND u.etablissement_id = p.etablissement_id
 WHERE @premier_import AND p.validation = 'en_attente' AND p.archive = 0;
INSERT INTO notification (utilisateur_id, projet_id, type, lue_le, cree_le)
SELECT u.id, p.id, p.statut, p.date_decision, p.date_decision FROM projet p
  JOIN utilisateur u ON u.archive = 0 AND (u.role = 'ministere' OR (u.role = 'gestionnaire' AND u.etablissement_id = p.etablissement_id))
 WHERE @premier_import AND p.statut IN ('accepte','refuse') AND p.date_decision IS NOT NULL
   AND p.validation IN ('non_requise','validee') AND NOT (p.decision_saisie_par <=> u.id);

-- 3. Annuaire des chercheurs : domaines de recherche des comptes de démonstration (un profil déjà rempli n'est pas modifié).
-- Un compte qui n'existe pas dans cette base est ignoré.
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'maitre_conferences_a', 'Laboratoire de chimie des matériaux', 'Recyclage des batteries, Hydrométallurgie, Énergies renouvelables', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'rachid.belkacem';
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'professeur', 'Laboratoire des méthodes de conception de systèmes (LMCS)', 'Cybersécurité, Réseaux électriques intelligents, Apprentissage automatique', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'amine.zerrouki';
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'maitre_conferences_a', 'Laboratoire énergétique et environnement', 'Dessalement solaire, Ressources en eau, Énergies renouvelables', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'sofiane.rahmani';
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'maitre_conferences_b', 'Laboratoire des productions végétales', 'Agrivoltaïsme, Agriculture de précision', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'yasmine.khelifi';
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'directeur_recherche', 'Laboratoire de géologie et environnement', 'Hydrologie, Ressources en eau, Changement climatique', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'houda.mebarki';
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'maitre_conferences_a', 'Laboratoire de télédétection', 'Agriculture de précision, Télédétection par drones, Ressources en eau', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'imane.boudiaf';
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'maitre_recherche', 'Laboratoire de microbiologie appliquée', 'Biocapteurs, Santé animale, Énergies renouvelables', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'nadia.ouali';
INSERT IGNORE INTO profil (utilisateur_id, grade, laboratoire, domaines, langues)
SELECT id, 'professeur', 'Laboratoire de génie des procédés', 'Robotique agricole, Génie des procédés', 'Arabe, Français, Anglais' FROM utilisateur WHERE login = 'khaled.mansour';
