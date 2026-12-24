<?php
namespace App\Models;

use App\Core\Model;

/**
 * Indicateurs du tableau de bord (§4), de l'analyse des échecs (§5) et des questions du ministère.
 * Chaque méthode reçoit le périmètre de l'utilisateur et, au besoin, un établissement.
 */
final class Statistiques extends Model
{
    private string $where;
    private array $params;

    public function __construct(array $u, ?int $etablissementId = null)
    {
        parent::__construct();
        [$this->where, $this->params] = Projet::perimetre($u);
        if ($etablissementId) {
            $this->where .= ' AND p.etablissement_id = ?';
            $this->params[] = $etablissementId;
        }
    }

    private function q(string $sql, array $extra = []): array
    {
        return $this->lignes(str_replace('{W}', $this->where, $sql), [...$this->params, ...$extra]);
    }

    /** Compteurs du cycle de vie (archives comprises : un projet abandonné reste une intention ou un draft). */
    public function compteurs(): array
    {
        $c = $this->q("SELECT COUNT(*) AS total,
                              SUM(p.statut = 'intention') AS intentions,
                              SUM(p.statut IN ('draft','preparation')) AS drafts,
                              SUM(p.statut IN ('draft','preparation') AND p.archive = 1) AS drafts_abandonnes,
                              SUM(p.statut = 'intention' AND p.archive = 1) AS intentions_abandonnees,
                              SUM(p.statut IN " . Projet::SOUMIS . ") AS soumis,
                              SUM(p.statut = 'accepte') AS acceptes,
                              SUM(p.statut = 'refuse') AS refuses,
                              SUM(p.statut IN ('soumis','evaluation')) AS en_attente
                         FROM projet p WHERE {W}")[0];
        $c = array_map('intval', $c);
        // Taux de transformation : part des projets déclarés (chaque projet part d'une intention) qui ont été soumis
        $c['taux_transformation'] = $c['total'] ? round($c['soumis'] * 100 / $c['total']) : null;
        $c['taux_acceptation'] = ($c['acceptes'] + $c['refuses']) ? round($c['acceptes'] * 100 / ($c['acceptes'] + $c['refuses'])) : null;
        return $c;
    }

    /** Entonnoir : projets ayant atteint au moins chaque étape */
    public function entonnoir(): array
    {
        $rang = "FIELD(p.statut, 'intention','draft','preparation','soumis','evaluation','accepte','refuse')";
        $r = $this->q("SELECT COUNT(*) AS intention, SUM($rang >= 2) AS draft, SUM($rang >= 3) AS preparation,
                              SUM($rang >= 4) AS soumis, SUM($rang >= 5) AS evaluation, -- une décision suppose une évaluation
                              SUM(p.statut = 'accepte') AS accepte
                         FROM projet p WHERE {W}")[0];
        return array_map('intval', $r);
    }

    /** Résultats regroupés : $par = programme | etablissement | region | annee | nature */
    public function repartition(string $par): array
    {
        $cle = [
            'programme'     => 'pr.nom', // null : projets déclarés sans appel
            'etablissement' => 'e.sigle',
            'region'        => 'r.nom',
            'annee'         => 'COALESCE(a.annee, YEAR(p.cree_le))',
            'nature'        => 'p.nature',
        ][$par];
        return $this->q("SELECT $cle AS libelle, COUNT(*) AS total, SUM(p.statut IN " . Projet::SOUMIS . ") AS soumis,
                                SUM(p.statut = 'accepte') AS acceptes, SUM(p.statut = 'refuse') AS refuses
                           FROM projet p JOIN etablissement e ON e.id = p.etablissement_id
                           JOIN wilaya w ON w.code = e.wilaya_code JOIN region r ON r.id = w.region_id
                      LEFT JOIN appel a ON a.id = p.appel_id LEFT JOIN programme pr ON pr.id = a.programme_id
                          WHERE {W} GROUP BY libelle ORDER BY " . ($par === 'annee' ? 'libelle' : 'total DESC, libelle'));
    }

    /** Partenaires distincts par région algérienne (via les projets communs) ou par pays */
    public function partenairesPar(string $par): array
    {
        $cle = $par === 'region' ? 'r.nom' : 'py.nom';
        return $this->q("SELECT $cle AS libelle, COUNT(DISTINCT pa.id) AS partenaires, COUNT(DISTINCT p.id) AS projets
                           FROM projet p JOIN projet_partenaire pp ON pp.projet_id = p.id JOIN partenaire pa ON pa.id = pp.partenaire_id
                           JOIN pays py ON py.code = pa.pays_code JOIN etablissement e ON e.id = p.etablissement_id
                           JOIN wilaya w ON w.code = e.wilaya_code JOIN region r ON r.id = w.region_id
                          WHERE {W} GROUP BY libelle ORDER BY partenaires DESC, projets DESC, libelle");
    }

    /** Causes d'échec : total et répartition par type (abandon, non-soumission, refus) ; $types limite aux types donnés */
    public function causes(array $types = []): array
    {
        $filtre = $types ? ' AND pc.type IN (' . implode(',', array_fill(0, count($types), '?')) . ')' : '';
        return $this->q("SELECT c.libelle, COUNT(*) AS total, SUM(pc.type = 'abandon') AS abandon,
                                SUM(pc.type = 'non_soumission') AS non_soumission, SUM(pc.type = 'refus') AS refus
                           FROM projet_cause pc JOIN cause_echec c ON c.id = pc.cause_id JOIN projet p ON p.id = pc.projet_id
                          WHERE {W}$filtre GROUP BY c.id, c.libelle ORDER BY total DESC, c.id", $types);
    }

    /** Comparaison par programme ou établissement : taux de refus et cause principale (libellé null : projets sans appel) */
    public function echecsPar(string $par): array
    {
        $memePerimetre = str_replace('p.', 'p2.', $this->where); // la cause principale se calcule sur les mêmes projets que les totaux
        [$id, $libelle, $id2] = $par === 'programme' ? ['pr.id', 'pr.nom', 'pr2.id'] : ['e.id', 'e.sigle', 'e2.id'];
        return $this->lignes("SELECT $libelle AS libelle, COUNT(*) AS total, SUM(p.statut = 'accepte') AS acceptes, SUM(p.statut = 'refuse') AS refuses,
                                SUM(p.archive = 1 AND p.statut NOT IN " . Projet::SOUMIS . ") AS abandons,
                                (SELECT c.libelle FROM projet_cause pc JOIN cause_echec c ON c.id = pc.cause_id JOIN projet p2 ON p2.id = pc.projet_id
                                   LEFT JOIN appel a2 ON a2.id = p2.appel_id LEFT JOIN programme pr2 ON pr2.id = a2.programme_id
                                   JOIN etablissement e2 ON e2.id = p2.etablissement_id
                                  WHERE $id2 <=> $id AND $memePerimetre
                               GROUP BY c.id, c.libelle ORDER BY COUNT(*) DESC, c.id LIMIT 1) AS cause_principale
                           FROM projet p JOIN etablissement e ON e.id = p.etablissement_id
                      LEFT JOIN appel a ON a.id = p.appel_id LEFT JOIN programme pr ON pr.id = a.programme_id
                          WHERE $this->where GROUP BY $id, $libelle ORDER BY refuses DESC, total DESC, libelle", [...$this->params, ...$this->params]);
    }

    /** Besoins d'accompagnement exprimés par les porteurs */
    public function besoins(): array
    {
        return $this->q("SELECT b.libelle, COUNT(*) AS total, SUM(p.statut = 'intention') AS intentions
                           FROM projet_besoin pb JOIN besoin b ON b.id = pb.besoin_id JOIN projet p ON p.id = pb.projet_id
                          WHERE {W} GROUP BY b.id, b.libelle ORDER BY total DESC, b.id");
    }

    /** Intentions jamais concrétisées et drafts jamais soumis (archivés ou sans suite depuis 30 jours) */
    public function nonConcretises(): array
    {
        return $this->q("SELECT p.id, p.titre, p.statut, p.archive, e.sigle AS etablissement, " . Projet::PORTEUR . ", DATEDIFF(CURDATE(), p.maj_le) AS jours,
                                (SELECT GROUP_CONCAT(c.libelle SEPARATOR ', ') FROM projet_cause pc JOIN cause_echec c ON c.id = pc.cause_id WHERE pc.projet_id = p.id) AS causes
                           FROM projet p JOIN etablissement e ON e.id = p.etablissement_id JOIN utilisateur u ON u.id = p.porteur_id
                          WHERE {W} AND p.statut IN ('intention','draft','preparation') AND (p.archive = 1 OR p.maj_le < NOW() - INTERVAL 30 DAY)
                       ORDER BY p.archive DESC, p.maj_le, p.id");
    }

    /** Commentaires des évaluateurs et recommandations */
    public function commentaires(): array
    {
        return $this->q("SELECT c.*, p.titre, p.id AS projet_id, p.statut, pr.nom AS programme
                           FROM commentaire c JOIN projet p ON p.id = c.projet_id
                      LEFT JOIN appel a ON a.id = p.appel_id LEFT JOIN programme pr ON pr.id = a.programme_id
                          WHERE {W} AND c.type IN ('evaluation','recommandation') ORDER BY c.cree_le DESC, c.id DESC");
    }
}
