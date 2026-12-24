<?php
namespace App\Models;

use App\Core\Model;

/** Listes de référence (filtres, formulaires) et leur gestion par l'administrateur. */
final class Referentiel extends Model
{
    /** [id => libellé] pour les listes déroulantes */
    private function options(string $sql): array
    {
        return array_column($this->lignes($sql), 'libelle', 'id');
    }

    public function regions(): array        { return $this->options('SELECT id, nom AS libelle FROM region ORDER BY id'); }
    public function etablissements(): array { return $this->options('SELECT id, CONCAT(sigle, " · ", nom) AS libelle FROM etablissement WHERE archive = 0 ORDER BY sigle'); }
    public function programmes(): array     { return $this->options('SELECT id, nom AS libelle FROM programme WHERE archive = 0 ORDER BY nom'); }
    public function causes(): array         { return $this->options('SELECT id, libelle FROM cause_echec ORDER BY id'); }
    public function besoins(): array        { return $this->options('SELECT id, libelle FROM besoin ORDER BY id'); }
    public function pays(): array           { return $this->options('SELECT code AS id, nom AS libelle FROM pays ORDER BY nom'); }
    public function continents(): array     { return ['Afrique' => 'Afrique', 'Amériques' => 'Amériques', 'Asie' => 'Asie', 'Europe' => 'Europe', 'Océanie' => 'Océanie']; }

    public function annees(): array
    {
        $a = $this->lignes('SELECT DISTINCT COALESCE(a.annee, YEAR(p.cree_le)) AS id FROM projet p LEFT JOIN appel a ON a.id = p.appel_id ORDER BY id DESC');
        return array_combine(array_column($a, 'id'), array_column($a, 'id'));
    }

    /**
     * Appels proposés pour déclarer un projet : en cours d'abord, puis les autres de l'année et de la précédente.
     * $actuel : appel déjà visé par le projet qu'on modifie, gardé dans la liste même s'il est ancien ou archivé.
     */
    public function appelsDeclarables(?int $actuel = null): array
    {
        return $this->lignes('SELECT a.id, a.intitule, a.date_ouverture, a.date_cloture FROM appel a WHERE (a.archive = 0 AND a.annee >= YEAR(CURDATE()) - 1) OR a.id = ?
                             ORDER BY a.date_cloture < CURDATE(), a.date_cloture, a.id', [$actuel ?? 0]);
    }

    public function appelsEnCours(): array
    {
        return $this->lignes('SELECT a.*, pr.nom AS programme FROM appel a JOIN programme pr ON pr.id = a.programme_id
                               WHERE a.archive = 0 AND a.date_cloture >= CURDATE() ORDER BY a.date_cloture, a.id');
    }

    public function appels(): array
    {
        return $this->lignes('SELECT a.*, pr.nom AS programme, (SELECT COUNT(*) FROM projet p WHERE p.appel_id = a.id) AS nb_projets
                                FROM appel a JOIN programme pr ON pr.id = a.programme_id ORDER BY a.archive, a.date_cloture DESC, a.id DESC');
    }

    public function creerProgramme(string $nom, string $organisme, string $description): int
    {
        return $this->executer('INSERT INTO programme (nom, organisme, description) VALUES (?, ?, ?)', [$nom, $organisme, $description ?: null]);
    }

    public function creerAppel(array $d): int
    {
        return $this->executer(
            'INSERT INTO appel (programme_id, intitule, annee, date_ouverture, date_cloture, budget_requis, budget_max, partenaires_min, pays_min, duree_max_mois)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['programme_id'], $d['intitule'], (int) substr($d['date_cloture'], 0, 4), $d['date_ouverture'], $d['date_cloture'],
             $d['budget_requis'], $d['budget_max'], $d['partenaires_min'], $d['pays_min'], $d['duree_max_mois']]
        );
    }

    /** Un programme reporte souvent sa clôture. Faux si la date précède l'ouverture ou une soumission déjà déclarée. */
    public function changerCloture(int $id, string $date): bool
    {
        $possible = $this->valeur('SELECT COUNT(*) FROM appel a WHERE a.id = ? AND a.date_ouverture <= ?
                                      AND NOT EXISTS (SELECT 1 FROM projet p WHERE p.appel_id = a.id AND p.date_soumission > ?)', [$id, $date, $date]);
        if ($possible) $this->executer('UPDATE appel SET date_cloture = ? WHERE id = ?', [$date, $id]);
        return (bool) $possible;
    }

    public function basculerArchiveAppel(int $id): void
    {
        $this->executer('UPDATE appel SET archive = 1 - archive WHERE id = ?', [$id]);
    }

    public function etablissement(int $id): ?array
    {
        return $this->ligne('SELECT * FROM etablissement WHERE id = ?', [$id]);
    }

    /**
     * Une déclaration de l'établissement attend-elle une validation ? Il faut que l'établissement l'ait choisi et qu'il ait
     * un gestionnaire pour la faire : sinon la déclaration resterait invisible au niveau national, sans personne pour la traiter.
     */
    public function validationActive(int $etablissementId): bool
    {
        return (bool) $this->valeur("SELECT COUNT(*) FROM etablissement e JOIN utilisateur u ON u.etablissement_id = e.id
                                      WHERE e.id = ? AND e.validation_requise = 1 AND u.role = 'gestionnaire' AND u.archive = 0 AND u.email_verifie = 1", [$etablissementId]);
    }

    public function reglerValidation(int $etablissementId, bool $requise): void
    {
        $this->executer('UPDATE etablissement SET validation_requise = ? WHERE id = ?', [(int) $requise, $etablissementId]);
    }
}
