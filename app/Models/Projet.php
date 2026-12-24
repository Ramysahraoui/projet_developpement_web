<?php
namespace App\Models;

use App\Core\Model;

final class Projet extends Model
{
    public const STATUTS = ['intention', 'draft', 'preparation', 'soumis', 'evaluation', 'accepte', 'refuse'];
    public const DECISIONS = ['accepte', 'refuse'];
    public const NATURES = ['recherche', 'cooperation', 'mobilite', 'formation'];
    public const SOUMIS = "('soumis','evaluation','accepte','refuse')"; // projets effectivement soumis

    /** Statuts modifiables : une fois soumis, le projet n'est plus modifiable (seule la suite du cycle de vie). */
    public const MODIFIABLES = ['intention', 'draft', 'preparation'];

    /** Déclarations visibles au niveau national (ministère, administrateur, statistiques, partenaires) */
    public const VALIDEES = "p.validation IN ('non_requise','validee')";

    /** Transitions autorisées du cycle de vie */
    public const TRANSITIONS = [
        'intention'   => ['draft', 'preparation', 'soumis'],
        'draft'       => ['preparation', 'soumis'],
        'preparation' => ['soumis'],
        'soumis'      => ['evaluation', 'accepte', 'refuse'],
        'evaluation'  => ['accepte', 'refuse'],
        'accepte'     => [],
        'refuse'      => [],
    ];

    /** Jointures communes : établissement, région, porteur, appel, programme */
    private const DEPUIS = 'FROM projet p
        JOIN etablissement e ON e.id = p.etablissement_id
        JOIN wilaya w ON w.code = e.wilaya_code
        JOIN region r ON r.id = w.region_id
        JOIN utilisateur u ON u.id = p.porteur_id
        LEFT JOIN appel a ON a.id = p.appel_id
        LEFT JOIN programme pr ON pr.id = a.programme_id';

    /** Colonnes du porteur dans une liste : son nom, et de quoi savoir si son profil peut être ouvert (Profil::marquerPorteurs) */
    public const PORTEUR = "u.id AS porteur_id, u.etablissement_id AS porteur_etablissement_id, CONCAT(u.prenom, ' ', u.nom) AS porteur";

    /**
     * Projets visibles selon le rôle : le porteur voit les siens, le gestionnaire ceux de son
     * établissement ; le ministère et l'admin voient les déclarations validées (ou sans validation).
     */
    public static function perimetre(array $u): array
    {
        return match ($u['role']) {
            'porteur'      => ['p.porteur_id = ?', [$u['id']]],
            'gestionnaire' => ['p.etablissement_id = ?', [$u['etablissement_id']]],
            default        => [self::VALIDEES, []],
        };
    }

    public function peutVoir(array $u, array $p): bool
    {
        return match ($u['role']) {
            'porteur'      => (int) $p['porteur_id'] === $u['id'],
            'gestionnaire' => (int) $p['etablissement_id'] === (int) $u['etablissement_id'],
            default        => in_array($p['validation'], ['non_requise', 'validee'], true), // mêmes projets que dans les listes
        };
    }

    /** Le porteur, ou le gestionnaire de l'établissement qui saisit à sa place. */
    public function peutGerer(array $u, array $p): bool
    {
        return in_array($u['role'], ['porteur', 'gestionnaire'], true) && $this->peutVoir($u, $p);
    }

