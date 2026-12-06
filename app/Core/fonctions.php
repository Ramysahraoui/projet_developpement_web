<?php
// Fonctions utilitaires disponibles partout (vues comprises).

use App\Core\Lang;

function config(string $cle): mixed
{
    static $config = null;
    $config ??= require __DIR__ . '/../config.php';
    return $config[$cle];
}

/** Échappement HTML : toute donnée affichée passe par e(). */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $cle, array $params = []): string
{
    return Lang::t($cle, $params);
}

/** url('/projets', ['page' => 2]) tient compte du dossier d'installation. */
function url(string $chemin = '/', array $params = []): string
{
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    return URL_FRONTALE . $chemin . ($params ? '?' . http_build_query($params) : '');
}

function asset(string $fichier): string
{
    return BASE_URL . '/assets/' . $fichier;
}

/** 2026-12-11 → 11/12/2026 */
function date_fr(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '—';
}

/** 12500000 → « 12 500 000 DA » ; null → tiret (projets sans budget) */
function montant(mixed $valeur): string
{
    return $valeur === null ? '—' : number_format((float) $valeur, 0, ',', "\u{202F}") . ' DA';
}

/** Jours restants avant une date (négatif si dépassée). */
function jours_restants(string $date, string $aujourdhui = 'today'): int
{
    return (int) (new DateTimeImmutable($aujourdhui))->diff(new DateTimeImmutable($date))->format('%r%a');
}

function pourcentage(int|float $partie, int|float $total): string
{
    return $total > 0 ? round($partie * 100 / $total) . ' %' : '—';
}
