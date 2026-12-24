<?php
namespace App\Views;

/**
 * Composants génériques du design system. Chaque méthode renvoie du HTML déjà échappé,
 * réutilisable dans une page ou dans une réponse Ajax.
 */
final class Composants
{
    public static function badge(string $statut, bool $archive = false): string
    {
        $s = $archive ? 'archive' : $statut;
        return '<span class="badge badge-' . e($s) . '">' . t('statut.' . $s) . '</span>';
    }

    /** Étiquette « J-5 » : rouge à 7 jours ou moins, or à 30 jours ou moins. */
    public static function echeance(string $dateCloture): string
    {
        $j = jours_restants($dateCloture);
        if ($j < 0) return '<span class="echeance echeance-close">' . t('echeance.close') . '</span>';
        $niveau = $j <= 7 ? 'urgente' : ($j <= 30 ? 'proche' : 'lointaine');
        return '<span class="echeance echeance-' . $niveau . '" title="' . e(date_fr($dateCloture)) . '">J-' . $j . '</span>';
    }

    /** $type : succes, erreur, alerte, info */
    public static function alerte(string $type, string $message): string
    {
        $role = $type === 'erreur' ? 'alert' : 'status';
        return '<div class="alerte alerte-' . e($type) . '" role="' . $role . '">' . e($message) . '</div>';
    }

    /**
     * Avatar : la photo du profil (servie par /profils/{id}/photo, avec contrôle d'accès) ou, à défaut, les initiales.
     * $p : id, prenom, nom, photo. Texte alternatif vide : le nom est toujours écrit à côté.
     */
    public static function avatar(array $p, string $taille = 'moyen'): string
    {
        $initiales = mb_strtoupper(mb_substr((string) $p['prenom'], 0, 1) . mb_substr((string) $p['nom'], 0, 1));
        return '<span class="avatar avatar-' . e($taille) . '" aria-hidden="true">'
            . (!empty($p['photo'])
                ? '<img src="' . e(url('/profils/' . (int) $p['id'] . '/photo') . '?v=' . substr(md5((string) $p['photo']), 0, 8)) . '" alt="" loading="lazy">'
                : e($initiales))
            . '</span>';
    }

    /**
     * Carte d'une personne : « Votre interlocuteur » (gestionnaire, vu par le porteur) ou « Porteur du projet »
     * (vu par l'établissement et le ministère). Photo, nom, fonction ou grade, début de la présentation, contacts.
     */
    public static function carteContact(array $p, string $titre, bool $lienProfil = true): string
    {
        $porteur = $p['role'] === 'porteur';
        $sousTitre = $porteur ? ($p['grade'] ? t('grade.' . $p['grade']) : t('role.porteur')) . ($p['laboratoire'] ? ' · ' . $p['laboratoire'] : '')
                              : ($p['fonction'] ?: t('role.' . $p['role']));
        $presentation = (string) $p['presentation'];
        if (mb_strlen($presentation) > 170) $presentation = rtrim(mb_substr($presentation, 0, 165)) . '…';
        return '<section class="carte carte-contact"><h3>' . e($titre) . '</h3>'
            . '<div class="contact-tete">' . self::avatar($p, 'moyen') . '<span><strong>' . e($p['prenom'] . ' ' . $p['nom']) . '</strong>'
            . '<small>' . e($sousTitre) . '</small></span></div>'
            . ($presentation !== '' ? '<p class="contact-presentation">' . e($presentation) . '</p>' : '')
            . '<div class="contact-actions"><a class="bouton bouton-plein bouton-petit" href="mailto:' . e($p['email']) . '">' . e(t('Écrire')) . '</a>'
            . ($p['telephone'] ? '<a class="bouton bouton-secondaire bouton-petit" dir="ltr" href="tel:' . e(preg_replace('/[^0-9+]/', '', $p['telephone'])) . '">' . e($p['telephone']) . '</a>' : '')
            . ($lienProfil ? '<a class="bouton bouton-secondaire bouton-petit" href="' . e(url('/profils/' . (int) $p['id'])) . '">' . e(t('Voir le profil')) . '</a>' : '')
            . '</div></section>';
    }

