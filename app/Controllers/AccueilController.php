<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\{Partenaire, Referentiel, Statistiques};
use App\Views\Pages\AccueilVue;

final class AccueilController extends Controller
{
    /** Page publique : appels en cours et entonnoir national (déclarations validées uniquement). */
    public function index(): void
    {
        $stats = new Statistiques(['role' => 'public', 'id' => 0]);
        (new AccueilVue((new Referentiel())->appelsEnCours(), $stats->entonnoir(), $stats->compteurs(), (new Partenaire())->paysPublics()))->afficher();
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