    /**
     * Conditions des filtres combinables du tableau national (et des listes dérivées).
     * Par défaut, les projets des appels clos des années précédentes et les archives sont masqués.
     */
    private function conditions(array $u, array $f): array
    {
        [$where, $params] = self::perimetre($u);
        if (empty($f['archives'])) $where .= ' AND p.archive = 0';
        if (empty($f['clos'])) $where .= ' AND NOT (a.date_cloture < CURDATE() AND YEAR(a.date_cloture) < YEAR(CURDATE()))';
        if (($f['q'] ?? '') !== '') {
            // utf8mb4_bin distingue la casse : comparaison en minuscules
            $where .= " AND LOWER(CONCAT_WS(' ', p.titre, e.nom, e.sigle, u.prenom, u.nom, pr.nom)) LIKE ?";
            $params[] = '%' . mb_strtolower($f['q']) . '%';
        }
        $egal = [
            'statut' => 'p.statut', 'nature' => 'p.nature', 'portee' => 'p.portee', 'region' => 'r.id',
            'etablissement' => 'p.etablissement_id', 'programme' => 'pr.id', 'appel' => 'p.appel_id',
            'annee' => 'COALESCE(a.annee, YEAR(p.cree_le))', 'validation' => 'p.validation', 'porteur' => 'p.porteur_id',
        ];
        foreach ($egal as $cle => $colonne) {
            if (($f[$cle] ?? '') !== '') {
                $where .= " AND $colonne = ?";
                $params[] = $f[$cle];
            }
        }
        if (($f['resultat'] ?? '') === 'en_attente') $where .= " AND p.statut IN ('soumis','evaluation')";
        if (($f['pays'] ?? '') !== '') {
            $where .= ' AND p.id IN (SELECT pp.projet_id FROM projet_partenaire pp JOIN partenaire pa ON pa.id = pp.partenaire_id WHERE pa.pays_code = ?)';
            $params[] = $f['pays'];
        }
        if (($f['partenaire'] ?? '') !== '') {
            $where .= ' AND p.id IN (SELECT projet_id FROM projet_partenaire WHERE partenaire_id = ?)';
            $params[] = $f['partenaire'];
        }
        return [$where, $params];
    }

    /**
     * Liste filtrée et paginée ($parPage = 0 : tout, pour l'export CSV). Appels en cours d'abord
     * (clôture la plus proche en tête), puis le reste du plus récemment modifié au plus ancien.
     * @return array{0: array, 1: int} lignes, total
     */
    public function lister(array $u, array $filtres, int $page = 1, int $parPage = 0): array
    {
        [$where, $params] = $this->conditions($u, $filtres);
        $total = (int) $this->valeur('SELECT COUNT(*) ' . self::DEPUIS . " WHERE $where", $params);
        $limite = $parPage ? "LIMIT $parPage OFFSET " . (($page - 1) * $parPage) : '';
        $lignes = $this->lignes(
            "SELECT p.id, p.titre, p.statut, p.archive, p.nature, p.portee, p.validation, p.budget_estime,
                    p.date_soumission, p.date_decision, p.maj_le, p.cree_le,
                    e.sigle AS etablissement, r.nom AS region, " . self::PORTEUR . ",
                    pr.nom AS programme, a.intitule AS appel, a.date_cloture
               " . self::DEPUIS . " WHERE $where
           ORDER BY (a.date_cloture >= CURDATE()) DESC, CASE WHEN a.date_cloture >= CURDATE() THEN a.date_cloture END, p.maj_le DESC, p.id DESC
             $limite",
            $params
        );
        return [$lignes, $total];
    }

    /** Nombre de projets non archivés par statut, dans l'ordre du cycle de vie. */
    public function compterParStatut(array $u): array
    {
        [$where, $params] = self::perimetre($u);
        $compte = array_fill_keys(self::STATUTS, 0);
        foreach ($this->lignes("SELECT p.statut, COUNT(*) AS n FROM projet p WHERE p.archive = 0 AND $where GROUP BY p.statut", $params) as $l) {
            $compte[$l['statut']] = (int) $l['n'];
        }
        return $compte;
    }

