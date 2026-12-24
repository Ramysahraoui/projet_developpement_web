<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Models\{Notification, Partenaire, Profil, Projet, Referentiel, Utilisateur};
use App\Views\Pages\{ErreurVue, FicheProjetVue, FormulaireProjetVue, ListeProjetsVue};

/** §1 gestion des projets, §2 cycle de vie, §3 tableau national (mêmes listes, filtrées selon le rôle). */
final class ProjetController extends Controller
{
    private Projet $projets;

    public function __construct()
    {
        $this->projets = new Projet();
    }

    // --- Listes ------------------------------------------------------------------------------

    /** Filtres lus dans l'adresse : seuls les champs connus sont gardés. */
    private function filtres(): array
    {
        $cles = ['q', 'statut', 'nature', 'portee', 'region', 'etablissement', 'programme', 'annee', 'resultat', 'pays', 'partenaire', 'validation', 'clos', 'archives'];
        return array_map(fn($c) => trim($this->requete($c)), array_combine($cles, $cles));
    }

    /** /projets (porteur), /etablissement/projets (gestionnaire), /national (ministère, admin) */
    public function index(): void
    {
        $u = $this->exigerRole();
        $f = $this->filtres();
        if ($u['role'] === 'porteur') $f['clos'] = '1'; // le porteur voit tout son historique
        $page = $this->numeroPage();
        [$lignes, $total] = $this->projets->lister($u, $f, $page, config('par_page'));

        $ref = new Referentiel();
        $vue = new ListeProjetsVue($u, $this->traduire((new Profil())->marquerPorteurs($u, $lignes), 'region'), $total, $page, $f, [
            'programmes' => $ref->programmes(), 'annees' => $ref->annees(), 'regions' => array_map(t(...), $ref->regions()),
            'etablissements' => $ref->etablissements(), 'pays' => array_map(t(...), $ref->pays()),
        ]);
        if ($this->estAjax()) {
            echo $vue->liste();
            return;
        }
        $vue->afficher();
    }

    /** Export CSV des projets filtrés (séparateur « ; » et BOM pour Excel en français) */
    public function export(): void
    {
        $u = $this->exigerRole('ministere', 'admin', 'gestionnaire');
        [$lignes] = $this->projets->lister($u, $this->filtres());
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="projets-' . date('Y-m-d') . '.csv"');
        $sortie = fopen('php://output', 'w');
        fwrite($sortie, "\u{FEFF}");
        // Une cellule qui commence par = + - @ (ou tabulation, retour) serait lue comme une formule par Excel :
        // un titre de projet piégé pourrait alors s'exécuter chez le ministère. On la préfixe d'une apostrophe.
        $cellule = fn($v) => is_string($v) && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'" . $v : $v;
        $ligne = fn(array $v) => fputcsv($sortie, $v, ';', '"', ''); // sans caractère d'échappement (sa valeur par défaut est dépréciée en PHP 8.4)
        $ligne([t('Titre'), t('Statut'), t('Nature'), t('Portée'), t('Établissement'), t('Région'), t('Porteur'), t('Programme'), t('Appel'),
            t('Clôture'), t('Budget estimé (DA)'), t('Soumis le'), t('Décision le')]);
        foreach ($lignes as $p) {
            $ligne(array_map($cellule, [$p['titre'], t('statut.' . $p['statut']), t('nature.' . $p['nature']), t('portee.' . $p['portee']), $p['etablissement'], t($p['region']),
                $p['porteur'], $p['programme'], $p['appel'], $p['date_cloture'], $p['budget_estime'], $p['date_soumission'], $p['date_decision']]));
        }
        fclose($sortie);
    }

    // --- Déclaration et modification ---------------------------------------------------------------

    /** Listes du formulaire de projet (appels ouverts, besoins d'accompagnement), préparées pour la vue. */
    private function listesFormulaire(Referentiel $ref, ?int $appelActuel = null): array
    {
        $appels = array_map(fn($a) => $a['intitule'] . ' · ' . t($a['date_cloture'] < date('Y-m-d') ? 'clos le :date' : 'clôture le :date', ['date' => date_fr($a['date_cloture'])]),
            array_column($ref->appelsDeclarables($appelActuel), null, 'id'));
        return ['appelsOptions' => $appels, 'besoins' => array_map(t(...), $ref->besoins())];
    }

