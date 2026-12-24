<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Models\{JournalConnexion, Referentiel, Utilisateur};
use App\Views\Pages\{JournalConnexionsVue, ReferentielsVue, UtilisateursVue};

/** Administration : comptes et référentiels (programmes, appels). */
final class AdminController extends Controller
{
    public function utilisateurs(): void
    {
        $this->exigerRole('admin');
        (new UtilisateursVue((new Utilisateur())->lister(), (new Referentiel())->etablissements()))->afficher();
    }

    /**
     * Compte visé par une action. Refusés : son propre compte et le compte principal « admin », que personne ne doit pouvoir
     * priver de l'administration, même un autre administrateur.
     */
    private function compteModifiable(array $u, string $id): array
    {
        $cible = (new Utilisateur())->parId((int) $id);
        $erreur = match (true) {
            !$cible => t('Compte introuvable.'),
            (int) $cible['id'] === $u['id'] => t('Vous ne pouvez pas modifier votre propre compte.'),
            $cible['login'] === Utilisateur::PRINCIPAL => t('Le compte administrateur principal ne peut pas être modifié.'),
            default => null,
        };
        if ($erreur === null) return $cible;
        Session::flash('erreur', $erreur);
        $this->rediriger('/admin/utilisateurs');
    }

    public function role(string $id): void
    {
        $this->compteModifiable($this->exigerRole('admin'), $id);
        $role = $this->post('role');
        $etab = (int) $this->post('etablissement_id') ?: null;
        if (!in_array($role, ['porteur', 'gestionnaire', 'ministere', 'admin'], true) || (in_array($role, ['porteur', 'gestionnaire'], true) && !isset((new Referentiel())->etablissements()[(int) $etab]))) {
            Session::flash('erreur', t('Un porteur ou un gestionnaire doit avoir un établissement.'));
        } else {
            (new Utilisateur())->modifierRole((int) $id, $role, in_array($role, ['porteur', 'gestionnaire'], true) ? $etab : null);
            Session::flash('succes', t('Rôle mis à jour.'));
        }
        $this->rediriger('/admin/utilisateurs');
    }

    public function archiver(string $id): void
    {
        $this->compteModifiable($this->exigerRole('admin'), $id);
        (new Utilisateur())->basculerArchive((int) $id);
        Session::flash('succes', t('Compte mis à jour.'));
        $this->rediriger('/admin/utilisateurs');
    }

    /** Téléphone perdu ou changé : la clé est effacée, une nouvelle sera associée à la prochaine connexion. */
    public function reinitialiserDoubleFacteur(string $id): void
    {
        $cible = $this->compteModifiable($this->exigerRole('admin'), $id);
        (new Utilisateur())->reinitialiserDoubleFacteur((int) $id);
        (new JournalConnexion())->noter('2fa_reinitialisee', $cible['login'], (int) $id);
        Session::flash('succes', t('Double authentification réinitialisée : une nouvelle clé sera associée à la prochaine connexion.'));
        $this->rediriger('/admin/utilisateurs');
    }

    /** Journal des connexions : 200 derniers événements, filtrables, et résumé des 24 dernières heures. */
    public function connexions(): void
    {
        $this->exigerRole('admin');
        $journal = new JournalConnexion();
        $f = ['evenement' => $this->requete('evenement'), 'q' => trim($this->requete('q'))];
        (new JournalConnexionsVue($journal->lister($f), $journal->resume24h(), $f))->afficher();
    }

    public function referentiels(): void
    {
        $this->exigerRole('admin');
        $ref = new Referentiel();
        (new ReferentielsVue($ref->appels(), $ref->programmes()))->afficher();
    }

    public function programme(): void
    {
        $this->exigerRole('admin');
        $nom = mb_substr(trim($this->post('nom')), 0, 100);
        $organisme = mb_substr(trim($this->post('organisme')), 0, 150);
        if ($nom === '' || $organisme === '') {
            Session::flash('erreur', t('Nom et organisme sont obligatoires.'));
        } else {
            try {
                (new Referentiel())->creerProgramme($nom, $organisme, mb_substr(trim($this->post('description')), 0, 255));
                Session::flash('succes', t('Programme ajouté.'));
            } catch (\PDOException) {
                Session::flash('erreur', t('Ce programme existe déjà.'));
            }
        }
        $this->rediriger('/admin/referentiels');
    }

    public function appel(): void
    {
        $this->exigerRole('admin');
        $ref = new Referentiel();
        $n = fn($c) => ($v = trim($this->post($c))) === '' ? null : $v;
        $borne = fn($c) => min(max(0, (int) $this->post($c)), 50);
        $d = [
            'programme_id' => (int) $this->post('programme_id'), 'intitule' => mb_substr((string) $n('intitule'), 0, 150),
            'date_ouverture' => $n('date_ouverture'), 'date_cloture' => $n('date_cloture'),
            'budget_requis' => ($_POST['budget_requis'] ?? '1') === '1' ? 1 : 0, 'budget_max' => $n('budget_max'),
            'partenaires_min' => $borne('partenaires_min'), 'pays_min' => $borne('pays_min'), 'duree_max_mois' => $n('duree_max_mois'),
        ];
        if (!isset($ref->programmes()[$d['programme_id']]) || !$d['intitule'] || !date_valide($d['date_ouverture'])
            || !date_valide($d['date_cloture']) || $d['date_cloture'] < $d['date_ouverture']
            || ($d['budget_max'] !== null && (!is_numeric($d['budget_max']) || $d['budget_max'] < 0 || $d['budget_max'] >= 1e12)) || ($d['duree_max_mois'] !== null && (!ctype_digit($d['duree_max_mois']) || $d['duree_max_mois'] > 120))) {
            Session::flash('erreur', t('Appel incomplet : programme, intitulé et dates (clôture après ouverture) sont obligatoires.'));
        } else {
            if (!$d['budget_requis']) $d['budget_max'] = null;
            $ref->creerAppel($d);
            Session::flash('succes', t('Appel ajouté.'));
        }
        $this->rediriger('/admin/referentiels');
    }

    public function cloture(string $id): void
    {
        $this->exigerRole('admin');
        $date = $this->post('date_cloture');
        if (date_valide($date) && (new Referentiel())->changerCloture((int) $id, $date)) {
            Session::flash('succes', t('Clôture de l\'appel mise à jour.'));
        } else {
            Session::flash('erreur', t('La clôture ne peut pas précéder l\'ouverture de l\'appel ni une soumission déjà déclarée.'));
        }
        $this->rediriger('/admin/referentiels');
    }

    public function archiverAppel(string $id): void
    {
        $this->exigerRole('admin');
        (new Referentiel())->basculerArchiveAppel((int) $id);
        Session::flash('succes', t('Appel mis à jour.'));
        $this->rediriger('/admin/referentiels');
    }
}