    /**
     * Empreinte des données visibles par l'utilisateur : change dès qu'un projet de son périmètre est créé,
     * modifié, change de statut ou de validation. Sert à la mise à jour automatique des pages ouvertes.
     */
    public function version(array $u): string
    {
        [$where, $params] = self::perimetre($u);
        $l = $this->ligne("SELECT COUNT(*) AS n, MAX(p.maj_le) AS maj,
                                  (SELECT MAX(h.id) FROM historique_projet h JOIN projet p ON p.id = h.projet_id WHERE $where) AS h
                             FROM projet p WHERE $where", [...$params, ...$params]);
        return substr(sha1(implode('|', $l)), 0, 16);
    }

    public function trouver(int $id): ?array
    {
        return $this->ligne(
            "SELECT p.*, e.nom AS etablissement_nom, e.sigle AS etablissement, e.validation_requise, r.nom AS region,
                    " . self::PORTEUR . ", u.email AS porteur_email,
                    a.intitule AS appel, a.date_ouverture, a.date_cloture, a.budget_requis, a.budget_max, a.partenaires_min, a.pays_min, a.duree_max_mois,
                    pr.id AS programme_id, pr.nom AS programme,
                    CONCAT(d.prenom, ' ', d.nom) AS decision_par
               " . self::DEPUIS . " LEFT JOIN utilisateur d ON d.id = p.decision_saisie_par
              WHERE p.id = ?",
            [$id]
        );
    }

    // --- Règles de gestion -------------------------------------------------------------------

    /** Même porteur, même titre (sans tenir compte des majuscules et des accents), même appel : c'est le même projet, déclaré deux fois. */
    public function dejaDeclare(int $porteurId, string $titre, ?int $appelId): bool
    {
        return (bool) $this->valeur('SELECT COUNT(*) FROM projet WHERE porteur_id = ? AND titre COLLATE utf8mb4_unicode_ci = ? AND appel_id <=> ? AND archive = 0',
            [$porteurId, $titre, $appelId]);
    }

    /**
     * Le consortium se compose avant la soumission, puis il est figé comme le reste du dossier. Exception : un projet
     * déclaré alors qu'il était déjà soumis, dont on n'a pas encore pu dire avec quels partenaires il est parti.
     */
    public function partenairesModifiables(array $p): bool
    {
        if ($p['archive']) return false;
        return in_array($p['statut'], self::MODIFIABLES, true)
            || $this->valeur("SELECT COUNT(*) FROM historique_projet WHERE projet_id = ? AND action = 'creation' AND nouveau_statut IN ('soumis','evaluation')", [$p['id']]) > 0;
    }

    // --- Écritures --------------------------------------------------------------------------

    /**
     * Ligne d'historique (fiche projet : frise d'avancement).
     * Historique indépendant de la langue : la vue compose la phrase dans la langue de celui qui lit.
     * $description : pour un changement de statut, rien (les statuts sont dans leurs colonnes) ; pour un document ou un
     * partenaire (ajout ou retrait), son nom ; sinon le texte français de référence, qui est aussi la clé de traduction.
     * Toute action datée ici compte comme activité du projet (maj_le) : il n'apparaît plus parmi les projets sans suite.
     */
    public function journal(int $projetId, int $userId, string $action, string $description = '', ?string $ancien = null, ?string $nouveau = null): void
    {
        $this->executer('INSERT INTO historique_projet (projet_id, utilisateur_id, action, ancien_statut, nouveau_statut, description) VALUES (?, ?, ?, ?, ?, ?)',
            [$projetId, $userId, $action, $ancien, $nouveau, mb_substr($description, 0, 500)]);
        $this->marquerActivite($projetId);
    }

    private function marquerActivite(int $projetId): void
    {
        $this->executer('UPDATE projet SET maj_le = NOW() WHERE id = ?', [$projetId]);
    }

    /** $d : champs validés par le contrôleur. Le porteur est l'utilisateur, sauf saisie par le gestionnaire. */
    public function creer(array $d, array $u, int $porteurId, int $etablissementId, bool $validationRequise): int
    {
        $this->db->beginTransaction();
        $statut = $d['statut'];
        $id = $this->executer(
            'INSERT INTO projet (titre, resume, nature, portee, statut, validation, etablissement_id, porteur_id, appel_id, budget_estime, duree_mois, besoin_precision, date_soumission)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['titre'], $d['resume'], $d['nature'], $d['portee'], $statut,
             $validationRequise && $u['role'] === 'porteur' ? 'en_attente' : ($validationRequise ? 'validee' : 'non_requise'),
             $etablissementId, $porteurId, $d['appel_id'], $d['budget_estime'], $d['duree_mois'], $d['besoin_precision'],
             in_array($statut, ['soumis', 'evaluation'], true) ? ($d['date_soumission'] ?: date('Y-m-d')) : null]
        );
        $this->enregistrerBesoins($id, $d['besoins']);
        $this->journal($id, $u['id'], 'creation', '', null, $statut);
        if ($validationRequise && $u['role'] === 'porteur') (new Notification())->declarationAValider($id, $u['id']);
        if ($porteurId !== $u['id']) (new Notification())->declareePour($id, $u['id']);
        $this->db->commit();
        return $id;
    }