    /** On soumet pendant que l'appel est ouvert : une autre date est une faute de saisie. $appel : intitulé et dates de l'appel visé. */
    private function erreurDateSoumission(string $date, array $appel): ?string
    {
        return match (true) {
            !date_valide($date) || $date > date('Y-m-d') => t('Date invalide'),
            $date < $appel['date_ouverture'] || $date > $appel['date_cloture'] => t('L\'appel était ouvert du :debut au :fin : indiquez la date réelle de soumission.',
                ['debut' => date_fr($appel['date_ouverture']), 'fin' => date_fr($appel['date_cloture'])]),
            default => null,
        };
    }

    /** Lit et valide le formulaire du projet ($projet : null à la déclaration). @return array{0: array, 1: array} données, erreurs */
    private function lireFormulaire(Referentiel $ref, ?array $projet = null): array
    {
        $creation = $projet === null;
        $txt = fn($c) => trim($this->post($c));
        $d = [
            'titre' => $txt('titre'), 'resume' => mb_substr($txt('resume'), 0, 5000) ?: null, 'nature' => $txt('nature'), 'portee' => $txt('portee'),
            'statut' => $creation ? $txt('statut') : null, 'appel_id' => $txt('appel_id') ?: null,
            'budget_estime' => $txt('budget_estime'), 'duree_mois' => $txt('duree_mois'), 'besoin_precision' => mb_substr($txt('besoin_precision'), 0, 2000) ?: null,
            'besoins' => array_values(array_intersect(array_map('strval', array_keys($ref->besoins())), array_filter((array) ($_POST['besoins'] ?? []), 'is_string'))),
            'date_soumission' => $txt('date_soumission') ?: null,
        ];
        $e = [];
        if ($d['titre'] === '' || mb_strlen($d['titre']) > 255) $e['titre'] = t('Titre obligatoire (255 caractères au plus)');
        if (!in_array($d['nature'], Projet::NATURES, true)) $e['nature'] = t('Choisissez la nature du projet');
        if (!in_array($d['portee'], ['national', 'international'], true)) $e['portee'] = t('Choisissez la portée');
        if ($creation && !in_array($d['statut'], ['intention', 'draft', 'preparation', 'soumis', 'evaluation'], true)) $e['statut'] = t('Choisissez le stade actuel');
        $appel = $d['appel_id'] !== null ? (array_column($ref->appelsDeclarables($projet && $projet['appel_id'] ? (int) $projet['appel_id'] : null), null, 'id')[$d['appel_id']] ?? null) : null;
        if ($d['appel_id'] !== null && !$appel) $e['appel_id'] = t('Appel inconnu');
        if (in_array($d['statut'], ['soumis', 'evaluation'], true)) {
            if ($d['appel_id'] === null) $e['appel_id'] = t('Un projet soumis vise un appel');
            if ($d['date_soumission'] === null) $e['date_soumission'] = t('Indiquez la date de soumission');
            elseif ($appel && ($erreur = $this->erreurDateSoumission($d['date_soumission'], $appel))) $e['date_soumission'] = $erreur;
        }
        // Pas de budget pour la mobilité (ICM) ; ailleurs, une simple estimation facultative
        if ($d['nature'] === 'mobilite') {
            $d['budget_estime'] = null;
        } elseif ($d['budget_estime'] !== '') {
            $b = str_replace([' ', "\u{A0}", "\u{202F}", ','], ['', '', '', '.'], $d['budget_estime']);
            is_numeric($b) && $b >= 0 && round((float) $b, 2) < 1e12 ? $d['budget_estime'] = $b : $e['budget_estime'] = t('Montant en dinars, sans lettres');
        } else {
            $d['budget_estime'] = null;
        }
        if ($d['duree_mois'] !== '') {
            ctype_digit($d['duree_mois']) && $d['duree_mois'] >= 1 && $d['duree_mois'] <= 120 ? $d['duree_mois'] = (int) $d['duree_mois'] : $e['duree_mois'] = t('Entre 1 et 120 mois');
        } else {
            $d['duree_mois'] = null;
        }
        return [$d, $e];
    }

