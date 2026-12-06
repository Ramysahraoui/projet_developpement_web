<?php
namespace App\Core;

/** Traductions AR / FR / EN : fichiers app/lang/<code>.php (clé => texte). */
final class Lang
{
    private static string $code = 'fr';
    private static array $textes = [];
    private static array $francais = [];

    public static function charger(): void
    {
        $code = $_SESSION['langue'] ?? 'fr';
        self::$code = in_array($code, config('langues'), true) ? $code : 'fr';
        self::$francais = require dirname(__DIR__) . '/lang/fr.php';
        self::$textes = self::$code === 'fr' ? self::$francais : require dirname(__DIR__) . '/lang/' . self::$code . '.php';
    }

    public static function code(): string { return self::$code; }
    public static function direction(): string { return self::$code === 'ar' ? 'rtl' : 'ltr'; }

    /**
     * t('espace.contexte', ['date' => …]) remplace :date. Une clé peut aussi être le texte français
     * lui-même : t('Mes projets'). Sans traduction, on affiche le français.
     */
    public static function t(string $cle, array $params = []): string
    {
        $texte = self::$textes[$cle] ?? self::$francais[$cle] ?? $cle;
        foreach ($params as $k => $v) $texte = str_replace(':' . $k, (string) $v, $texte);
        return $texte;
    }
}
