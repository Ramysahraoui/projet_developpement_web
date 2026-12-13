-- Mise à jour « historique » (décembre 2026) : à importer UNE FOIS dans une base déjà en place
-- (phpMyAdmin > base > Importer). Une installation neuve avec TDW.sql la contient déjà ; la réimporter ne change rien.
-- L'historique n'enregistre plus de phrase traduite : la fiche projet compose le texte dans la langue du lecteur.
-- Ces requêtes ramènent les lignes déjà écrites au nouveau format.
SET NAMES utf8mb4 COLLATE utf8mb4_bin;

-- Changements de statut : les statuts sont dans leurs colonnes, la phrase est composée à l'affichage
UPDATE historique_projet SET description = '' WHERE action IN ('creation', 'statut', 'decision');

-- Document ou partenaire : seul le nom est gardé
UPDATE historique_projet SET description = SUBSTRING(description, CHAR_LENGTH('Document ajouté : ') + 1)
 WHERE action = 'document' AND description LIKE 'Document ajouté : %';
UPDATE historique_projet SET description = SUBSTRING(description, CHAR_LENGTH('Partenaire ajouté : ') + 1)
 WHERE action = 'partenaire' AND description LIKE 'Partenaire ajouté : %';

-- Les autres actions reprennent le texte français de référence, qui est aussi la clé de traduction
UPDATE historique_projet SET description = 'Informations du projet modifiées' WHERE action = 'budget';
UPDATE historique_projet SET description = 'Porteur contacté par le service de coopération' WHERE action = 'accompagnement';
UPDATE historique_projet SET description = IF(description LIKE '%rejet%', 'Déclaration rejetée par le gestionnaire', 'Déclaration validée par le gestionnaire')
 WHERE action = 'validation';
UPDATE historique_projet SET description = CASE
    WHEN description LIKE '%sorti des archives%' THEN 'Projet sorti des archives'
    WHEN description LIKE 'Projet archivé : abandon%' THEN 'Projet archivé : abandon'
    WHEN description LIKE 'Projet archivé : %' THEN 'Projet archivé : non soumis'
    ELSE 'Projet archivé' END
 WHERE action = 'archivage';
