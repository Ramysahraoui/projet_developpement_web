<?php
namespace App\Core;

/**
 * Codes à usage unique basés sur le temps (TOTP, RFC 6238), compatibles avec Google Authenticator,
 * Microsoft Authenticator, FreeOTP… Sans bibliothèque : HMAC-SHA1 de PHP et un encodage base32.
 *
 * Principe : la plateforme et le téléphone partagent une clé secrète. Toutes les 30 secondes, chacun calcule
 * HMAC-SHA1(clé, numéro de la période) et en tire 6 chiffres. Les deux tombent sur le même code sans échanger
 * quoi que ce soit : un mot de passe volé ne suffit plus, il faut aussi le téléphone.
 */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public const PERIODE = 30;   // secondes
    private const CHIFFRES = 6;
    private const TOLERANCE = 1; // une période avant ou après : horloge du téléphone un peu décalée

    /** Nouvelle clé secrète : 20 octets aléatoires (160 bits, taille recommandée par la RFC 4226), en base32. */
    public static function nouvelleCle(): string
    {
        return self::base32(random_bytes(20));
    }

    /** Numéro de la période de 30 secondes en cours. */
    public static function pas(?int $instant = null): int
    {
        return intdiv($instant ?? time(), self::PERIODE);
    }

    /** Code à 6 chiffres d'une période donnée. */
    public static function code(string $cle, int $pas): string
    {
        $message = pack('J', $pas); // compteur sur 8 octets, gros-boutiste
        $hmac = hash_hmac('sha1', $message, self::depuisBase32($cle), true);
        $decalage = ord($hmac[19]) & 0x0F; // « troncature dynamique » de la RFC 4226
        $nombre = ((ord($hmac[$decalage]) & 0x7F) << 24) | (ord($hmac[$decalage + 1]) << 16)
            | (ord($hmac[$decalage + 2]) << 8) | ord($hmac[$decalage + 3]);
        return str_pad((string) ($nombre % 10 ** self::CHIFFRES), self::CHIFFRES, '0', STR_PAD_LEFT);
    }

    /**
     * Vérifie un code saisi. Renvoie la période reconnue, ou null. $dejaUtilise : dernière période acceptée
     * pour ce compte ; un code déjà utilisé (ou plus ancien) est refusé, même encore valide (pas de rejeu).
     */
    public static function verifier(string $cle, string $saisie, ?int $dejaUtilise = null, ?int $instant = null): ?int
    {
        $saisie = preg_replace('/\s+/', '', $saisie);
        if (!preg_match('/^\d{6}$/', $saisie)) return null;
        $courant = self::pas($instant);
        for ($p = $courant - self::TOLERANCE; $p <= $courant + self::TOLERANCE; $p++) {
            if ($dejaUtilise !== null && $p <= $dejaUtilise) continue;
            if (hash_equals(self::code($cle, $p), $saisie)) return $p; // comparaison à temps constant
        }
        return null;
    }

    /** Adresse otpauth:// que les applications d'authentification savent ouvrir (lien sur téléphone, ou QR code). */
    public static function uri(string $cle, string $compte, string $emetteur): string
    {
        return 'otpauth://totp/' . rawurlencode($emetteur . ':' . $compte)
            . '?secret=' . $cle . '&issuer=' . rawurlencode($emetteur) . '&algorithm=SHA1&digits=6&period=30';
    }

    /** Clé lisible pour une saisie à la main : groupes de 4 caractères. */
    public static function lisible(string $cle): string
    {
        return trim(chunk_split($cle, 4, ' '));
    }

    public static function base32(string $octets): string
    {
        $bits = '';
        foreach (str_split($octets) as $o) $bits .= str_pad(decbin(ord($o)), 8, '0', STR_PAD_LEFT);
        $sortie = '';
        foreach (str_split($bits, 5) as $groupe) $sortie .= self::ALPHABET[bindec(str_pad($groupe, 5, '0'))];
        return $sortie;
    }

    public static function depuisBase32(string $texte): string
    {
        $texte = strtoupper(preg_replace('/[\s=]/', '', $texte));
        $bits = '';
        foreach (str_split($texte) as $c) {
            $v = strpos(self::ALPHABET, $c);
            if ($v === false) return '';
            $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
        }
        $octets = '';
        foreach (str_split($bits, 8) as $octet) if (strlen($octet) === 8) $octets .= chr(bindec($octet));
        return $octets;
    }
}
