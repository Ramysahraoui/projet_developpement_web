<?php
namespace App\Core;

/**
 * Envoi des emails de la plateforme : gabarit HTML (app/Views/Emails/modele.php) et version texte de secours,
 * dans un même message « multipart/alternative » ; chaque messagerie affiche la version qu'elle sait lire.
 *
 * Expéditeur : 'email_expediteur' dans app/config.local.php (ex. 'Suivi des projets <noreply@domaine.dz>').
 * Il sert d'en-tête From et d'adresse de retour (-f) : les erreurs de livraison reviennent à cette boîte.
 */
final class Courriel
{
    /**
     * @param array $v titre, apercu, salutation, paragraphe, bouton_libelle, bouton_lien, duree, note_securite
     */
    public static function envoyer(string $destinataire, string $sujet, array $v): bool
    {
        if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) return false;
        [$nom, $adresse] = self::expediteur();
        $v += ['apercu' => '', 'duree' => '', 'note_securite' => '', 'expediteur' => $adresse ?: t('la plateforme')];

        $html = self::html($v);
        $texte = self::texte($v);
        $frontiere = 'tdw-' . bin2hex(random_bytes(12));

        $entetes = ['MIME-Version: 1.0', 'Content-Type: multipart/alternative; boundary="' . $frontiere . '"', 'Auto-Submitted: auto-generated'];
        if ($adresse) $entetes[] = 'From: ' . ($nom !== '' ? mb_encode_mimeheader($nom, 'UTF-8', 'B') . ' ' : '') . '<' . $adresse . '>';

        // Les deux versions sont encodées en base64 : aucun souci d'accents ni de lignes trop longues
        $corps = "--$frontiere\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texte)) . "\r\n"
            . "--$frontiere\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . "\r\n"
            . "--$frontiere--\r\n";

        // Démonstration (XAMPP, sans messagerie) : le dernier email est gardé dans stockage/ pour être consulté
        if (config('emails_demo')) {
            file_put_contents(RACINE . '/stockage/emails.log', date('c') . " → $destinataire · $sujet\n$texte\n\n", FILE_APPEND);
            file_put_contents(RACINE . '/stockage/dernier-email.html', $html);
        }
        return @mail($destinataire, mb_encode_mimeheader($sujet, 'UTF-8', 'B'), $corps, implode("\r\n", $entetes),
            $adresse ? '-f' . $adresse : '');
    }

    /** 'Suivi des projets <noreply@domaine.dz>' → ['Suivi des projets', 'noreply@domaine.dz'] ; adresse invalide → ignorée. */
    private static function expediteur(): array
    {
        $brut = trim((string) config('email_expediteur'));
        $nom = '';
        $adresse = $brut;
        if (preg_match('/^(.*)<([^<>]+)>$/', $brut, $m)) { $nom = trim($m[1], " \"'"); $adresse = trim($m[2]); }
        // Aucun retour à la ligne possible dans un en-tête (injection d'en-têtes)
        $nom = preg_replace('/[\r\n]+/', ' ', $nom);
        return filter_var($adresse, FILTER_VALIDATE_EMAIL) ? [$nom, $adresse] : ['', ''];
    }

    private static function html(array $v): string
    {
        ob_start();
        require RACINE . '/app/Views/Emails/modele.php';
        return (string) ob_get_clean();
    }

    /** Version texte : le même contenu, lisible sans HTML. */
    private static function texte(array $v): string
    {
        $lignes = [t('app.nom_court'), '', $v['titre'], '', $v['salutation'], '', $v['paragraphe'], '',
            $v['bouton_libelle'] . ' :', $v['bouton_lien']];
        if ($v['duree'] !== '') $lignes[] = '(' . $v['duree'] . ')';
        if ($v['note_securite'] !== '') array_push($lignes, '', $v['note_securite']);
        array_push($lignes, '', '—', t('Message automatique envoyé par :a : merci de ne pas y répondre.', ['a' => $v['expediteur']]), adresse_site());
        return implode("\n", $lignes) . "\n";
    }
}
