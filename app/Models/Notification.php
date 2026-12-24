<?php
namespace App\Models;

use App\Core\Model;

/**
 * Notifications de la cloche. Elles naissent dans le modèle Projet, avec l'événement qui les provoque : déclaration à
 * valider, validée ou rejetée, saisie par le gestionnaire, commentaire, décision rendue. Les rappels d'échéance sont ajoutés à la première page ouverte dans la
 * journée : la plateforme n'a pas besoin de tâche planifiée. Seul le type est enregistré, la vue compose la phrase.
 */
final class Notification extends Model
{
    /** Rôles qui ont une cloche : l'administrateur ne suit pas de projet. */
    public const ROLES = ['porteur', 'gestionnaire', 'ministere'];

    /** Un rappel d'échéance part ce nombre de jours avant la clôture de l'appel. */
    public const JOURS_AVANT_CLOTURE = 7;

    /** Déclaration envoyée ou renvoyée : les gestionnaires de l'établissement ont une validation à faire. */
    public function declarationAValider(int $projetId, int $auteurId): void
    {
        $this->envoyer($projetId, $auteurId, 'a_valider', "u.role = 'gestionnaire' AND u.etablissement_id = p.etablissement_id");
    }

    /** Déclaration validée ou rejetée : le porteur est prévenu ($type : 'validee' ou 'rejetee'). */
    public function declarationTraitee(int $projetId, int $auteurId, string $type): void
    {
        $this->envoyer($projetId, $auteurId, $type, 'u.id = p.porteur_id');
    }

    /** Le gestionnaire a déclaré le projet à la place du porteur, qui ne l'a peut-être jamais vu sur la plateforme. */
    public function declareePour(int $projetId, int $auteurId): void
    {
        $this->envoyer($projetId, $auteurId, 'declaree', 'u.id = p.porteur_id');
    }

    /** Commentaire ajouté par un autre que le porteur. Plusieurs à la suite : une seule notification non lue par projet. */
    public function commentaire(int $projetId, int $auteurId): void
    {
        $this->classer($projetId, 'commentaire');
        $this->envoyer($projetId, $auteurId, 'commentaire', 'u.id = p.porteur_id');
    }

    /** Décision ('accepte' ou 'refuse') : le porteur, son établissement et, si la déclaration est validée, le ministère. */
    public function decision(int $projetId, int $auteurId, string $type): void
    {
        $this->envoyer($projetId, $auteurId, $type, "(u.id = p.porteur_id OR (u.role = 'gestionnaire' AND u.etablissement_id = p.etablissement_id)
                                                      OR (u.role = 'ministere' AND " . Projet::VALIDEES . '))');
    }

    /** Une notification par destinataire actif, sauf l'auteur de l'action. $destinataires : condition SQL écrite dans cette classe. */
    private function envoyer(int $projetId, int $auteurId, string $type, string $destinataires): void
    {
        $this->executer("INSERT INTO notification (utilisateur_id, projet_id, type)
                         SELECT u.id, p.id, ? FROM projet p JOIN utilisateur u ON u.archive = 0 AND u.id <> ? AND $destinataires
                          WHERE p.id = ?", [$type, $auteurId, $projetId]);
    }

    /** Rappels des dossiers non soumis dont l'appel clôt bientôt. La clé unique empêche de rappeler deux fois la même date. */
    public function rappelerEcheances(array $u): void
    {
        if (!in_array($u['role'], ['porteur', 'gestionnaire'], true)) return;
        [$where, $params] = Projet::perimetre($u);
        $this->executer("INSERT INTO notification (utilisateur_id, projet_id, type, echeance)
                         SELECT ?, p.id, 'echeance', a.date_cloture FROM projet p JOIN appel a ON a.id = p.appel_id
                          WHERE $where AND p.archive = 0 AND p.statut IN ('intention','draft','preparation')
                            AND a.date_cloture BETWEEN CURDATE() AND CURDATE() + INTERVAL ? DAY
                         ON DUPLICATE KEY UPDATE echeance = VALUES(echeance)", [$u['id'], ...$params, self::JOURS_AVANT_CLOTURE]);
    }

    /** Le motif est la note de rejet la plus récente au moment de la notification. */
    private const CHAMPS = "n.id, n.projet_id, n.type, n.echeance, n.lue_le, n.cree_le, p.titre, e.sigle AS etablissement, CONCAT(u.prenom, ' ', u.nom) AS porteur,
        IF(n.type = 'rejetee', (SELECT h.description FROM historique_projet h WHERE h.projet_id = p.id AND h.action = 'rejet' AND h.cree_le <= n.cree_le
                                 ORDER BY h.id DESC LIMIT 1), NULL) AS motif";

    /**
     * Seulement les projets que l'utilisateur peut encore ouvrir : un gestionnaire qui change d'établissement ne voit plus les anciens.
     * Un rappel dont la date n'est plus celle de l'appel (clôture reportée, projet passé à un autre appel) annoncerait une fausse échéance.
     */
    private function conditions(array $u): array
    {
        [$where, $params] = Projet::perimetre($u);
        return ["FROM notification n JOIN projet p ON p.id = n.projet_id JOIN etablissement e ON e.id = p.etablissement_id JOIN utilisateur u ON u.id = p.porteur_id
                 LEFT JOIN appel a ON a.id = p.appel_id
                 WHERE n.utilisateur_id = ? AND $where AND (n.type <> 'echeance' OR n.echeance = a.date_cloture)", [$u['id'], ...$params]];
    }

    /** @return array{0: array, 1: int} notifications de la page (les plus récentes d'abord), total */
    public function lister(array $u, int $page, int $parPage): array
    {
        [$depuis, $params] = $this->conditions($u);
        return [
            $this->lignes('SELECT ' . self::CHAMPS . " $depuis ORDER BY n.cree_le DESC, n.id DESC LIMIT $parPage OFFSET " . ($page - 1) * $parPage, $params),
            (int) $this->valeur("SELECT COUNT(*) $depuis", $params),
        ];
    }

    public function nonLues(array $u): int
    {
        if (!in_array($u['role'], self::ROLES, true)) return 0;
        [$depuis, $params] = $this->conditions($u);
        return (int) $this->valeur("SELECT COUNT(*) $depuis AND n.lue_le IS NULL", $params);
    }

    /** L'utilisateur a ouvert la fiche du projet (ou, sans projet, choisi « Tout marquer comme lu »). */
    public function marquerLues(int $utilisateurId, ?int $projetId = null): void
    {
        $this->executer('UPDATE notification SET lue_le = NOW() WHERE utilisateur_id = ? AND lue_le IS NULL' . ($projetId ? ' AND projet_id = ?' : ''),
            $projetId ? [$utilisateurId, $projetId] : [$utilisateurId]);
    }

    /** L'action attendue est faite (validation traitée, dossier soumis…) : plus rien à signaler à personne. $type null : tous les types. */
    public function classer(int $projetId, ?string $type = null): void
    {
        $this->executer('UPDATE notification SET lue_le = NOW() WHERE projet_id = ? AND lue_le IS NULL' . ($type ? ' AND type = ?' : ''),
            $type ? [$projetId, $type] : [$projetId]);
    }
}