    public function modifier(int $id, array $d, array $u): void
    {
        $this->db->beginTransaction();
        $this->executer('UPDATE projet SET titre = ?, resume = ?, nature = ?, portee = ?, appel_id = ?, budget_estime = ?, duree_mois = ?, besoin_precision = ? WHERE id = ?',
            [$d['titre'], $d['resume'], $d['nature'], $d['portee'], $d['appel_id'], $d['budget_estime'], $d['duree_mois'], $d['besoin_precision'], $id]);
        $this->executer('DELETE FROM projet_besoin WHERE projet_id = ?', [$id]); // table de liaison : pas un projet
        $this->enregistrerBesoins($id, $d['besoins']);
        $this->journal($id, $u['id'], 'budget', 'Informations du projet modifiées');
        $this->db->commit();
    }

    private function enregistrerBesoins(int $id, array $besoins): void
    {
        foreach ($besoins as $b) $this->executer('INSERT INTO projet_besoin (projet_id, besoin_id) VALUES (?, ?)', [$id, (int) $b]);
    }

    /** Avance dans le cycle de vie. Un refus enregistre ses causes. */
    public function changerStatut(array $p, string $nouveau, array $u, array $causes = [], string $precision = '', ?string $date = null): void
    {
        $this->db->beginTransaction();
        $date ??= date('Y-m-d');
        $decision = in_array($nouveau, self::DECISIONS, true);
        $this->executer(
            'UPDATE projet SET statut = ?,
                    date_soumission = IF(? = "soumis", ?, date_soumission),
                    date_decision = IF(?, ?, date_decision),
                    decision_saisie_par = IF(?, ?, decision_saisie_par)
              WHERE id = ?',
            [$nouveau, $nouveau, $date, (int) $decision, $date, (int) $decision, $u['id'], $p['id']]
        );
        if ($nouveau === 'refuse') $this->enregistrerCauses($p['id'], 'refus', $causes, $precision);
        $this->journal($p['id'], $u['id'], $decision ? 'decision' : 'statut', '', $p['statut'], $nouveau);
        $notifications = new Notification();
        if ($nouveau === 'soumis') $notifications->classer($p['id'], 'echeance');
        if ($decision) $notifications->decision($p['id'], $u['id'], $nouveau);
        $this->db->commit();
    }

    /**
     * Décision mal saisie, corrigée par le gestionnaire. L'ancienne reste dans l'historique avec le motif de la correction ;
     * les causes de refus suivent la décision corrigée, pour que l'analyse des échecs reste juste.
     */
    public function corrigerDecision(array $p, string $decision, array $u, array $causes, string $precision, string $date, string $motif): void
    {
        $this->db->beginTransaction();
        $this->executer('UPDATE projet SET statut = ?, date_decision = ?, decision_saisie_par = ? WHERE id = ?', [$decision, $date, $u['id'], $p['id']]);
        $this->executer("DELETE FROM projet_cause WHERE projet_id = ? AND type = 'refus'", [$p['id']]);
        if ($decision === 'refuse') $this->enregistrerCauses($p['id'], 'refus', $causes, $precision);
        $this->journal($p['id'], $u['id'], 'decision', $motif, $p['statut'], $decision);
        if ($decision !== $p['statut']) {
            $notifications = new Notification();
            $notifications->classer($p['id'], $p['statut']); // l'annonce erronée n'est plus à lire
            $notifications->decision($p['id'], $u['id'], $decision);
        }
        $this->db->commit();
    }

    /** Pas de suppression : un projet abandonné ou jamais soumis est archivé avec ses causes. */
    public function archiver(array $p, array $u, string $type, array $causes, string $precision): void
    {
        $this->db->beginTransaction();
        $this->executer('UPDATE projet SET archive = 1 WHERE id = ?', [$p['id']]);
        if ($causes) $this->enregistrerCauses($p['id'], $type, $causes, $precision);
        $this->journal($p['id'], $u['id'], 'archivage', !$causes ? 'Projet archivé' : ($type === 'abandon' ? 'Projet archivé : abandon' : 'Projet archivé : non soumis'));
        (new Notification())->classer($p['id']);
        $this->db->commit();
    }

    public function desarchiver(array $p, array $u): void
    {
        $this->db->beginTransaction();
        $this->executer('UPDATE projet SET archive = 0 WHERE id = ?', [$p['id']]);
        // Le projet repart : ses causes d'abandon ne comptent plus dans l'analyse des échecs (un refus, lui, reste)
        $this->executer("DELETE FROM projet_cause WHERE projet_id = ? AND type <> 'refus'", [$p['id']]);
        $this->journal($p['id'], $u['id'], 'archivage', 'Projet sorti des archives');
        $this->db->commit();
    }

