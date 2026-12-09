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
            try {
                self::$pdo = new PDO($c['dsn'], $c['utilisateur'], $c['mot_de_passe'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (\PDOException $e) {
                // Cas typique d'une installation neuve : MySQL arrêté ou base non importée
                http_response_code(503);
                error_log('TDW : connexion à la base impossible : ' . $e->getMessage());
                // En ligne, aucun détail de configuration n'est montré au visiteur
                $aide = config('en_ligne') ? 'Service temporairement indisponible. Réessayez dans un instant.'
                    : 'Base de données indisponible. Vérifiez que MySQL est démarré et que <code>database/TDW.sql</code> a été importé (utilisateur root, mot de passe vide).';
                exit('<!DOCTYPE html><meta charset="utf-8"><title>Service indisponible</title><p style="font:16px sans-serif;margin:40px">' . $aide . '</p>');
            }
        }
        return self::$pdo;
    }
}
