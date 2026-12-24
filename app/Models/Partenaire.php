<?php
namespace App\Models;

use App\Core\Model;

/** Partenaires internationaux (§6) et données de la carte (§7). */
final class Partenaire extends Model
{
    /** Projets pris en compte : non archivés et visibles au niveau national */
    private const PROJET_VISIBLE = 'p.archive = 0 AND ' . Projet::VALIDEES;

    /** Filtres : pays, continent, programme, établissement, année (période) */
    private function conditions(array $f): array
    {
        $where = '1 = 1';
        $params = [];
        $egal = ['pays' => 'pa.pays_code', 'continent' => 'py.continent'];
        foreach ($egal as $cle => $col) {
            if (($f[$cle] ?? '') !== '') { $where .= " AND $col = ?"; $params[] = $f[$cle]; }
        }
        // Filtres portant sur les projets communs
        $projet = ['programme' => 'a.programme_id', 'etablissement' => 'p.etablissement_id', 'annee' => 'COALESCE(a.annee, YEAR(p.cree_le))'];
        foreach ($projet as $cle => $col) {
            if (($f[$cle] ?? '') !== '') {
                $where .= " AND EXISTS (SELECT 1 FROM projet_partenaire pp2 JOIN projet p ON p.id = pp2.projet_id LEFT JOIN appel a ON a.id = p.appel_id
                                         WHERE pp2.partenaire_id = pa.id AND $col = ?)";
                $params[] = $f[$cle];
            }
        }
        if (($f['q'] ?? '') !== '') {
            $where .= ' AND LOWER(CONCAT_WS(" ", pa.nom, pa.ville, py.nom)) LIKE ?';
            $params[] = '%' . mb_strtolower($f['q']) . '%';
        }
        return [$where, $params];
    }

    /** Partenaires avec leurs projets communs, soumis et acceptés ; les plus actifs d'abord. */
    public function lister(array $f = []): array
    {
        [$where, $params] = $this->conditions($f);
        return $this->lignes(
            "SELECT pa.id, pa.nom, pa.ville, pa.pays_code, py.nom AS pays, py.continent, pa.latitude, pa.longitude,
                    COUNT(DISTINCT p.id) AS nb_projets,
                    COUNT(DISTINCT CASE WHEN p.statut IN " . Projet::SOUMIS . " THEN p.id END) AS nb_soumis,
                    COUNT(DISTINCT CASE WHEN p.statut = 'accepte' THEN p.id END) AS nb_acceptes,
                    GROUP_CONCAT(DISTINCT e.sigle ORDER BY e.sigle SEPARATOR ', ') AS etablissements
               FROM partenaire pa
               JOIN pays py ON py.code = pa.pays_code
          LEFT JOIN projet_partenaire pp ON pp.partenaire_id = pa.id
          LEFT JOIN projet p ON p.id = pp.projet_id AND " . self::PROJET_VISIBLE . "
          LEFT JOIN etablissement e ON e.id = p.etablissement_id
              WHERE pa.archive = 0 AND $where
           GROUP BY pa.id, pa.nom, pa.ville, pa.pays_code, py.nom, py.continent, pa.latitude, pa.longitude
           ORDER BY nb_projets DESC, nb_acceptes DESC, pa.nom",
            $params
        );
    }

    public function trouver(int $id): ?array
    {
        return $this->ligne('SELECT pa.*, py.nom AS pays, py.continent, e.sigle AS etablissement FROM partenaire pa
                               JOIN pays py ON py.code = pa.pays_code LEFT JOIN etablissement e ON e.id = pa.etablissement_id WHERE pa.id = ?', [$id]);
    }

    public function projets(int $id): array
    {
        return $this->lignes("SELECT p.id, p.titre, p.statut, p.archive, p.validation, p.etablissement_id, " . Projet::PORTEUR . ", pp.role, e.sigle AS etablissement, pr.nom AS programme
                                FROM projet_partenaire pp JOIN projet p ON p.id = pp.projet_id
                                JOIN etablissement e ON e.id = p.etablissement_id JOIN utilisateur u ON u.id = p.porteur_id
                           LEFT JOIN appel a ON a.id = p.appel_id LEFT JOIN programme pr ON pr.id = a.programme_id
                               WHERE pp.partenaire_id = ? AND " . self::PROJET_VISIBLE . " ORDER BY p.maj_le DESC, p.id DESC", [$id]);
    }

    /**
     * N'ajoute le partenaire que s'il n'existe pas encore (même nom, même ville, même pays,
     * sans tenir compte des majuscules, des accents ni des espaces en trop). Renvoie son identifiant.
     */
    public function trouverOuCreer(string $nom, string $ville, string $pays, ?int $etablissementId): int
    {
        [$nom, $ville] = preg_replace('/\s+/u', ' ', [$nom, $ville]);
        $id = $this->valeur('SELECT id FROM partenaire WHERE nom COLLATE utf8mb4_unicode_ci = ? AND ville COLLATE utf8mb4_unicode_ci = ? AND pays_code = ? ORDER BY archive, id LIMIT 1', [$nom, $ville, $pays]);
        if ($id) return (int) $id;
        // Sans géocodage en ligne : le marqueur est placé au centre du pays
        $centre = $this->ligne('SELECT latitude, longitude FROM pays WHERE code = ?', [$pays]);
        return $this->executer('INSERT INTO partenaire (nom, ville, pays_code, etablissement_id, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)',
            [$nom, $ville, $pays, $etablissementId, $centre['latitude'] ?? null, $centre['longitude'] ?? null]);
    }

    /** Renvoie false si le partenaire était déjà associé au projet. */
    public function associer(int $projetId, int $partenaireId, string $role): bool
    {
        return $this->executer('INSERT IGNORE INTO projet_partenaire (projet_id, partenaire_id, role, ajoute_le) VALUES (?, ?, ?, CURDATE())',
            [$projetId, $partenaireId, $role]) > 0;
    }

    /** Partenaire associé par erreur : l'association est retirée (le partenaire reste dans l'annuaire). */
    public function dissocier(int $projetId, int $partenaireId): bool
    {
        return $this->executer('DELETE FROM projet_partenaire WHERE projet_id = ? AND partenaire_id = ?', [$projetId, $partenaireId]) > 0;
    }

    /**
     * Suggestions : partenaires de projets acceptés dans le même programme, avec d'autres
     * établissements, et pas encore associés à ce projet.
     */
    public function suggestions(array $p): array
    {
        if (!$p['programme_id']) return [];
        return $this->lignes("SELECT pa.id, pa.nom, pa.ville, py.nom AS pays, COUNT(DISTINCT p2.id) AS nb_acceptes,
                                     GROUP_CONCAT(DISTINCT e.sigle SEPARATOR ', ') AS etablissements
                                FROM partenaire pa JOIN pays py ON py.code = pa.pays_code
                                JOIN projet_partenaire pp ON pp.partenaire_id = pa.id
                                JOIN projet p2 ON p2.id = pp.projet_id AND p2.statut = 'accepte' AND p2.validation IN ('non_requise','validee')
                                JOIN appel a ON a.id = p2.appel_id AND a.programme_id = ?
                                JOIN etablissement e ON e.id = p2.etablissement_id
                               WHERE p2.etablissement_id <> ? AND pa.archive = 0
                                 AND pa.id NOT IN (SELECT partenaire_id FROM projet_partenaire WHERE projet_id = ?)
                            GROUP BY pa.id, pa.nom, pa.ville, py.nom ORDER BY nb_acceptes DESC, pa.nom, pa.id LIMIT 5", [$p['programme_id'], $p['etablissement_id'], $p['id']]);
    }

    /** Nombre de partenaires et de projets communs par pays (ou par continent) */
    public function parPays(array $f = [], string $niveau = 'pays'): array
    {
        [$where, $params] = $this->conditions($f);
        $cle = $niveau === 'continent' ? 'py.continent' : 'py.nom';
        return $this->lignes("SELECT $cle AS libelle, COUNT(DISTINCT pa.id) AS partenaires, COUNT(DISTINCT p.id) AS projets
                                FROM partenaire pa JOIN pays py ON py.code = pa.pays_code
                           LEFT JOIN projet_partenaire pp ON pp.partenaire_id = pa.id
                           LEFT JOIN projet p ON p.id = pp.projet_id AND " . self::PROJET_VISIBLE . "
                               WHERE pa.archive = 0 AND $where GROUP BY $cle ORDER BY projets DESC, partenaires DESC, libelle", $params);
    }

    /** Page publique : pays partenaires (agrégés, sans détail des projets) et position de l'Algérie. */
    public function paysPublics(): array
    {
        $pays = $this->lignes("SELECT py.code, py.latitude AS lat, py.longitude AS lng, COUNT(DISTINCT pa.id) AS partenaires
                                 FROM pays py JOIN partenaire pa ON pa.pays_code = py.code AND pa.archive = 0
                                WHERE py.code <> 'DZ' AND py.latitude IS NOT NULL GROUP BY py.code, py.latitude, py.longitude ORDER BY partenaires DESC, py.code");
        $dz = $this->ligne("SELECT latitude AS lat, longitude AS lng FROM pays WHERE code = 'DZ'");
        return ['dz' => $dz ?: ['lat' => 36.75, 'lng' => 3.06], 'pays' => $pays];
    }

    /** Données de la carte : pays, partenaires, et pour chacun ses projets et établissements algériens. */
    public function carte(): array
    {
        $pays = $this->lignes("SELECT py.code, py.nom, py.continent, py.latitude, py.longitude,
                                      COUNT(DISTINCT pa.id) AS partenaires, COUNT(DISTINCT p.id) AS projets
                                 FROM pays py JOIN partenaire pa ON pa.pays_code = py.code AND pa.archive = 0
                            LEFT JOIN projet_partenaire pp ON pp.partenaire_id = pa.id
                            LEFT JOIN projet p ON p.id = pp.projet_id AND " . self::PROJET_VISIBLE . "
                                WHERE py.code <> 'DZ' GROUP BY py.code, py.nom, py.continent, py.latitude, py.longitude");
        $partenaires = $this->lignes("SELECT pa.id, pa.nom, pa.ville, pa.pays_code, pa.latitude, pa.longitude FROM partenaire pa WHERE pa.archive = 0 AND pa.latitude IS NOT NULL");
        $liens = $this->lignes("SELECT pp.partenaire_id, p.id, p.titre, p.statut, e.sigle AS etablissement
                                  FROM projet_partenaire pp JOIN projet p ON p.id = pp.projet_id AND " . self::PROJET_VISIBLE . "
                                  JOIN etablissement e ON e.id = p.etablissement_id");
        $parPartenaire = [];
        foreach ($liens as $l) $parPartenaire[$l['partenaire_id']][] = ['id' => (int) $l['id'], 'titre' => $l['titre'], 'statut' => $l['statut'], 'etablissement' => $l['etablissement']];
        foreach ($partenaires as &$pa) $pa['projets'] = $parPartenaire[$pa['id']] ?? [];
        return ['pays' => $pays, 'partenaires' => $partenaires];
    }
}
