<?php
namespace App\Models;

use App\Core\Model;

final class Utilisateur extends Model
{
    /**
     * Coût bcrypt fixé ici, et non laissé au réglage de PHP (10 jusqu'à la 8.3, 12 ensuite) : il doit rester égal à celui de
     * AuthController::EMPREINTE_FACTICE, sinon la durée de réponse dirait si un identifiant existe.
     */
    private const COUT_EMPREINTE = 10;

    /** Compte administrateur imposé par le sujet : il garde toujours son rôle et reste actif. */
    public const PRINCIPAL = 'admin';

    private const CHAMPS = 'u.*, e.sigle AS etablissement, pr.photo';
    private const DEPUIS = 'FROM utilisateur u LEFT JOIN etablissement e ON e.id = u.etablissement_id LEFT JOIN profil pr ON pr.utilisateur_id = u.id';

    /** Recherche par identifiant ou par email (comparaison exacte : utf8mb4_bin). */
    public function parIdentifiant(string $identifiant): ?array
    {
        return $this->ligne('SELECT ' . self::CHAMPS . ' ' . self::DEPUIS . ' WHERE u.login = ? OR u.email = ?', [$identifiant, strtolower($identifiant)]);
    }

    public function parId(int $id): ?array
    {
        return $this->ligne('SELECT ' . self::CHAMPS . ' ' . self::DEPUIS . ' WHERE u.id = ?', [$id]);
    }

    /** Double authentification confirmée : la clé est enregistrée et devient obligatoire. */
    public function activerDoubleFacteur(int $id, string $cle, int $pas): void
    {
        $this->executer('UPDATE utilisateur SET totp_secret = ?, totp_active = 1, totp_dernier_pas = ? WHERE id = ?', [$cle, $pas, $id]);
    }

    /** Dernière période de code acceptée : empêche de réutiliser un code intercepté. */
    public function noterPasTotp(int $id, int $pas): void
    {
        $this->executer('UPDATE utilisateur SET totp_dernier_pas = ? WHERE id = ?', [$pas, $id]);
    }

    /** Téléphone perdu : l'administrateur efface la clé, une nouvelle sera associée à la prochaine connexion. */
    public function reinitialiserDoubleFacteur(int $id): void
    {
        $this->executer('UPDATE utilisateur SET totp_secret = NULL, totp_active = 0, totp_dernier_pas = NULL WHERE id = ?', [$id]);
    }

    public function parNin(string $nin): ?array
    {
        return $this->ligne('SELECT ' . self::CHAMPS . ' ' . self::DEPUIS . ' WHERE u.nin = ?', [$nin]);
    }

    public function existe(string $login, string $email): bool
    {
        return (bool) $this->valeur('SELECT COUNT(*) FROM utilisateur WHERE login = ? OR email = ?', [$login, strtolower($email)]);
    }

    /** Compte porteur. Via DZDS ($nin fourni) : email considéré comme vérifié. Renvoie [id, jeton]. */
    public function inscrire(array $d, ?string $nin = null): array
    {
        $jeton = $nin ? null : bin2hex(random_bytes(32));
        $id = $this->executer(
            'INSERT INTO utilisateur (login, email, mot_de_passe, nom, prenom, role, etablissement_id, email_verifie, jeton_confirmation, fournisseur_identite, nin)
             VALUES (?, ?, ?, ?, ?, "porteur", ?, ?, ?, ?, ?)',
            [$d['login'], strtolower($d['email']), self::empreinte($d['mot_de_passe']), $d['nom'], $d['prenom'],
             $d['etablissement_id'], $nin ? 1 : 0, $jeton, $nin ? 'dzds' : 'local', $nin]
        );
        return [$id, $jeton];
    }

    public function confirmer(string $jeton): bool
    {
        return $this->executer('UPDATE utilisateur SET email_verifie = 1, jeton_confirmation = NULL
                                 WHERE jeton_confirmation = ? AND cree_le >= NOW() - INTERVAL 24 HOUR', [$jeton]) > 0;
    }

    private static function empreinte(string $motDePasse): string
    {
        return password_hash($motDePasse, PASSWORD_BCRYPT, ['cost' => self::COUT_EMPREINTE]);
    }

    /**
     * Mot de passe oublié : crée le jeton du lien (1 heure) et le renvoie. La base n'en garde que l'empreinte :
     * qui lirait la table ne pourrait pas reconstituer un lien. Une nouvelle demande annule la précédente.
     */
    public function demanderMotDePasse(int $id): string
    {
        $jeton = bin2hex(random_bytes(32));
        $this->executer('UPDATE utilisateur SET jeton_mdp = ?, jeton_mdp_expire = NOW() + INTERVAL 1 HOUR WHERE id = ?', [hash('sha256', $jeton), $id]);
        return $jeton;
    }

    public function parJetonMotDePasse(string $jeton): ?array
    {
        return $this->ligne('SELECT ' . self::CHAMPS . ' ' . self::DEPUIS . ' WHERE u.jeton_mdp = ? AND u.jeton_mdp_expire > NOW() AND u.archive = 0', [hash('sha256', $jeton)]);
    }

    /** Le lien en attente est effacé : il ne sert qu'une fois, et un ancien email ne peut plus rien changer. */
    public function changerMotDePasse(int $id, string $motDePasse): void
    {
        $this->executer('UPDATE utilisateur SET mot_de_passe = ?, jeton_mdp = NULL, jeton_mdp_expire = NULL WHERE id = ?', [self::empreinte($motDePasse), $id]);
    }

    /** Comptes jamais confirmés après 24 h : supprimés (appelé à l'inscription et à la connexion, sans tâche planifiée). */
    public function purgerNonConfirmes(): int
    {
        return $this->executer('DELETE FROM utilisateur WHERE email_verifie = 0 AND cree_le < NOW() - INTERVAL 24 HOUR
                                  AND id NOT IN (SELECT porteur_id FROM projet)');
    }

    public function lier(int $id, string $nin): void
    {
        $this->executer('UPDATE utilisateur SET nin = ?, fournisseur_identite = "dzds" WHERE id = ?', [$nin, $id]);
    }

    public function lister(): array
    {
        return $this->lignes('SELECT ' . self::CHAMPS . ', (SELECT COUNT(*) FROM projet p WHERE p.porteur_id = u.id) AS nb_projets '
            . self::DEPUIS . ' ORDER BY u.archive, FIELD(u.role, "admin", "ministere", "gestionnaire", "porteur"), u.nom, u.id');
    }

    public function modifierRole(int $id, string $role, ?int $etablissementId): void
    {
        $this->executer('UPDATE utilisateur SET role = ?, etablissement_id = ? WHERE id = ? AND login <> ?', [$role, $etablissementId, $id, self::PRINCIPAL]);
    }

    public function basculerArchive(int $id): void
    {
        $this->executer('UPDATE utilisateur SET archive = 1 - archive WHERE id = ? AND login <> ?', [$id, self::PRINCIPAL]);
    }

    /** Porteurs d'un établissement (le gestionnaire peut déclarer à leur place). */
    public function porteursDe(int $etablissementId): array
    {
        return array_column($this->lignes("SELECT id, CONCAT(prenom, ' ', nom) AS libelle FROM utilisateur
                                             WHERE role = 'porteur' AND etablissement_id = ? AND archive = 0 AND email_verifie = 1 ORDER BY nom, id", [$etablissementId]), 'libelle', 'id');
    }
}
