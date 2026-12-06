<?php
namespace App\Core;

use PDO;

/** Connexion PDO unique, partagée par tous les modèles. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connexion(): PDO
    {
        if (self::$pdo === null) {
            $c = config('db');
            self::$pdo = new PDO($c['dsn'], $c['utilisateur'], $c['mot_de_passe'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}