    private function enregistrerCauses(int $id, string $type, array $causes, string $precision): void
    {
        foreach ($causes as $c) {
            $this->executer('INSERT INTO projet_cause (projet_id, cause_id, type, precision_cause) VALUES (?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE type = VALUES(type), precision_cause = VALUES(precision_cause)',
                [$id, (int) $c, $type, $precision !== '' ? mb_substr($precision, 0, 255) : null]);
        }
    }

    /** Longueur du motif de rejet (colonne historique_projet.description). */
    public const MOTIF_MAX = 500;

    public function valider(array $p, array $u): void
    {
        $this->traiterDeclaration($p, $u, 'validee', 'validation', 'Déclaration validée par le gestionnaire');
    }

    /** Le motif est gardé dans l'historique : si la déclaration est rejetée plusieurs fois, chaque motif y reste. */
    public function rejeter(array $p, array $u, string $motif): void
    {
        $this->traiterDeclaration($p, $u, 'rejetee', 'rejet', $motif);
    }

    private function traiterDeclaration(array $p, array $u, string $validation, string $action, string $description): void
    {
        $this->db->beginTransaction();
        $this->executer('UPDATE projet SET validation = ? WHERE id = ?', [$validation, $p['id']]);
        $this->journal($p['id'], $u['id'], $action, $description);
        $notifications = new Notification();
        $notifications->classer($p['id'], 'a_valider'); // les autres gestionnaires de l'établissement n'ont plus à la traiter
        $notifications->declarationTraitee($p['id'], $u['id'], $validation);
        $this->db->commit();
    }

    public function redemanderValidation(array $p, array $u): void
    {
        $this->db->beginTransaction();
        $this->executer("UPDATE projet SET validation = 'en_attente' WHERE id = ?", [$p['id']]);
        $this->journal($p['id'], $u['id'], 'validation', 'Déclaration renvoyée pour validation');
        $notifications = new Notification();
        $notifications->classer($p['id'], 'rejetee');
        $notifications->declarationAValider($p['id'], $u['id']);
        $this->db->commit();
    }

    public function marquerContacte(array $p, array $u): void
    {
        $this->executer('UPDATE projet SET accompagnement_contacte_le = CURDATE() WHERE id = ?', [$p['id']]);
        $this->journal($p['id'], $u['id'], 'accompagnement', 'Porteur contacté par le service de coopération');
    }

    public function ajouterCommentaire(int $projetId, string $type, string $auteur, string $contenu, int $saisiPar): void
    {
        $this->db->beginTransaction();
        $this->executer('INSERT INTO commentaire (projet_id, type, auteur, utilisateur_id, contenu) VALUES (?, ?, ?, ?, ?)',
            [$projetId, $type, $auteur, $type === 'accompagnement' ? $saisiPar : null, $contenu]);
        $this->marquerActivite($projetId);
        (new Notification())->commentaire($projetId, $saisiPar);
        $this->db->commit();
    }

    /**
     * Range un document déjà vérifié par le contrôleur : nom de fichier aléatoire dans stockage/projets/{id}/
     * (le nom d'origine n'est gardé qu'en base, nettoyé), ligne en base et trace dans l'historique.
     * Renvoie faux si le fichier ne peut pas être écrit (dossier stockage/ non accessible en écriture).
     */
    public function ajouterDocument(int $projetId, string $fichierEnvoye, string $nomOrigine, string $ext, string $mime, int $taille, int $userId): bool
    {
        $chemin = 'projets/' . $projetId . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
        @mkdir(RACINE . '/stockage/projets/' . $projetId, 0775, true);
        if (!move_uploaded_file($fichierEnvoye, RACINE . '/stockage/' . $chemin)) return false;
        $nom = mb_substr(preg_replace('/[^\p{L}\p{N} ._()\'-]/u', '', basename($nomOrigine)), 0, 150);
        if (pathinfo($nom, PATHINFO_FILENAME) === '') $nom = 'document.' . $ext;
        $this->executer('INSERT INTO document (projet_id, nom, chemin, type_mime, taille) VALUES (?, ?, ?, ?, ?)', [$projetId, $nom, $chemin, $mime, $taille]);
        $this->journal($projetId, $userId, 'document', $nom);
        return true;
    }

