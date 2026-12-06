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

    public static function indicateur(string $libelle, string|int $valeur, string $detail = ''): string
    {
        return '<div class="indicateur"><span class="indicateur-libelle">' . e($libelle) . '</span>'
            . '<strong class="indicateur-valeur">' . e($valeur) . '</strong>'
            . ($detail !== '' ? '<span class="indicateur-detail">' . e($detail) . '</span>' : '') . '</div>';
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
                $h .= '<td data-libelle="' . e($libelle) . '">'
                    . (isset($formats[$cle]) ? $formats[$cle]($l) : e($l[$cle] ?? '')) . '</td>';
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table></div>';
    }

    /**
     * Formulaire de filtres : chaque changement recharge la zone $cible en Ajax (assets/js/app.js).
     * @param array $champs nom => [libellé, [valeur => texte]] ; options null = champ de recherche
     */
    public static function filtres(string $action, array $champs, array $valeurs, string $cible): string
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
}
