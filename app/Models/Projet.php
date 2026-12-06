<?php
namespace App\Models;

use App\Core\Model;

final class Projet extends Model
{
    public const STATUTS = ['intention', 'draft', 'preparation', 'soumis', 'evaluation', 'accepte', 'refuse'];

    /**
     * Conditions SQL limitant les projets visibles selon le rôle :
     * le porteur voit les siens, le gestionnaire ceux de son établissement, le ministère et l'admin tout.
     */
    private function perimetre(array $u): array
    {
        return match ($u['role']) {
            'porteur'      => ['p.porteur_id = ?', [$u['id']]],
            'gestionnaire' => ['p.etablissement_id = ?', [$u['etablissement_id']]],
            default        => ['1 = 1', []],
        };
    }

    /** Nombre de projets non archivés par statut, dans l'ordre du cycle de vie. */
    public function compterParStatut(array $u): array
    {
        [$where, $params] = $this->perimetre($u);
        $compte = array_fill_keys(self::STATUTS, 0);
        $lignes = $this->lignes("SELECT p.statut, COUNT(*) AS n FROM projet p WHERE p.archive = 0 AND $where GROUP BY p.statut", $params);
        foreach ($lignes as $l) $compte[$l['statut']] = (int) $l['n'];
        return $compte;
    }

    /**
     * Liste filtrée et paginée. Les projets dont l'appel est en cours passent en premier (clôture la plus
     * proche d'abord), puis les autres du plus récemment modifié au plus ancien.
     * @return array{0: array, 1: int} lignes, total
     */
    public function lister(array $u, array $filtres, int $page, int $parPage): array
    {
        [$where, $params] = $this->perimetre($u);
        $where .= ' AND p.archive = 0';
        if (in_array($filtres['statut'] ?? '', self::STATUTS, true)) {
            $where .= ' AND p.statut = ?';
            $params[] = $filtres['statut'];
        }
        if (($filtres['q'] ?? '') !== '') {
            // utf8mb4_bin distingue la casse : on compare en minuscules
            $where .= ' AND LOWER(p.titre) LIKE ?';
            $params[] = '%' . mb_strtolower($filtres['q']) . '%';
        }

        $depuis = "FROM projet p
                     JOIN etablissement e ON e.id = p.etablissement_id
                     JOIN utilisateur u ON u.id = p.porteur_id
                LEFT JOIN appel a ON a.id = p.appel_id
                LEFT JOIN programme pr ON pr.id = a.programme_id
                    WHERE $where";
        $total = (int) $this->valeur("SELECT COUNT(*) $depuis", $params);
        $lignes = $this->lignes(
            "SELECT p.id, p.titre, p.statut, p.archive, p.nature, p.budget_estime, p.maj_le,
                    e.sigle AS etablissement, CONCAT(u.prenom, ' ', u.nom) AS porteur,
                    pr.nom AS programme, a.date_cloture
               $depuis
           ORDER BY (a.date_cloture >= CURDATE()) DESC, CASE WHEN a.date_cloture >= CURDATE() THEN a.date_cloture END, p.maj_le DESC
              LIMIT $parPage OFFSET " . (($page - 1) * $parPage),
            $params
        );
        return [$lignes, $total];
    }
}
