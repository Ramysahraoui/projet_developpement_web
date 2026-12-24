<?php
namespace App\Views\Emails;

use App\Core\Lang;

/**
 * Vue des emails (MVC : les vues sont des classes). Fond blanc, texte noir, accents verts, carte à bord épais,
 * pied sombre. Écrite pour les messageries : tableaux et styles en ligne, largeur 600 px.
 * Variables : titre, apercu, salutation, paragraphe, bouton_libelle, bouton_lien, duree, note_securite, expediteur.
 */
final class EmailVue
{
    public function __construct(private array $v)
    {
    }

    public function html(): string
    {
        $v = $this->v;
        ob_start();
        ?>
<!DOCTYPE html>
<html lang="<?= e(Lang::code()) ?>" dir="<?= e(Lang::direction()) ?>" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title><?= e($v['titre']) ?></title>
<!--
  Modèle d'email « Suivi des projets » : fond blanc, texte noir, accents verts, carte à bord épais, pied sombre.
  Écrit pour les messageries (Gmail, Outlook, Apple Mail) : tableaux et styles en ligne, pas de CSS moderne
  (flex, variables, backdrop-filter ne sont pas pris en charge). Largeur 600 px, s'adapte au téléphone.
  Variables : <?= e(Lang::code()) ?> <?= e(Lang::direction()) ?> <?= e($v['titre']) ?> <?= e($v['apercu']) ?> <?= e($v['salutation']) ?> <?= e($v['paragraphe']) ?> <?= e($v['bouton_libelle']) ?>
  <?= e($v['bouton_lien']) ?> <?= e($v['duree']) ?> <?= e($v['note_securite']) ?> <?= e(adresse_site()) ?> <?= date('Y') ?> <?= e($v['expediteur']) ?>
-->
<style>
  /* Seuls ajouts hors ligne : ignorés sans dommage par les messageries qui ne les lisent pas */
  @media (max-width: 620px) {
    .conteneur { width: 100% !important; }
    .marge { padding-left: 20px !important; padding-right: 20px !important; }
    .titre { font-size: 28px !important; line-height: 32px !important; }
    .pied-colonne { display: block !important; width: 100% !important; padding-bottom: 16px !important; }
  }
  a { text-decoration: none; }
</style>
</head>
<body style="margin:0; padding:0; background:#FFFFFF; -webkit-text-size-adjust:100%;">
  <!-- Aperçu affiché par la messagerie à côté de l'objet, invisible dans le message -->
  <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:#FFFFFF;"><?= e($v['apercu']) ?></div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FFFFFF;">
    <tr><td align="center" style="padding:32px 12px;">

      <table role="presentation" class="conteneur" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px;">

        <!-- En-tête : marque et ministère -->
        <tr><td class="marge" style="padding:0 8px 24px;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
            <td style="font-family:'Google Sans Flex','Google Sans',Roboto,-apple-system,'Segoe UI',Arial,sans-serif; font-size:20px; line-height:26px; font-weight:800; color:#0B5D3B; letter-spacing:-0.3px;"><?= e(t('app.nom_court')) ?></td>
            <td align="<?= Lang::direction() === 'rtl' ? 'left' : 'right' ?>" style="font-family:'Google Sans Flex','Google Sans',Roboto,-apple-system,'Segoe UI',Arial,sans-serif; font-size:12px; line-height:16px; color:#0B5D3B;"><?= e(t('MESRS · Algérie')) ?></td>
          </tr></table>
        </td></tr>

        <!-- Carte : bord épais vert pâle (le « verre »), intérieur blanc -->
        <tr><td style="background:#D7E8DE; border-radius:30px; padding:6px;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FFFFFF; border-radius:25px; border:1px solid #E3EEE8;">
            <tr><td class="marge" style="padding:44px 44px 40px; font-family:'Google Sans Flex','Google Sans',Roboto,-apple-system,'Segoe UI',Arial,sans-serif;">

              <h1 class="titre" style="margin:0 0 24px; font-size:34px; line-height:38px; font-weight:800; color:#000000; letter-spacing:-1px;"><?= e($v['titre']) ?></h1>
              <p style="margin:0 0 12px; font-size:16px; line-height:24px; font-weight:700; color:#000000;"><?= e($v['salutation']) ?></p>
              <p style="margin:0 0 32px; font-size:16px; line-height:25px; color:#000000;"><?= e($v['paragraphe']) ?></p>

              <!-- Bouton : capsule verte, cliquable même dans Outlook (cellule colorée + lien) -->
              <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" bgcolor="#0B5D3B" style="border-radius:999px; background:#0B5D3B;">
                  <a href="<?= e($v['bouton_lien']) ?>" target="_blank" style="display:inline-block; padding:16px 34px; font-family:'Google Sans Flex','Google Sans',Roboto,-apple-system,'Segoe UI',Arial,sans-serif; font-size:16px; line-height:20px; font-weight:700; color:#FFFFFF; border-radius:999px;"><?= e($v['bouton_libelle']) ?></a>
                </td>
              </tr></table>

              <?php if ($v['duree'] !== ''): ?>
              <!-- Durée de validité : petite capsule bleue, comme les échéances de la plateforme -->
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px;"><tr>
                <td style="background:#E1EEFF; border-radius:999px; padding:5px 14px; font-family:'Google Sans Flex','Google Sans',Roboto,-apple-system,'Segoe UI',Arial,sans-serif; font-size:13px; line-height:18px; font-weight:700; color:#0B4F9C;"><?= e($v['duree']) ?></td>
              </tr></table>
              <?php endif; ?>

              <!-- Lien en clair, si le bouton ne s'affiche pas -->
              <p style="margin:32px 0 0; padding-top:24px; border-top:1px solid #E3EEE8; font-size:13px; line-height:20px; color:#000000;">
                <?= e(t('Le bouton ne fonctionne pas ? Copiez ce lien dans votre navigateur :')) ?><br>
                <a href="<?= e($v['bouton_lien']) ?>" target="_blank" style="color:#0B5D3B; font-weight:700; word-break:break-all;"><?= e($v['bouton_lien']) ?></a>
              </p>
              <p style="margin:16px 0 0; font-size:13px; line-height:20px; color:#0B3D2A;"><?= e($v['note_securite']) ?></p>

            </td></tr>
          </table>
        </td></tr>

        <tr><td style="height:16px; line-height:16px; font-size:0;">&nbsp;</td></tr>

        <!-- Pied : verre sombre, texte blanc, accents verts -->
        <tr><td style="background:#05110C; border-radius:30px; padding:6px;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#0A1D15; border-radius:25px;">
            <tr><td class="marge" style="padding:32px 36px 28px; font-family:'Google Sans Flex','Google Sans',Roboto,-apple-system,'Segoe UI',Arial,sans-serif;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
                <td class="pied-colonne" valign="top" width="55%" style="padding-<?= Lang::direction() === 'rtl' ? 'left' : 'right' ?>:16px;">
                  <p style="margin:0; font-size:20px; line-height:26px; font-weight:800; color:#FFFFFF; letter-spacing:-0.3px;"><?= e(t('app.nom_court')) ?></p>
                  <p style="margin:8px 0 0; font-size:13px; line-height:19px; color:#CFE3D8;"><?= e(t('app.nom')) ?></p>
                </td>
                <td class="pied-colonne" valign="top" width="45%">
                  <p style="margin:0 0 8px; font-size:13px; line-height:18px; font-weight:700; color:#2E9E6B;"><?= e(t('Liens utiles')) ?></p>
                  <p style="margin:0 0 6px;"><a href="<?= e(adresse_site()) ?>/index.php/" style="font-size:14px; font-weight:600; color:#FFFFFF;"><?= e(t('menu.accueil')) ?></a></p>
                  <p style="margin:0 0 6px;"><a href="<?= e(adresse_site()) ?>/index.php/#titre-appels" style="font-size:14px; font-weight:600; color:#FFFFFF;"><?= e(t('Appels en cours')) ?></a></p>
                  <p style="margin:0;"><a href="<?= e(adresse_site()) ?>/index.php/connexion" style="font-size:14px; font-weight:600; color:#FFFFFF;"><?= e(t('Se connecter')) ?></a></p>
                </td>
              </tr></table>
              <p style="margin:24px 0 0; padding-top:18px; border-top:1px solid #1E3A2D; font-size:12px; line-height:18px; color:#CFE3D8;">
                <?= e(t('Message automatique envoyé par :a : merci de ne pas y répondre.', ['a' => $v['expediteur']])) ?><br>
                © <?= date('Y') ?> · <?= e(t('Projet universitaire TDW 2026-2027, données fictives')) ?>.
              </p>
            </td></tr>
          </table>
        </td></tr>

      </table>
    </td></tr>
  </table>
</body>
</html>
<?php
        return (string) ob_get_clean();
    }
}
