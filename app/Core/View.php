<?php
namespace App\Core;

use App\Views\Layout;

/**
 * Vue de base. Chaque page implémente contenu() ; afficher() l'entoure du gabarit.
 * Les réponses Ajax renvoient directement un fragment (voir Views\Composants).
 */
abstract class View
{
    protected string $titre = '';
    protected string $gabarit = 'app'; // 'app' (menu latéral), 'public' ou 'dzds' (portail simulé)
    protected array $css = [];         // feuilles propres à la page (ex. Leaflet), relatives à assets/
    protected array $js = [];

    abstract protected function contenu(): void;

    public function afficher(): void
    {
        ob_start();
        $this->contenu();
        (new Layout())->afficher($this->titre, ob_get_clean(), $this->gabarit, $this->css, $this->js);
    }
}
