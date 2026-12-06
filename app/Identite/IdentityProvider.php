<?php
namespace App\Identite;

/**
 * Fournisseur d'identité externe, sur le modèle OAuth 2.0 / OpenID Connect (code d'autorisation).
 * Deux implémentations : DzdsSimule (démonstration locale) et Dzds (portail réel, quand l'État ouvrira ses API).
 */
interface IdentityProvider
{
    /** Adresse vers laquelle rediriger l'utilisateur pour s'authentifier. */
    public function urlAutorisation(string $state, string $retour): string;

    /** Échange le code reçu contre l'identité (nin, nom, prenom, email, wilaya_code), ou null. */
    public function echangerCode(string $code): ?array;

    public static function depuisConfig(): self;
}
