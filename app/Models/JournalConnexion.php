<?php
namespace App\Models;

use App\Core\Model;

/** Journal des connexions : qui, quand, depuis où, avec quel résultat. Consulté par l'administrateur. */
final class JournalConnexion extends Model
{
    public const EVENEMENTS = ['succes', 'echec', 'bloque', 'code_faux', 'code_bloque', '2fa_activee', '2fa_reinitialisee', 'deconnexion', 'expiration', 'mdp_change'];

    public function noter(string $evenement, string $identifiant, ?int $utilisateurId = null): void
    {
        try {
            $this->executer('INSERT INTO journal_connexion (utilisateur_id, identifiant, evenement, ip, navigateur) VALUES (?, ?, ?, ?, ?)', [
                $utilisateurId, mb_substr($identifiant, 0, 150), $evenement,
                mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (\PDOException $e) {
            // Table absente (migration database/securite.sql pas encore importée) : la connexion continue
            if ($e->getCode() !== '42S02') throw $e;
            error_log('TDW : table « journal_connexion » absente, importez database/securite.sql.');
        }
    }

    /** Derniers événements, filtrables par type et par identifiant ou adresse IP. */
    public function lister(array $f, int $limite = 200): array
    {
        $where = '1 = 1';
        $params = [];
        if (in_array($f['evenement'] ?? '', self::EVENEMENTS, true)) { $where .= ' AND j.evenement = ?'; $params[] = $f['evenement']; }
        if (($f['q'] ?? '') !== '') {
            $where .= ' AND (LOWER(j.identifiant) LIKE ? OR j.ip LIKE ?)';
            $params[] = '%' . mb_strtolower($f['q']) . '%';
            $params[] = '%' . $f['q'] . '%';
        }
        return $this->lignes("SELECT j.*, u.role, CONCAT(u.prenom, ' ', u.nom) AS nom_complet
                                FROM journal_connexion j LEFT JOIN utilisateur u ON u.id = j.utilisateur_id
                               WHERE $where ORDER BY j.moment DESC, j.id DESC LIMIT " . (int) $limite, $params);
    }

    /** Date de la dernière connexion réussie d'un compte, ou null (journal conservé 90 jours). */
    public function derniereConnexion(int $utilisateurId): ?string
    {
        return $this->valeur("SELECT MAX(moment) FROM journal_connexion WHERE utilisateur_id = ? AND evenement = 'succes'", [$utilisateurId]) ?: null;
    }

    /** Résumé des dernières 24 heures : nombre d'événements par type. */
    public function resume24h(): array
    {
        $r = array_fill_keys(self::EVENEMENTS, 0);
        foreach ($this->lignes('SELECT evenement, COUNT(*) AS n FROM journal_connexion WHERE moment > NOW() - INTERVAL 1 DAY GROUP BY evenement') as $l) {
            $r[$l['evenement']] = (int) $l['n'];
        }
        return $r;
    }

    /** Conservation : 90 jours. */
    public function purger(): void
    {
        $this->executer('DELETE FROM journal_connexion WHERE moment < NOW() - INTERVAL 90 DAY');
    }
}
