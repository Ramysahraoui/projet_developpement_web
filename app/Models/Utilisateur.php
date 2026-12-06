<?php
namespace App\Models;

use App\Core\Model;

final class Utilisateur extends Model
{
    /** Recherche par identifiant ou par email (comparaison exacte : utf8mb4_bin). */
    public function parIdentifiant(string $identifiant): ?array
    {
        return $this->ligne(
            'SELECT u.*, e.sigle AS etablissement
               FROM utilisateur u LEFT JOIN etablissement e ON e.id = u.etablissement_id
              WHERE u.login = ? OR u.email = ?',
            [$identifiant, strtolower($identifiant)]
        );
    }
}
