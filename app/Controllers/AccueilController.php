<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Views\Pages\AccueilVue;

final class AccueilController extends Controller
{
    public function index(): void
    {
        (new AccueilVue())->afficher();
    }

    /** Change la langue de l'interface puis revient à la page précédente. */
    public function langue(string $code): void
    {
        if (in_array($code, config('langues'), true)) $_SESSION['langue'] = $code;
        $retour = $_SERVER['HTTP_REFERER'] ?? '';
        // n'accepter qu'un retour vers ce même site
        if ($retour !== '' && parse_url($retour, PHP_URL_HOST) === explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]) {
            header('Location: ' . $retour);
            exit;
        }
        $this->rediriger('/');
    }
}
