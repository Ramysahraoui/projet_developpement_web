<?php
namespace App\Core;

/** Traductions AR / FR / EN : fichiers app/lang/<code>.php (clé => texte). */
final class Lang
{
    private static string $code = 'fr';
    private static array $textes = [];

    public static function charger(): void
    {
        $code = $_SESSION['langue'] ?? 'fr';
        self::$code = in_array($code, config('langues'), true) ? $code : 'fr';
        self::$textes = require dirname(__DIR__) . '/lang/' . self::$code . '.php';
    }

    public static function code(): string { return self::$code; }
    public static function direction(): string { return self::$code === 'ar' ? 'rtl' : 'ltr'; }

    /** t('accueil.bonjour', ['nom' => 'Samira']) remplace :nom. Clé absente : la clé elle-même. */
    public static function t(string $cle, array $params = []): string
    {
        $texte = self::$textes[$cle] ?? $cle;
        foreach ($params as $k => $v) $texte = str_replace(':' . $k, (string) $v, $texte);
        return $texte;
    }
}
