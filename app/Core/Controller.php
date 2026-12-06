<?php
namespace App\Core;

use App\Views\Pages\ErreurVue;

abstract class Controller
{
    /** Exige une connexion et, si précisé, l'un des rôles. Renvoie l'utilisateur. */
    protected function exigerRole(string ...$roles): array
    {
        $u = Session::utilisateur();
        if ($u === null) {
            if ($this->estAjax()) $this->json(['erreur' => t('erreur.401')], 401);
            $this->rediriger('/connexion');
        }
        if ($roles && !in_array($u['role'], $roles, true)) {
            http_response_code(403);
            (new ErreurVue(403))->afficher();
            exit;
        }
        return $u;
    }

    protected function rediriger(string $chemin): never
    {
        header('Location: ' . url($chemin));
        exit;
    }

    protected function json(mixed $donnees, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function estAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }
}