    public function declarer(): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $ref = new Referentiel();
        $porteurs = $u['role'] === 'gestionnaire' ? (new Utilisateur())->porteursDe((int) $u['etablissement_id']) : [];
        (new FormulaireProjetVue($u, $this->listesFormulaire($ref), null, ['statut' => $this->requete('statut') ?: 'intention', 'portee' => 'international'], [], $porteurs))->afficher();
    }

    public function enregistrer(): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $ref = new Referentiel();
        [$d, $erreurs] = $this->lireFormulaire($ref);
        $porteurId = $u['id'];
        $porteurs = [];
        if ($u['role'] === 'gestionnaire') { // saisie à la place d'un porteur de l'établissement
            $porteurs = (new Utilisateur())->porteursDe((int) $u['etablissement_id']);
            $porteurId = (int) $this->post('porteur_id');
            if (!isset($porteurs[$porteurId])) $erreurs['porteur_id'] = t('Choisissez le porteur');
        }
        if (!$erreurs && $this->projets->dejaDeclare($porteurId, $d['titre'], $d['appel_id'] ? (int) $d['appel_id'] : null)) {
            $erreurs['titre'] = t('Ce projet est déjà déclaré pour cet appel : ouvrez-le depuis la liste des projets.');
        }
        if ($erreurs) {
            (new FormulaireProjetVue($u, $this->listesFormulaire($ref), null, $d + ['porteur_id' => $porteurId], $erreurs, $porteurs))->afficher();
            return;
        }
        $validation = $ref->validationActive((int) $u['etablissement_id']);
        $id = $this->projets->creer($d, $u, $porteurId, (int) $u['etablissement_id'], $validation);
        Session::flash('succes', $validation && $u['role'] === 'porteur'
            ? t('Projet déclaré. Il sera visible au niveau national après validation par votre établissement.')
            : t('Projet déclaré.'));
        $this->rediriger('/projets/' . $id);
    }

    /** Projet existant visible par l'utilisateur, sinon 404 ou 403. */
    private function projet(int $id, array $u, bool $gerer = false): array
    {
        $p = $this->projets->trouver($id);
        $code = !$p ? 404 : (!$this->projets->peutVoir($u, $p) || ($gerer && !$this->projets->peutGerer($u, $p)) ? 403 : 0);
        if ($code) {
            http_response_code($code);
            (new ErreurVue($code))->afficher();
            exit;
        }
        return $p;
    }

    public function modifier(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerModifiable($p);
        $p['besoins'] = array_keys($this->projets->besoins($p['id']));
        (new FormulaireProjetVue($u, $this->listesFormulaire(new Referentiel(), $p['appel_id'] ? (int) $p['appel_id'] : null), $p, $p))->afficher();
    }

    public function mettreAJour(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerModifiable($p);
        $ref = new Referentiel();
        [$d, $erreurs] = $this->lireFormulaire($ref, $p);
        if ($erreurs) {
            (new FormulaireProjetVue($u, $this->listesFormulaire($ref, $p['appel_id'] ? (int) $p['appel_id'] : null), $p, $d, $erreurs))->afficher();
            return;
        }
        $this->projets->modifier($p['id'], $d, $u);
        Session::flash('succes', t('Projet mis à jour.'));
        $this->rediriger('/projets/' . $p['id']);
    }

    /** Un projet archivé se consulte seulement : il faut d'abord le sortir des archives. */
    private function exigerActif(array $p): void
    {
        if (!$p['archive']) return;
        Session::flash('erreur', t('Projet archivé.'));
        $this->rediriger('/projets/' . $p['id']);
    }

    /** Causes cochées qui existent dans la liste de référence. */
    private function causesCochees(): array
    {
        return array_values(array_intersect(array_keys((new Referentiel())->causes()), array_map('intval', array_filter((array) ($_POST['causes'] ?? []), 'is_string'))));
    }

    /** Une fois soumis, le projet n'est plus modifiable (seule la suite du cycle de vie). */
    private function exigerModifiable(array $p): void
    {
        if (!in_array($p['statut'], Projet::MODIFIABLES, true) || $p['archive']) {
            Session::flash('alerte', t('Ce projet est soumis ou archivé : ses informations ne sont plus modifiables.'));
            $this->rediriger('/projets/' . $p['id']);
        }
    }

    // --- Fiche ----------------------------------------------------------------------------------------

    public function fiche(string $id): void
    {
        $u = $this->exigerRole();
        $p = $this->projet((int) $id, $u);
        (new Notification())->marquerLues($u['id'], $p['id']);
        Session::compterNotifications();
        $partenaires = $this->projets->partenaires($p['id']);
        $historique = $this->projets->historique($p['id']);
        $interne = in_array($u['role'], ['porteur', 'gestionnaire'], true);
        if (!$interne) $historique = array_map(fn($h) => $h['action'] === 'rejet' ? ['description' => ''] + $h : $h, $historique); // le motif reste dans l'établissement
        $rejets = array_filter($historique, fn($h) => $h['action'] === 'rejet'); // du plus récent au plus ancien
        $annuaire = new Partenaire();
        $ref = new Referentiel();
        // Le porteur voit son interlocuteur ; l'établissement et le ministère voient le porteur
        $profils = new Profil();
        $porteurProfil = $u['role'] !== 'porteur' ? $profils->trouver((int) $p['porteur_id']) : null;
        (new FicheProjetVue($u, $this->traduire($p, 'region'), $this->traduire([
            'interlocuteurs' => $u['role'] === 'porteur' ? $profils->interlocuteurs((int) $p['etablissement_id']) : [],
            'porteurProfil' => $porteurProfil && $profils->peutVoir($u, $porteurProfil) ? $porteurProfil : null,
            'peutGerer'     => $this->projets->peutGerer($u, $p),
            'partenairesModifiables' => $this->projets->partenairesModifiables($p),
            'documentMax'   => taille_envoi_max(config('documents')['taille_max']),
            'partenaires'   => $partenaires,
            'historique'    => $historique,
            'rejet'         => $p['validation'] === 'rejetee' ? (array_values($rejets)[0] ?? null) : null,
            'documents'     => $this->projets->documents($p['id']),
            'commentaires'  => $this->projets->commentaires($p['id']),
            'causes'        => $this->projets->causes($p['id']),
            'besoins'       => array_map(t(...), $this->projets->besoins($p['id'])),
            'verifications' => $this->projets->verifications($p, $partenaires),
            'risque'        => $this->projets->risque($p),
            'suggestions'   => $annuaire->suggestions($p),
            'annuaire'      => array_column($annuaire->lister(), null, 'id'),
        ], 'libelle', 'pays', 'continent', 'cause'), ['causes' => array_map(t(...), $ref->causes()), 'pays' => array_map(t(...), $ref->pays())]))->afficher();
    }

    // --- Cycle de vie -----------------------------------------------------------------------------

    /** Une décision est datée après la soumission, et un refus a au moins une cause. */
    private function erreurDecision(array $p, string $decision, array $causes, string $date): ?string
    {
        return match (true) {
            $decision === 'refuse' && !$causes => t('Indiquez au moins une cause du refus.'),
            !date_valide($date) || $date > date('Y-m-d') => t('Date invalide'),
            $p['date_soumission'] && $date < $p['date_soumission'] => t('La décision ne peut pas précéder la soumission.'),
            default => null,
        };
    }

    public function statut(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $nouveau = $this->post('statut');
        $causes = $this->causesCochees();
        $decision = in_array($nouveau, Projet::DECISIONS, true);
        $date = $this->post('date') ?: date('Y-m-d'); // utile à la soumission et à la décision
        $erreur = match (true) {
            (bool) $p['archive'] => t('Projet archivé.'),
            !in_array($nouveau, Projet::TRANSITIONS[$p['statut']], true) => t('Ce changement de statut n\'est pas possible.'),
            $nouveau === 'soumis' && !$p['appel_id'] => t('Indiquez d\'abord l\'appel visé (modifier le projet).'),
            $decision => $this->erreurDecision($p, $nouveau, $causes, $date),
            $nouveau === 'soumis' => $this->erreurDateSoumission($date, $p),
            default => null,
        };
        if ($erreur) {
            Session::flash('erreur', $erreur);
        } else {
            $this->projets->changerStatut($p, $nouveau, $u, $causes, trim($this->post('precision')), $date);
            Session::flash('succes', t('Statut mis à jour : :statut.', ['statut' => t('statut.' . $nouveau)]));
        }
        $this->rediriger('/projets/' . $p['id']);
    }

    /** Gestionnaire seulement : le porteur déclare la décision une fois, son établissement corrige une erreur de saisie. */
    public function corrigerDecision(string $id): void
    {
        $u = $this->exigerRole('gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerActif($p);
        $decision = $this->post('decision');
        $causes = $this->causesCochees();
        $date = $this->post('date');
        $motif = trim($this->post('motif'));
        $erreur = match (true) {
            !in_array($p['statut'], Projet::DECISIONS, true) => t('Ce projet n\'a pas encore de décision.'),
            !in_array($decision, Projet::DECISIONS, true) => t('Choisissez la décision du programme.'),
            $motif === '' => t('Indiquez pourquoi la décision est corrigée.'),
            mb_strlen($motif) > Projet::MOTIF_MAX => t('Motif trop long (:n caractères au plus).', ['n' => Projet::MOTIF_MAX]),
            default => $this->erreurDecision($p, $decision, $causes, $date),
        };
        if ($erreur) {
            Session::flash('erreur', $erreur);
        } else {
            $this->projets->corrigerDecision($p, $decision, $u, $causes, trim($this->post('precision')), $date, $motif);
            Session::flash('succes', t('Décision corrigée : :statut.', ['statut' => t('statut.' . $decision)]));
        }
        $this->rediriger('/projets/' . $p['id']);
    }

    public function archiver(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerActif($p);
        $type = in_array($this->post('type'), ['abandon', 'non_soumission'], true) ? $this->post('type') : 'abandon';
        $causes = in_array($p['statut'], Projet::MODIFIABLES, true) ? $this->causesCochees() : [];
        if (in_array($p['statut'], Projet::MODIFIABLES, true) && !$causes) {
            Session::flash('erreur', t('Indiquez au moins une raison de l\'abandon ou de la non-soumission.'));
        } else {
            $this->projets->archiver($p, $u, $type, $causes, trim($this->post('precision')));
            Session::flash('succes', t('Projet archivé. Il reste consultable dans les archives.'));
        }
        $this->rediriger('/projets/' . $p['id']);
    }

    public function desarchiver(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        if ($p['archive']) {
            $this->projets->desarchiver($p, $u);
            Session::flash('succes', t('Projet réactivé.'));
        }
        $this->rediriger('/projets/' . $p['id']);
    }

    /** Gestionnaire : valide ou rejette une déclaration de son établissement. */
    public function valider(string $id): void
    {
        $u = $this->exigerRole('gestionnaire');
        $p = $this->projet((int) $id, $u);
        $this->exigerActif($p);
        $decision = $this->post('decision');
        $motif = trim($this->post('motif'));
        $erreur = match (true) {
            $p['validation'] !== 'en_attente' => t('Cette déclaration n\'est pas en attente de validation.'),
            !in_array($decision, ['valider', 'rejeter'], true) => t('Choisissez de valider ou de rejeter la déclaration.'),
            $decision === 'rejeter' && $motif === '' => t('Indiquez le motif du rejet : le porteur en a besoin pour corriger sa déclaration.'),
            mb_strlen($motif) > Projet::MOTIF_MAX => t('Motif trop long (:n caractères au plus).', ['n' => Projet::MOTIF_MAX]),
            default => null,
        };
        if ($erreur) {
            Session::flash('erreur', $erreur);
        } elseif ($decision === 'valider') {
            $this->projets->valider($p, $u);
            Session::flash('succes', t('Déclaration validée.'));
        } else {
            $this->projets->rejeter($p, $u, $motif);
            Session::flash('succes', t('Déclaration rejetée. Le porteur est prévenu et peut lire le motif.'));
        }
        $this->rediriger($this->post('retour') === 'validations' ? '/validations' : '/projets/' . $p['id']);
    }

    /** Porteur (ou gestionnaire à sa place) : une déclaration rejetée puis corrigée repart en validation. */
    public function redemanderValidation(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerActif($p);
        if ($p['validation'] !== 'rejetee') {
            Session::flash('erreur', t('Cette déclaration n\'a pas été rejetée.'));
        } else {
            $this->projets->redemanderValidation($p, $u);
            Session::flash('succes', t('Déclaration renvoyée à votre établissement pour validation.'));
        }
        $this->rediriger('/projets/' . $p['id']);
    }

    public function contacter(string $id): void
    {
        $u = $this->exigerRole('gestionnaire');
        $p = $this->projet((int) $id, $u);
        $this->exigerActif($p);
        if (in_array($p['statut'], Projet::MODIFIABLES, true)) {
            $this->projets->marquerContacte($p, $u);
            Session::flash('succes', t('Contact enregistré dans l\'historique du projet.'));
        } else {
            Session::flash('erreur', t('Ce projet est déjà soumis : il n\'est plus à accompagner.'));
        }
        $this->rediriger('/accompagnement');
    }

    // --- Partenaires, documents, commentaires ---------------------------------------------------------

    /** Projet dont l'utilisateur peut encore composer le consortium ; sinon retour à la fiche avec l'explication. */
    private function projetAComposer(int $id, array $u): array
    {
        $p = $this->projet($id, $u, true);
        $this->exigerActif($p);
        if (!$this->projets->partenairesModifiables($p)) {
            Session::flash('alerte', t('Ce projet est soumis : ses partenaires ne changent plus.'));
            $this->rediriger('/projets/' . $p['id'] . '#partenaires');
        }
        return $p;
    }

    public function retirerPartenaire(string $id, string $partenaire): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projetAComposer((int) $id, $u);
        $annuaire = new Partenaire();
        $pa = $annuaire->trouver((int) $partenaire);
        if ($pa && $annuaire->dissocier($p['id'], (int) $pa['id'])) {
            $this->projets->journal($p['id'], $u['id'], 'retrait', $pa['nom'] . ' (' . $pa['pays'] . ')');
            Session::flash('succes', t('Partenaire retiré du projet.'));
        }
        $this->rediriger('/projets/' . $p['id'] . '#partenaires');
    }

    public function partenaire(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projetAComposer((int) $id, $u);
        $annuaire = new Partenaire();
        $role = in_array($this->post('role'), ['coordinateur', 'partenaire', 'accueil'], true) ? $this->post('role') : 'partenaire';
        $partenaireId = (int) $this->post('partenaire_id');
        if (!$partenaireId) { // nouveau partenaire : créé seulement s'il n'existe pas déjà
            $nom = trim($this->post('nom'));
            $ville = trim($this->post('ville'));
            $pays = $this->post('pays');
            if ($nom === '' || $ville === '' || !array_key_exists($pays, (new Referentiel())->pays())) {
                Session::flash('erreur', t('Nom, ville et pays du partenaire sont obligatoires.'));
                $this->rediriger('/projets/' . $p['id'] . '#partenaires');
            }
            $partenaireId = $annuaire->trouverOuCreer(mb_substr($nom, 0, 150), mb_substr($ville, 0, 80), $pays, (int) $p['etablissement_id']);
        }
        $pa = $annuaire->trouver($partenaireId);
        if (!$pa || $pa['archive']) {
            Session::flash('erreur', t('Partenaire inconnu.'));
        } elseif ($annuaire->associer($p['id'], $partenaireId, $role)) {
            $this->projets->journal($p['id'], $u['id'], 'partenaire', $pa['nom'] . ' (' . $pa['pays'] . ')');
            Session::flash('succes', t('Partenaire ajouté.'));
        } else {
            Session::flash('info', t('Ce partenaire est déjà associé au projet.'));
        }
        $this->rediriger('/projets/' . $p['id'] . '#partenaires');
    }

    public function document(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerActif($p);
        $f = $_FILES['fichier'] ?? null;
        $types = config('documents')['types'];
        $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
        $max = taille_envoi_max(config('documents')['taille_max']);
        $erreur = match (true) {
            ($f['error'] ?? null) === UPLOAD_ERR_INI_SIZE || ($f['size'] ?? 0) > $max => t('Fichier trop lourd (:n Mo au plus).', ['n' => en_mo($max)]),
            !$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) => t('Fichier non reçu.'),
            !isset($types[$ext]) => t('Format accepté : :liste.', ['liste' => implode(', ', array_keys($types))]),
            !$this->contenuConforme($f['tmp_name'], $ext) => t('Le contenu du fichier ne correspond pas à son extension.'),
            default => null,
        };
        if ($erreur) {
            Session::flash('erreur', $erreur);
            $this->rediriger('/projets/' . $p['id'] . '#documents');
        }
        // Le contrôleur a vérifié l'envoi ; le modèle range le fichier (nom aléatoire) et l'enregistre
        if (!$this->projets->ajouterDocument($p['id'], $f['tmp_name'], (string) $f['name'], $ext, $types[$ext], (int) $f['size'], $u['id'])) {
            Session::flash('erreur', t('Le dossier stockage/ n\'est pas accessible en écriture.'));
            $this->rediriger('/projets/' . $p['id'] . '#documents');
        }
        Session::flash('succes', t('Document ajouté.'));
        $this->rediriger('/projets/' . $p['id'] . '#documents');
    }

    public function retirerDocument(string $id, string $document): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerModifiable($p);
        if ($this->projets->retirerDocument($p['id'], (int) $document, $u['id'])) Session::flash('succes', t('Document retiré du projet.'));
        $this->rediriger('/projets/' . $p['id'] . '#documents');
    }

    /** Vérifie les premiers octets du fichier (signature) : un .png doit être une image PNG, pas une page HTML renommée. */
    private function contenuConforme(string $fichier, string $ext): bool
    {
        if (!function_exists('finfo_open')) return true; // extension fileinfo absente : on garde le contrôle par extension
        $mime = (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), $fichier);
        $attendus = [
            'pdf' => ['application/pdf'], 'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
            'csv' => ['text/plain', 'text/csv', 'application/csv'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        ];
        return in_array($mime, $attendus[$ext] ?? [], true);
    }

    public function telecharger(string $id): void
    {
        $u = $this->exigerRole();
        $doc = $this->projets->document((int) $id);
        $fichier = $doc ? $this->projets->fichierDocument($doc) : null;
        if (!$fichier) {
            http_response_code(404);
            (new ErreurVue(404))->afficher();
            return;
        }
        $this->projet((int) $doc['projet_id'], $u); // droits sur le projet
        // Seuls PDF et images s'ouvrent dans le navigateur ; le reste est téléchargé. Le document est isolé (sandbox) :
        // même piégé, il ne peut ni exécuter de script ni lire la session de la plateforme.
        $affichable = in_array($doc['type_mime'], ['application/pdf', 'image/png', 'image/jpeg'], true);
        header('Content-Type: ' . $doc['type_mime']);
        header('Content-Length: ' . filesize($fichier));
        header('Content-Disposition: ' . ($affichable ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($doc['nom']));
        header('X-Content-Type-Options: nosniff');
        // (le lecteur PDF de Chrome refuse de s'ouvrir sous « sandbox » : pour un PDF, pas de politique sur la réponse)
        if ($doc['type_mime'] === 'application/pdf') header_remove('Content-Security-Policy');
        else header("Content-Security-Policy: sandbox; default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
        header('Cache-Control: private, no-store');
        readfile($fichier);
    }

    public function commentaire(string $id): void
    {
        $u = $this->exigerRole('porteur', 'gestionnaire');
        $p = $this->projet((int) $id, $u, true);
        $this->exigerActif($p);
        $type = in_array($this->post('type'), ['evaluation', 'recommandation', 'accompagnement'], true) ? $this->post('type') : 'evaluation';
        $contenu = trim($this->post('contenu'));
        $auteur = $type === 'accompagnement' ? $u['prenom'] . ' ' . $u['nom'] : trim($this->post('auteur'));
        if ($contenu === '' || $auteur === '') {
            Session::flash('erreur', t('Auteur et commentaire sont obligatoires.'));
        } else {
            $this->projets->ajouterCommentaire($p['id'], $type, mb_substr($auteur, 0, 150), $type === 'accompagnement' ? $u['id'] : null, mb_substr($contenu, 0, 5000));
            Session::flash('succes', t('Commentaire enregistré.'));
        }
        $this->rediriger('/projets/' . $p['id'] . '#commentaires');
    }
}
