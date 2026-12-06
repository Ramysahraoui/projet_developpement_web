<?php
namespace App\Core;

use PDO;

/** Modèle de base : requêtes préparées uniquement. */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connexion();
    }

    protected function lignes(string $sql, array $params = []): array
    {
        $req = $this->db->prepare($sql);
        $req->execute($params);
        return $req->fetchAll();
    }

    protected function ligne(string $sql, array $params = []): ?array
    {
        $req = $this->db->prepare($sql);
        $req->execute($params);
        return $req->fetch() ?: null;
    }

    protected function valeur(string $sql, array $params = []): mixed
    {
        $req = $this->db->prepare($sql);
        $req->execute($params);
        return $req->fetchColumn();
    }

    /** INSERT / UPDATE : renvoie le dernier identifiant inséré, sinon le nombre de lignes touchées. */
    protected function executer(string $sql, array $params = []): int
    {
        $req = $this->db->prepare($sql);
        $req->execute($params);
        return (int) $this->db->lastInsertId() ?: $req->rowCount();
    }
}