    /** Document joint par erreur : retiré de la fiche, archivé et jamais supprimé. Faux s'il n'est pas (ou plus) dans ce projet. */
    public function retirerDocument(int $projetId, int $documentId, int $userId): bool
    {
        $doc = $this->document($documentId);
        if (!$doc || (int) $doc['projet_id'] !== $projetId) return false;
        $this->db->beginTransaction();
        $this->executer('UPDATE document SET archive = 1 WHERE id = ?', [$documentId]);
        $this->journal($projetId, $userId, 'retrait', $doc['nom']);
        $this->db->commit();
        return true;
    }

    /** Emplacement du fichier d'un document sur le disque, ou null s'il a disparu. */
    public function fichierDocument(array $doc): ?string
    {
        $fichier = RACINE . '/stockage/' . $doc['chemin'];
        return is_file($fichier) ? $fichier : null;
    }

    // --- Lectures de la fiche ------------------------------------------------------------------

    public function historique(int $id): array
    {
        return $this->lignes("SELECT h.*, CONCAT(u.prenom, ' ', u.nom) AS auteur, u.role AS role_auteur FROM historique_projet h JOIN utilisateur u ON u.id = h.utilisateur_id
                               WHERE h.projet_id = ? ORDER BY h.cree_le DESC, h.id DESC", [$id]);
    }

    public function partenaires(int $id): array
    {
        return $this->lignes('SELECT pa.*, pp.role, pp.ajoute_le, py.nom AS pays, py.continent FROM projet_partenaire pp
                                JOIN partenaire pa ON pa.id = pp.partenaire_id JOIN pays py ON py.code = pa.pays_code
                               WHERE pp.projet_id = ? ORDER BY pp.ajoute_le, pp.partenaire_id', [$id]);
    }

    public function documents(int $id): array
    {
        return $this->lignes('SELECT * FROM document WHERE projet_id = ? AND archive = 0 ORDER BY cree_le DESC, id DESC', [$id]);
    }

    public function document(int $id): ?array
    {
        return $this->ligne('SELECT * FROM document WHERE id = ? AND archive = 0', [$id]);
    }

    public function commentaires(int $id): array
    {
        return $this->lignes('SELECT * FROM commentaire WHERE projet_id = ? ORDER BY cree_le DESC, id DESC', [$id]);
    }

    public function causes(int $id): array
    {
        return $this->lignes('SELECT pc.*, c.libelle FROM projet_cause pc JOIN cause_echec c ON c.id = pc.cause_id WHERE pc.projet_id = ?', [$id]);
    }

    public function besoins(int $id): array
    {
        return array_column($this->lignes('SELECT b.id, b.libelle FROM projet_besoin pb JOIN besoin b ON b.id = pb.besoin_id WHERE pb.projet_id = ?', [$id]), 'libelle', 'id');
    }

    // --- Aide à la décision (innovation) --------------------------------------------------

    /**
     * Vérifications avant soumission : critères de l'appel visé comparés au projet. La vue en écrit le texte.
     * @return list<array{critere: string, ok: bool, seuil: mixed, valeur: mixed}>
     */
    public function verifications(array $p, array $partenaires): array
    {
        if (!$p['appel_id']) return [];
        $v = [];
        $critere = fn(string $c, bool $ok, mixed $seuil = null, mixed $valeur = null) => ['critere' => $c, 'ok' => $ok, 'seuil' => $seuil, 'valeur' => $valeur];
        $nbPays = count(array_unique(array_column($partenaires, 'pays_code')));
        if (!$p['budget_requis']) {
            $v[] = $critere('sans_budget', $p['budget_estime'] === null);
        } elseif ($p['budget_max'] !== null) {
            $v[] = $critere('budget_max', $p['budget_estime'] !== null && $p['budget_estime'] <= $p['budget_max'], $p['budget_max'], $p['budget_estime']);
        }
        if ($p['partenaires_min'] > 0) $v[] = $critere('partenaires_min', count($partenaires) >= $p['partenaires_min'], $p['partenaires_min'], count($partenaires));
        if ($p['pays_min'] > 0) $v[] = $critere('pays_min', $nbPays >= $p['pays_min'], $p['pays_min'], $nbPays);
        if ($p['duree_max_mois']) {
            $v[] = $critere('duree_max', $p['duree_mois'] !== null && $p['duree_mois'] <= $p['duree_max_mois'], $p['duree_max_mois'], $p['duree_mois']);
        }
        $jours = jours_restants($p['date_cloture']);
        $v[] = $critere('appel_ouvert', $jours >= 0, $p['date_cloture'], $jours);
        return $v;
    }

    /** Risque d'échec : taux de refus historique du programme et cause de refus la plus fréquente. */
    public function risque(array $p): ?array
    {
        if (!$p['programme_id']) return null;
        $r = $this->ligne("SELECT SUM(p.statut = 'refuse') AS refus, SUM(p.statut IN ('accepte','refuse')) AS decisions
                             FROM projet p JOIN appel a ON a.id = p.appel_id WHERE a.programme_id = ? AND p.id <> ? AND " . self::VALIDEES, [$p['programme_id'], $p['id']]);
        $cause = $this->ligne("SELECT c.libelle, COUNT(*) AS n FROM projet_cause pc JOIN cause_echec c ON c.id = pc.cause_id
                                 JOIN projet p ON p.id = pc.projet_id JOIN appel a ON a.id = p.appel_id
                                WHERE a.programme_id = ? AND pc.type = 'refus' AND " . self::VALIDEES . " GROUP BY c.id, c.libelle ORDER BY n DESC, c.id LIMIT 1", [$p['programme_id']]);
        return ['refus' => (int) $r['refus'], 'decisions' => (int) $r['decisions'], 'cause' => $cause['libelle'] ?? null];
    }

    /** Projets qui clôturent dans les $jours prochains jours et ne sont pas encore soumis. */
    public function echeancesProches(array $u, int $jours = 30): array
    {
        [$where, $params] = self::perimetre($u);
        return $this->lignes("SELECT p.id, p.titre, p.statut, e.sigle AS etablissement, a.intitule AS appel, a.date_cloture, " . self::PORTEUR . ' ' . self::DEPUIS . "
                               WHERE $where AND p.archive = 0 AND p.statut IN ('intention','draft','preparation')
                                 AND a.date_cloture BETWEEN CURDATE() AND CURDATE() + INTERVAL ? DAY
                            ORDER BY a.date_cloture, p.id", [...$params, $jours]);
    }

    /**
     * Projets à accompagner : intentions sans contact du service de coopération,
     * intentions et drafts qui n'ont pas bougé depuis 30 jours.
     */
    public function aAccompagner(array $u): array
    {
        [$where, $params] = self::perimetre($u);
        return $this->lignes("SELECT p.id, p.titre, p.statut, p.besoin_precision, p.accompagnement_contacte_le, p.maj_le, e.sigle AS etablissement,
                                     " . self::PORTEUR . ", u.email AS porteur_email, a.date_cloture,
                                     DATEDIFF(CURDATE(), p.maj_le) AS jours_sans_suite,
                                     (SELECT GROUP_CONCAT(b.libelle SEPARATOR ', ') FROM projet_besoin pb JOIN besoin b ON b.id = pb.besoin_id WHERE pb.projet_id = p.id) AS besoins
                               " . self::DEPUIS . "
                               WHERE $where AND p.archive = 0 AND p.statut IN ('intention','draft','preparation') AND (
                                     (p.accompagnement_contacte_le IS NULL
                                      AND (p.statut = 'intention' OR EXISTS (SELECT 1 FROM projet_besoin pb WHERE pb.projet_id = p.id)))
                                  OR p.maj_le < NOW() - INTERVAL 30 DAY)
                            ORDER BY p.accompagnement_contacte_le IS NOT NULL, p.maj_le, p.id", $params);
    }

    /** Déclarations en attente dans un établissement qui n'a plus de gestionnaire actif : l'administrateur doit en nommer un. */
    public function declarationsSansGestionnaire(): array
    {
        return $this->lignes("SELECT e.sigle, COUNT(*) AS n FROM projet p JOIN etablissement e ON e.id = p.etablissement_id
                               WHERE p.archive = 0 AND p.validation = 'en_attente'
                                 AND NOT EXISTS (SELECT 1 FROM utilisateur u WHERE u.role = 'gestionnaire' AND u.archive = 0 AND u.email_verifie = 1 AND u.etablissement_id = e.id)
                            GROUP BY e.id, e.sigle ORDER BY e.sigle");
    }
}