    /** $focus : id d'une fenêtre de détail (voir focus()) ; l'indicateur devient alors un bouton qui l'ouvre. */
    public static function indicateur(string $libelle, string|int $valeur, string $detail = '', ?string $focus = null): string
    {
        $contenu = '<span class="indicateur-libelle">' . e($libelle) . '</span>'
            . '<strong class="indicateur-valeur" dir="ltr">' . e($valeur) . '</strong>'
            . ($detail !== '' ? '<span class="indicateur-detail">' . e($detail) . '</span>' : '');
        return $focus
            ? '<button type="button" class="indicateur indicateur-cliquable" data-focus="' . e($focus) . '" aria-haspopup="dialog">' . $contenu
                . '<span class="focus-indice" aria-hidden="true">' . e(t('Détail')) . '</span></button>'
            : '<div class="indicateur">' . $contenu . '</div>';
    }

    /**
     * Fenêtre de détail d'une statistique : <dialog> natif (Échap, focus gardé dans la fenêtre, retour au bouton
     * à la fermeture), en verre ; le reste de la page est flouté derrière. $contenu est du HTML déjà échappé.
     */
    public static function focus(string $id, string $titre, string $contenu): string
    {
        return '<dialog class="focus" id="' . e($id) . '" aria-labelledby="' . e($id) . '-titre">'
            . '<div class="focus-entete"><h2 id="' . e($id) . '-titre">' . e($titre) . '</h2>'
            . '<button type="button" class="focus-fermer" data-fermer aria-label="' . e(t('Fermer')) . '">'
            . '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button></div>'
            . '<div class="focus-corps">' . $contenu . '</div></dialog>';
    }

    /** Bouton « Agrandir » d'une carte de statistique (le clic sur toute la carte l'ouvre aussi). */
    public static function boutonFocus(string $focus): string
    {
        return '<button type="button" class="bouton-agrandir" data-focus="' . e($focus) . '" aria-haspopup="dialog" aria-label="' . e(t('Voir le détail')) . '" title="' . e(t('Voir le détail')) . '">'
            . '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
    }

