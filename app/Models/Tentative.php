<?php
namespace App\Models;

use App\Core\Model;

/**
 * Limitation du débit (connexion, inscription). Le compteur est en base et pas en session :
 * un attaquant qui n'envoie pas de cookie repart sinon de zéro à chaque essai.
 */
final class Tentative extends Model
{
    /** Table absente (migration database/securite.sql pas encore importée) : on laisse passer et on le note. */
    private function garde(callable $f, mixed $parDefaut): mixed
    {
        try {
            return $f();
        } catch (\PDOException $e) {
            if ($e->getCode() !== '42S02') throw $e;
            error_log('TDW : table « tentative » absente, importez database/securite.sql (limitation du débit inactive).');
            return $parDefaut;
        }
    }

    /** Vrai si la clé a déjà atteint $max tentatives dans les $minutes dernières minutes. */
    public function trop(string $action, string $cle, int $max, int $minutes): bool
    {
        return $this->garde(fn() => (int) $this->valeur('SELECT COUNT(*) FROM tentative WHERE action = ? AND cle = ? AND moment > NOW() - INTERVAL ? MINUTE',
            [$action, $cle, $minutes]) >= $max, false);
    }

    /** Minutes à attendre avant que la plus ancienne tentative de la fenêtre ne sorte du compte. */
    public function attente(string $action, string $cle, int $minutes): int
    {
        $plusAncienne = $this->garde(fn() => $this->valeur('SELECT MIN(moment) FROM tentative WHERE action = ? AND cle = ? AND moment > NOW() - INTERVAL ? MINUTE',
            [$action, $cle, $minutes]), null);
        return $plusAncienne ? max(1, (int) ceil(($minutes * 60 - (time() - strtotime((string) $plusAncienne))) / 60)) : 1;
    }

    public function noter(string $action, string $cle): void
    {
        $this->garde(fn() => $this->executer('INSERT INTO tentative (action, cle) VALUES (?, ?)', [$action, $cle]), 0);
    }

    public function effacer(string $action, string $cle): void
    {
        $this->garde(fn() => $this->executer('DELETE FROM tentative WHERE action = ? AND cle = ?', [$action, $cle]), 0);
    }

    /** Ménage : rien ne sert au-delà de 24 heures. */
    public function purger(): void
    {
        $this->garde(fn() => $this->executer('DELETE FROM tentative WHERE moment < NOW() - INTERVAL 1 DAY'), 0);
    }
}
