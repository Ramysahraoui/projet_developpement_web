<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Identite\DzdsSimule;
use App\Views\Pages\DzdsPortailVue;

/** Pages du portail DZDS simulé (environnement de démonstration, séparé de TDW). */
final class DzdsSimuleController extends Controller
{
    /** Vérifie la demande comme le ferait le portail : client connu, retour vers ce même site. */
    private function demande(): array
    {
        $d = [
            'client_id' => (string) ($_REQUEST['client_id'] ?? ''), 'redirect_uri' => (string) ($_REQUEST['redirect_uri'] ?? ''),
            'state' => (string) ($_REQUEST['state'] ?? ''), 'scope' => (string) ($_REQUEST['scope'] ?? ''),
        ];
        if ($d['client_id'] !== DzdsSimule::CLIENT_ID || $d['redirect_uri'] !== url('/connexion/dzds/retour') || $d['state'] === '') {
            http_response_code(400);
            exit('Requête d\'autorisation invalide.');
        }
        return $d;
    }

    public function autoriser(): void
    {
        $portail = new DzdsSimule();
        (new DzdsPortailVue($this->demande(), $portail->identites()))->afficher();
    }

    public function repondre(): void
    {
        $d = $this->demande();
        $params = ['state' => $d['state']];
        $portail = new DzdsSimule();
        $id = (int) ($_POST['identite'] ?? 0);
        if (($_POST['decision'] ?? '') === 'autoriser' && in_array($id, array_map('intval', array_column($portail->identites(), 'id')), true)) {
            $params['code'] = $portail->delivrerCode($id);
        } else {
            $params['error'] = 'access_denied';
        }
        header('Location: ' . $d['redirect_uri'] . '?' . http_build_query($params));
        exit;
    }
}
