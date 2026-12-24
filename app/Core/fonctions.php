<?php
// Fonctions utilitaires disponibles partout (vues comprises).

use App\Core\Lang;

function config(string $cle): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config.php';
        // Réglages propres à un serveur (hébergement en ligne), hors dépôt
        $local = __DIR__ . '/../config.local.php';
        if (is_file($local)) $config = fusionner_config($config, require $local);
    }
    return $config[$cle];
}

/**
 * Fusionne les réglages locaux : un tableau associatif (ex. 'db') est complété clé par clé, une liste
 * (ex. 'double_authentification' => []) remplace entièrement la liste par défaut, y compris par une liste vide.
 */
function fusionner_config(array $base, array $local): array
{
    foreach ($local as $cle => $valeur) {
        $base[$cle] = is_array($valeur) && !array_is_list($valeur) && is_array($base[$cle] ?? null)
            ? fusionner_config($base[$cle], $valeur) : $valeur;
    }
    return $base;
}

/** Le portail DZDS simulé laisse se connecter à n'importe quel compte de test : jamais en ligne. */
function dzds_disponible(): bool
{
    return !(config('en_ligne') && config('identite') === 'simule');
}

/** Vrai si la requête est arrivée en HTTPS (Apache, ou proxy de l'hébergeur qui le signale). */
function en_https(): bool
{
    return (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

/**
 * Adresse du site, pour les liens envoyés par email. En ligne, elle vient de la configuration (url_site) :
 * l'en-tête Host est choisi par le client et ne doit pas décider où pointe un lien de confirmation.
 */
function adresse_site(): string
{
    if (config('url_site')) return rtrim(config('url_site'), '/');
    return (en_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/** Jeton aléatoire de la requête, pour autoriser le seul script en ligne du gabarit (Content-Security-Policy). */
function nonce(): string
{
    static $n = null;
    return $n ??= base64_encode(random_bytes(16));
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

/**
 * Adresse d'un fichier de assets/, suivie de sa date de modification (?v=…) : après une mise à jour,
 * l'adresse change et le navigateur recharge le fichier au lieu de garder l'ancienne version en cache.
 */
function asset(string $fichier): string
{
    $chemin = RACINE . '/assets/' . $fichier;
    return BASE_URL . '/assets/' . $fichier . (is_file($chemin) ? '?v=' . filemtime($chemin) : '');
}

/** Vrai pour une date réelle au format AAAA-MM-JJ, seul format accepté par la base (« demain » ou 2026-02-31 : faux). */
function date_valide(?string $date): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $date);
    return $d && $d->format('Y-m-d') === $date && $date >= '2000-01-01' && $date <= '2100-12-31';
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

/** Taille écrite comme dans php.ini (« 8M », « 512K ») en octets ; 0 signifie sans limite. */
function octets(string $taille): int
{
    $n = (int) $taille * (['K' => 1024, 'M' => 1024 ** 2, 'G' => 1024 ** 3][strtoupper(substr(trim($taille), -1))] ?? 1);
    return $n > 0 ? $n : PHP_INT_MAX;
}

/** Plus gros fichier qu'on peut vraiment envoyer : la limite voulue, ou celle du serveur si elle est plus basse. */
function taille_envoi_max(int $voulue): int
{
    return min($voulue, octets((string) ini_get('upload_max_filesize')), octets((string) ini_get('post_max_size')));
}

function en_mo(int $octets): int
{
    return max(1, intdiv($octets, 1024 ** 2));
}
