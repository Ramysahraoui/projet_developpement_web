<?php
namespace App\Identite;

use App\Core\Model;

/** Portail DZDS simulé : identités fictives en base, codes à usage unique valables 5 minutes. */
final class DzdsSimule extends Model implements IdentityProvider
{
    public const CLIENT_ID = 'tdw-plateforme-suivi';

    public static function depuisConfig(): self
    {
        return new self();
    }

    public function urlAutorisation(string $state, string $retour): string
    {
        return url('/dzds-simule/autoriser', [
            'response_type' => 'code', 'client_id' => self::CLIENT_ID, 'redirect_uri' => $retour,
            'scope' => 'openid nin profil email', 'state' => $state,
        ]);
    }

    /** Côté « portail » : délivre un code pour l'identité choisie. */
    public function delivrerCode(int $identiteId): string
    {
        $code = bin2hex(random_bytes(32));
        $this->executer('INSERT INTO dzds_code_autorisation (code, identite_id, expire_le) VALUES (?, ?, NOW() + INTERVAL 5 MINUTE)', [$code, $identiteId]);
        return $code;
    }

    /** Côté TDW : l'échange « serveur à serveur » se fait ici directement en base. */
    public function echangerCode(string $code): ?array
    {
        // Le code n'est utilisable qu'une fois : la mise à jour échoue s'il a déjà servi ou expiré
        if (!$this->executer('UPDATE dzds_code_autorisation SET utilise = 1 WHERE code = ? AND utilise = 0 AND expire_le > NOW()', [$code])) {
            return null;
        }
        return $this->ligne('SELECT i.nin, i.nom, i.prenom, i.email, i.wilaya_code FROM dzds_code_autorisation c
                               JOIN dzds_identite_test i ON i.id = c.identite_id WHERE c.code = ?', [$code]);
    }

    public function identites(): array
    {
        return $this->lignes('SELECT i.*, w.nom AS wilaya FROM dzds_identite_test i JOIN wilaya w ON w.code = i.wilaya_code ORDER BY i.nom');
    }
}
