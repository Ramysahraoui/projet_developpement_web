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

    /** Champ d'un formulaire : toujours une chaîne UTF-8 valide (vide s'il manque ou si on envoie un tableau à sa place). */
    protected function post(string $cle): string
    {
        return is_string($_POST[$cle] ?? null) ? mb_scrub($_POST[$cle], 'UTF-8') : '';
    }

    /** Paramètre de l'adresse, avec la même garantie. */
    protected function requete(string $cle): string
    {
        return is_string($_GET[$cle] ?? null) ? mb_scrub($_GET[$cle], 'UTF-8') : '';
    }

    /** Règle commune à l'inscription et aux changements de mot de passe : message d'erreur, ou null si le mot de passe convient. */
    protected function erreurMotDePasse(string $motDePasse): ?string
    {
        return match (true) {
            mb_strlen($motDePasse) < 8 => t('8 caractères au moins'),
            // bcrypt ne prend en compte que les 72 premiers octets : au-delà, la fin du mot de passe serait ignorée sans le dire
            strlen($motDePasse) > 72 => t('72 caractères au plus'),
            default => null,
        };
    }

    /** Page demandée d'une liste (bornée : un nombre démesuré ferait échouer la requête SQL). */
    protected function numeroPage(): int
    {
        return min(max(1, (int) $this->requete('page')), 100000);
    }

    /**
     * Libellés de référence stockés en français (causes, besoins, pays, régions) : écrits dans la langue de l'interface avant
     * d'être donnés à la vue. $champs : noms des champs à traduire, à n'importe quel niveau ; « A, B » est traduit mot par mot.
     */
    protected function traduire(array $donnees, string ...$champs): array
    {
        array_walk_recursive($donnees, function (&$v, $cle) use ($champs) {
            if (is_string($v) && in_array($cle, $champs, true)) $v = implode(', ', array_map(t(...), explode(', ', $v)));
        });
        return $donnees;
    }

    protected function estAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }
}
