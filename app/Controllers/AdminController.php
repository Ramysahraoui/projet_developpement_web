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

    /** L'administrateur ne peut ni changer son propre rôle ni archiver son propre compte : il pourrait perdre l'accès à l'administration. */
    private function pasSoiMeme(array $u, string $id): void
    {
        if ((int) $id !== $u['id']) return;
        Session::flash('erreur', t('Vous ne pouvez pas modifier votre propre compte.'));
        $this->rediriger('/admin/utilisateurs');
    }

    public function role(string $id): void
    {
        $this->pasSoiMeme($this->exigerRole('admin'), $id);
        $role = (string) ($_POST['role'] ?? '');
        $etab = (int) ($_POST['etablissement_id'] ?? 0) ?: null;
        if (!in_array($role, ['porteur', 'gestionnaire', 'ministere', 'admin'], true) || (in_array($role, ['porteur', 'gestionnaire'], true) && !$etab)) {
            Session::flash('erreur', t('Un porteur ou un gestionnaire doit avoir un établissement.'));
        } else {
            (new Utilisateur())->modifierRole((int) $id, $role, in_array($role, ['porteur', 'gestionnaire'], true) ? $etab : null);
            Session::flash('succes', t('Rôle mis à jour.'));
        }
        $this->rediriger('/admin/utilisateurs');
    }

    public function archiver(string $id): void
    {
        $this->pasSoiMeme($this->exigerRole('admin'), $id);
        (new Utilisateur())->basculerArchive((int) $id);
        Session::flash('succes', t('Compte mis à jour.'));
        $this->rediriger('/admin/utilisateurs');
    }

    /** Téléphone perdu ou changé : la clé est effacée, une nouvelle sera associée à la prochaine connexion. */
    public function reinitialiserDoubleFacteur(string $id): void
    {
        $this->pasSoiMeme($this->exigerRole('admin'), $id);
        $utilisateurs = new Utilisateur();
        $cible = $utilisateurs->parId((int) $id);
        if ($cible) {
            $utilisateurs->reinitialiserDoubleFacteur((int) $id);
            (new JournalConnexion())->noter('2fa_reinitialisee', $cible['login'], (int) $id);
            Session::flash('succes', t('Double authentification réinitialisée : une nouvelle clé sera associée à la prochaine connexion.'));
        }
        $this->rediriger('/admin/utilisateurs');
    }

    /** Journal des connexions : 200 derniers événements, filtrables, et résumé des 24 dernières heures. */
    public function connexions(): void
    {
        $this->exigerRole('admin');
        $journal = new JournalConnexion();
        $f = ['evenement' => (string) ($_GET['evenement'] ?? ''), 'q' => trim((string) ($_GET['q'] ?? ''))];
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
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $organisme = trim((string) ($_POST['organisme'] ?? ''));
        if ($nom === '' || $organisme === '') {
            Session::flash('erreur', t('Nom et organisme sont obligatoires.'));
        } else {
            try {
                (new Referentiel())->creerProgramme($nom, $organisme, trim((string) ($_POST['description'] ?? '')));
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
        $n = fn($c) => ($v = trim((string) ($_POST[$c] ?? ''))) === '' ? null : $v;
        $d = [
            'programme_id' => (int) ($_POST['programme_id'] ?? 0), 'intitule' => $n('intitule'),
            'date_ouverture' => $n('date_ouverture'), 'date_cloture' => $n('date_cloture'),
            'budget_requis' => ($_POST['budget_requis'] ?? '1') === '1' ? 1 : 0, 'budget_max' => $n('budget_max'),
            'partenaires_min' => (int) ($_POST['partenaires_min'] ?? 0), 'pays_min' => (int) ($_POST['pays_min'] ?? 0), 'duree_max_mois' => $n('duree_max_mois'),
        ];
        if (!isset($ref->programmes()[$d['programme_id']]) || !$d['intitule'] || !strtotime((string) $d['date_ouverture'])
            || !strtotime((string) $d['date_cloture']) || $d['date_cloture'] < $d['date_ouverture']
            || ($d['budget_max'] !== null && !is_numeric($d['budget_max'])) || ($d['duree_max_mois'] !== null && !ctype_digit($d['duree_max_mois']))) {
            Session::flash('erreur', t('Appel incomplet : programme, intitulé et dates (clôture après ouverture) sont obligatoires.'));
        } else {
            if (!$d['budget_requis']) $d['budget_max'] = null;
            $ref->creerAppel($d);
            Session::flash('succes', t('Appel ajouté.'));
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