    /**
     * @param array $colonnes  clé => libellé
     * @param array $lignes    lignes SQL
     * @param array $formats   clé => fn(array $ligne): string (HTML) ; sinon la valeur est échappée
     */
    public static function tableau(array $colonnes, array $lignes, array $formats = [], string $vide = ''): string
    {
        if (!$lignes) return '<p class="vide">' . e($vide ?: t('tableau.vide')) . '</p>';
        $h = '<div class="tableau-defilant"><table class="tableau"><thead><tr>';
        foreach ($colonnes as $libelle) $h .= '<th scope="col">' . e($libelle) . '</th>';
        $h .= '</tr></thead><tbody>';
        foreach ($lignes as $l) {
            $h .= '<tr>';
            foreach ($colonnes as $cle => $libelle) {
                // <div> : sur mobile la cellule met le libellé à côté du contenu, qui doit rester un seul bloc
                $h .= '<td data-libelle="' . e($libelle) . '"><div>'
                    . (isset($formats[$cle]) ? $formats[$cle]($l) : e($l[$cle] ?? '')) . '</div></td>';
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table></div>';
    }

    /**
     * Formulaire de filtres : chaque changement recharge la zone $cible en Ajax (assets/js/app.js).
     * @param array $champs nom => [libellé, [valeur => texte]] ; options null = champ de recherche
     */
    public static function filtres(string $action, array $champs, array $valeurs, string $cible, array $cases = []): string
    {
        $h = '<form class="filtres js-filtres" method="get" action="' . e($action) . '" data-cible="' . e($cible) . '">';
        foreach ($champs as $nom => [$libelle, $options]) {
            $v = (string) ($valeurs[$nom] ?? '');
            $h .= '<label class="filtre"><span>' . e($libelle) . '</span>';
            if ($options === null) {
                $h .= '<input type="search" name="' . e($nom) . '" value="' . e($v) . '">';
            } else {
                $h .= '<select name="' . e($nom) . '"><option value="">' . t('filtre.tous') . '</option>';
                foreach ($options as $val => $texte) {
                    $h .= '<option value="' . e($val) . '"' . ((string) $val === $v ? ' selected' : '') . '>' . e($texte) . '</option>';
                }
                $h .= '</select>';
            }
            $h .= '</label>';
        }
        // Cases à cocher (ex. inclure les archives)
        foreach (array_filter($cases) as $nom => $libelle) {
            $h .= '<label class="case filtre-case"><input type="checkbox" name="' . e($nom) . '" value="1"' . (!empty($valeurs[$nom]) ? ' checked' : '') . '> ' . e($libelle) . '</label>';
        }
        return $h . '<noscript><button class="bouton">' . t('filtre.appliquer') . '</button></noscript></form>';
    }

    /** Liens de pagination ; les paramètres de filtre sont conservés. */
    public static function pagination(int $page, int $total, int $parPage, string $chemin, array $params = []): string
    {
        $pages = (int) ceil($total / $parPage);
        if ($pages <= 1) return '';
        $h = '<nav class="pagination" aria-label="' . t('pagination.libelle') . '">';
        for ($p = 1; $p <= $pages; $p++) {
            $h .= $p === $page
                ? '<span aria-current="page">' . $p . '</span>'
                : '<a href="' . e(url($chemin, ['page' => $p] + $params)) . '">' . $p . '</a>';
        }
        return $h . '</nav>';
    }

    /**
     * Graphique en barres horizontales, en CSS seulement.
     * @param array $series [libellé, valeur, classe de couleur facultative]
     */
    public static function barres(array $series): string
    {
        $max = max(array_column($series, 1) ?: [0]) ?: 1;
        $h = '<div class="barres">';
        foreach ($series as $s) {
            [$libelle, $valeur] = $s;
            $h .= '<div class="barre"><span class="barre-libelle">' . e($libelle) . '</span>'
                . '<span class="barre-piste"><span class="barre-remplie ' . e($s[2] ?? '') . '" style="inline-size:'
                . round($valeur * 100 / $max) . '%"></span></span><span class="barre-valeur">' . (int) $valeur . '</span></div>';
        }
        return $h . '</div>';
    }

    public static function csrf(): string
    {
        return '<input type="hidden" name="csrf" value="' . e(\App\Core\Session::csrf()) . '">';
    }

    /**
     * Champ de formulaire avec son libellé et son erreur.
     * $type : text, email, password, number, date, textarea, select, cases (cases à cocher), file
     */
    public static function champ(string $type, string $nom, string $libelle, mixed $valeur = '', array $options = [], array $attrs = [], string $erreur = ''): string
    {
        $id = $attrs['id'] ?? 'champ-' . preg_replace('/\W/', '', $nom);
        unset($attrs['id']);
        $a = '';
        foreach ($attrs as $k => $v) $a .= $v === true ? ' ' . e($k) : ($v === false || $v === null ? '' : ' ' . e($k) . '="' . e($v) . '"');
        $etoile = isset($attrs['required']) ? ' <span class="requis" aria-hidden="true">*</span>' : '';
        $h = $type === 'cases'
            ? '<div class="champ" role="group" aria-labelledby="' . $id . '"><span class="libelle" id="' . $id . '">' . e($libelle) . '</span>'
            : '<div class="champ' . ($erreur ? ' champ-erreur' : '') . '"><label for="' . $id . '">' . e($libelle) . $etoile . '</label>';
        $h .= match ($type) {
            'textarea' => '<textarea id="' . $id . '" name="' . e($nom) . '"' . $a . '>' . e($valeur) . '</textarea>',
            'select'   => '<select id="' . $id . '" name="' . e($nom) . '"' . $a . '>' . self::options($options, $valeur, $attrs['placeholder'] ?? t('Choisir')) . '</select>',
            'cases'    => '<div class="cases">' . implode('', array_map(
                fn($val, $texte) => '<label class="case"><input type="checkbox" name="' . e($nom) . '[]" value="' . e($val) . '"'
                    . (in_array((string) $val, array_map('strval', (array) $valeur), true) ? ' checked' : '') . '> ' . e($texte) . '</label>',
                array_keys($options), $options)) . '</div>',
            default    => '<input id="' . $id . '" type="' . e($type) . '" name="' . e($nom) . '"' . ($type === 'file' ? '' : ' value="' . e($valeur) . '"') . $a . '>',
        };
        return $h . ($erreur ? '<span class="erreur">' . e($erreur) . '</span>' : '') . '</div>';
    }

    private static function options(array $options, mixed $valeur, string $vide): string
    {
        $h = '<option value="">' . e($vide) . '</option>';
        foreach ($options as $val => $texte) {
            $h .= '<option value="' . e($val) . '"' . ((string) $val === (string) $valeur ? ' selected' : '') . '>' . e($texte) . '</option>';
        }
        return $h;
    }

    /** Bouton dans un petit formulaire POST (actions : valider, archiver…). $precision : libellé complet lu par les lecteurs d'écran. */
    public static function action(string $chemin, string $libelle, string $classe = 'bouton', array $champs = [], string $precision = ''): string
    {
        $h = '<form method="post" action="' . e(url($chemin)) . '" class="form-action">' . self::csrf();
        foreach ($champs as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
        return $h . '<button class="' . e($classe) . '"' . ($precision !== '' ? ' aria-label="' . e($precision) . '"' : '') . '>' . e($libelle) . '</button></form>';
    }

    /**
     * Diagramme circulaire en CSS (conic-gradient), avec sa légende.
     * @param array $parts [libellé, valeur, couleur CSS]
     */
    public static function camembert(array $parts): string
    {
        $total = array_sum(array_column($parts, 1)) ?: 1;
        $angle = 0;
        $segments = [];
        $legende = '';
        foreach ($parts as [$libelle, $valeur, $couleur]) {
            $fin = $angle + $valeur * 360 / $total;
            $segments[] = "$couleur {$angle}deg {$fin}deg";
            $angle = $fin;
            $legende .= '<li><span class="pastille" style="background:' . e($couleur) . '"></span>' . e($libelle)
                . '<strong>' . (int) $valeur . '</strong><small>' . pourcentage($valeur, $total) . '</small></li>';
        }
        return '<div class="camembert"><div class="camembert-disque" role="img" aria-label="' . e(implode(', ', array_map(fn($p) => $p[0] . ' ' . $p[1], $parts)))
            . '" style="background:conic-gradient(' . implode(',', $segments) . ')"></div><ul class="legende">' . $legende . '</ul></div>';
    }

    /**
     * Courbe d'évolution en SVG.
     * @param array $etiquettes abscisses (ex. années)
     * @param array $series     libellé => [valeurs alignées sur les étiquettes, couleur CSS]
     */
    public static function courbe(array $etiquettes, array $series): string
    {
        $l = 560; $h = 200; $m = 28;
        $max = max(1, ...array_merge(...array_map(fn($s) => $s[0], array_values($series))));
        $n = max(1, count($etiquettes) - 1);
        $x = fn($i) => $m + $i * ($l - 2 * $m) / $n;
        $y = fn($v) => $h - $m - $v * ($h - 2 * $m) / $max;
        $svg = '<svg class="courbe" viewBox="0 0 ' . $l . ' ' . $h . '" role="img" aria-label="' . e(t('Évolution par année')) . '">';
        foreach ([0, 0.5, 1] as $f) {
            $yy = $y($max * $f);
            $svg .= '<line x1="' . $m . '" x2="' . ($l - $m) . '" y1="' . $yy . '" y2="' . $yy . '" class="grille"/><text x="4" y="' . ($yy + 4) . '" class="axe">' . round($max * $f) . '</text>';
        }
        foreach ($etiquettes as $i => $et) $svg .= '<text x="' . $x($i) . '" y="' . ($h - 6) . '" class="axe" text-anchor="middle">' . e($et) . '</text>';
        $legende = '';
        foreach ($series as $nom => [$valeurs, $couleur]) {
            $points = implode(' ', array_map(fn($i, $v) => $x($i) . ',' . $y($v), array_keys($valeurs), $valeurs));
            $svg .= '<polyline class="trace" pathLength="1" points="' . $points . '" fill="none" stroke="' . e($couleur) . '" stroke-width="2.5" stroke-linejoin="round"/>';
            foreach ($valeurs as $i => $v) $svg .= '<circle cx="' . $x($i) . '" cy="' . $y($v) . '" r="3.5" fill="' . e($couleur) . '"><title>' . e($nom . ' ' . $etiquettes[$i] . ' : ' . $v) . '</title></circle>';
            $legende .= '<li><span class="pastille" style="background:' . e($couleur) . '"></span>' . e($nom) . '</li>';
        }
        return '<figure class="figure-courbe">' . $svg . '</svg><ul class="legende legende-ligne">' . $legende . '</ul></figure>';
    }

    /** Porteur d'un projet : lien vers son profil si l'utilisateur a le droit de l'ouvrir (Profil::marquerPorteurs), sinon son nom. */
    public static function lienPorteur(array $p): string
    {
        return $p['porteur_ouvrable'] ? self::lienProfil((int) $p['porteur_id'], $p['porteur']) : e($p['porteur']);
    }

    /** Lien vers le profil d'une personne */
    public static function lienProfil(int $id, string $nom): string
    {
        return '<a href="' . e(url('/profils/' . $id)) . '">' . e($nom) . '</a>';
    }

    /**
     * Avis reçu sur un projet : l'origine sur le verre vert (programme ou type d'avis, auteur, date), le texte à côté.
     * $origine : ce qui est écrit en grand ; $pied : HTML déjà échappé affiché sous le texte (projet et statut).
     */
    public static function commentaire(array $c, string $origine, string $pied = ''): string
    {
        // « Panel d'évaluation PRIMA » sous « PRIMA » : le nom du programme n'est pas répété
        $auteur = preg_replace('/(?<!\bde|\bdu)\s+' . preg_quote($origine, '/') . '$/u', '', (string) $c['auteur']);
        return '<figure class="commentaire"><figcaption class="commentaire-origine"><strong>' . e($origine) . '</strong>'
            . ($auteur !== '' && $auteur !== $origine ? '<span>' . e($auteur) . '</span>' : '')
            . '<time datetime="' . e(substr((string) $c['cree_le'], 0, 10)) . '">' . date_fr($c['cree_le']) . '</time></figcaption>'
            . '<div class="commentaire-corps"><blockquote dir="auto">' . nl2br(e($c['contenu'])) . '</blockquote>'
            . ($pied !== '' ? '<p class="commentaire-pied">' . $pied . '</p>' : '') . '</div></figure>';
    }

    /** Domaines de recherche ; chacun ouvre l'annuaire sur les chercheurs du même domaine. */
    public static function domaines(array $domaines): string
    {
        return '<ul class="pastilles">' . implode('', array_map(
            fn($d) => '<li><a href="' . e(url('/chercheurs', ['domaine' => $d])) . '">' . e($d) . '</a></li>', $domaines)) . '</ul>';
    }

    /** Rejet d'une déclaration : le motif est obligatoire, le porteur le lira. $id : identifiant unique du champ dans la page. */
    public static function formulaireRejet(int $projetId, string $id, string $retour = ''): string
    {
        return '<form method="post" action="' . e(url('/projets/' . $projetId . '/valider')) . '" class="formulaire formulaire-rejet">' . self::csrf()
            . '<input type="hidden" name="decision" value="rejeter">' . ($retour !== '' ? '<input type="hidden" name="retour" value="' . e($retour) . '">' : '')
            . self::champ('textarea', 'motif', t('Motif du rejet'), '', [], ['id' => $id, 'required' => true, 'autofocus' => $retour !== '', 'rows' => 4, 'maxlength' => \App\Models\Projet::MOTIF_MAX,
                'placeholder' => t('Ce qui manque ou ce qui est à corriger'), 'aria-describedby' => $id . '-aide'])
            . '<p class="discret aide" id="' . e($id) . '-aide">' . t('Le porteur reçoit ce texte et peut corriger puis renvoyer sa déclaration.') . '</p>'
            . '<div class="actions"><button class="bouton bouton-plein">' . t('Rejeter la déclaration') . '</button></div></form>';
    }

    /** Sous le titre d'un projet, dans une liste : sa déclaration attend une validation, ou a été rejetée. */
    public static function mentionValidation(array $p): string
    {
        return match ($p['validation']) {
            'en_attente' => '<small>' . t('validation en attente') . '</small>',
            'rejetee'    => '<small>' . t('déclaration rejetée, à corriger') . '</small>',
            default      => '',
        };
    }

    /** Lien vers la fiche d'un projet */
    public static function lienProjet(array $p): string
    {
        return '<a href="' . e(url('/projets/' . $p['id'])) . '">' . e($p['titre']) . '</a>';
    }
}
