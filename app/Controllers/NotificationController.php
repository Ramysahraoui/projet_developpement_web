<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Models\Notification;
use App\Views\Pages\NotificationsVue;

/** Notifications : le panneau de la cloche (Ajax) et la page complète, qui sert aussi sans JavaScript. */
final class NotificationController extends Controller
{
    private const PANNEAU = 6; // notifications montrées dans le panneau

    public function index(): void
    {
        $u = $this->exigerRole(...Notification::ROLES);
        $page = $this->estAjax() ? 1 : $this->numeroPage();
        [$lignes, $total] = (new Notification())->lister($u, $page, $this->estAjax() ? self::PANNEAU : config('par_page'));
        $vue = new NotificationsVue($u, $lignes, $total, $page);
        if ($this->estAjax()) {
            header('Cache-Control: no-store');
            echo $vue->panneau();
            return;
        }
        $vue->afficher();
    }

    public function marquerLues(): void
    {
        $u = $this->exigerRole(...Notification::ROLES);
        (new Notification())->marquerLues($u['id']);
        if ($this->estAjax()) $this->json(['n' => 0]);
        Session::flash('succes', t('Toutes les notifications sont marquées comme lues.'));
        $this->rediriger('/notifications');
    }
}
