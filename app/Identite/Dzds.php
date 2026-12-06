<?php
namespace App\Identite;

/**
 * Branchement sur le vrai portail Dzair Digital Services (non utilisé en démonstration).
 * Les adresses et identifiants seront fournis par l'État à l'ouverture des API (config.php, clé 'dzds').
 */
final class Dzds implements IdentityProvider
{
    public function __construct(private array $c) {}

    public static function depuisConfig(): self
    {
        return new self(config('dzds'));
    }

    public function urlAutorisation(string $state, string $retour): string
    {
        return $this->c['autorisation'] . '?' . http_build_query([
            'response_type' => 'code', 'client_id' => $this->c['client_id'], 'redirect_uri' => $retour,
            'scope' => 'openid nin profil email', 'state' => $state,
        ]);
    }

    public function echangerCode(string $code): ?array
    {
        $jeton = $this->post($this->c['jeton'], [
            'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $this->c['retour'],
            'client_id' => $this->c['client_id'], 'client_secret' => $this->c['secret'],
        ]);
        if (empty($jeton['access_token'])) return null;
        $infos = @file_get_contents($this->c['utilisateur'], false, stream_context_create(['http' => [
            'header' => 'Authorization: Bearer ' . $jeton['access_token'], 'timeout' => 10,
        ]]));
        $i = json_decode((string) $infos, true);
        return $i ? ['nin' => $i['nin'], 'nom' => $i['family_name'], 'prenom' => $i['given_name'], 'email' => $i['email'], 'wilaya_code' => $i['wilaya'] ?? null] : null;
    }

    private function post(string $adresse, array $donnees): array
    {
        $r = @file_get_contents($adresse, false, stream_context_create(['http' => [
            'method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($donnees), 'timeout' => 10,
        ]]));
        return json_decode((string) $r, true) ?: [];
    }
}
