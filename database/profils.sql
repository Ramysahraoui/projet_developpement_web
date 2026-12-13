-- Mise à jour « profils » (décembre 2026) : à importer UNE FOIS dans une base déjà en place
-- (phpMyAdmin > base > Importer), après database/securite.sql. Une installation neuve avec TDW.sql la contient déjà.
SET NAMES utf8mb4 COLLATE utf8mb4_bin;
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

INSERT IGNORE INTO profil (utilisateur_id, grade, fonction, laboratoire, domaines, orcid, langues, telephone, presentation) VALUES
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
