<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Models\Projet;
use App\Views\Composants;

/** Fiche détaillée d'un projet : informations, cycle de vie, partenaires, documents, commentaires, aide à la décision. */
final class FicheProjetVue extends View
{
    public function __construct(private array $u, private array $p, private array $d, private array $ref)
    {
        $this->titre = t('Fiche projet');
    }

    protected function contenu(): void
    {
        $p = $this->p;
        $gerer = $this->d['peutGerer'] && !$p['archive'];
        ?>
<article class="fiche">
  <header class="fiche-entete carte">
    <div class="fiche-titre">
      <div class="etiquettes">
        <?= Composants::badge($p['statut']) ?>
        <?= $p['archive'] ? Composants::badge('archive', true) : '' ?>
        <?= $p['date_cloture'] && in_array($p['statut'], Projet::MODIFIABLES, true) ? Composants::echeance($p['date_cloture']) : '' ?>
        <?php if ($p['validation'] === 'en_attente'): ?><span class="etiquette-neutre"><?= t('Validation de l\'établissement en attente') ?></span><?php endif; ?>
        <?php if ($p['validation'] === 'rejetee'): ?><span class="etiquette-neutre"><?= t('Déclaration rejetée par l\'établissement') ?></span><?php endif; ?>
      </div>
      <h2><?= e($p['titre']) ?></h2>
      <p class="discret"><?= $this->d['porteurProfil'] ? Composants::lienProfil((int) $p['porteur_id'], $p['porteur']) : e($p['porteur']) ?> · <?= e($p['etablissement_nom']) ?> · <?= t('Région :r', ['r' => $p['region']]) ?></p>
    </div>
    <div class="actions">
      <?php if ($gerer && in_array($p['statut'], Projet::MODIFIABLES, true)): ?>
        <a class="bouton" href="<?= url('/projets/' . $p['id'] . '/modifier') ?>"><?= t('Modifier') ?></a>
      <?php endif; ?>
      <button type="button" class="bouton bouton-secondaire js-imprimer"><?= t('Imprimer la fiche') ?></button>
    </div>
  </header>

  <div class="fiche-grille">
    <div class="fiche-principale">
      <?php $this->informations(); ?>
      <?php if ($gerer && Projet::TRANSITIONS[$p['statut']]) $this->cycleDeVie(); ?>
      <?php if ($gerer && $this->u['role'] === 'gestionnaire' && in_array($p['statut'], Projet::DECISIONS, true)) $this->correctionDecision(); ?>
      <?php $this->partenaires($gerer && $this->d['partenairesModifiables']); ?>
      <?php $this->documents($gerer); ?>
      <?php $this->commentaires($gerer); ?>
      <?php $this->historique(); ?>
    </div>
    <aside class="fiche-laterale">
      <?php if ($this->u['role'] === 'gestionnaire' && $p['validation'] === 'en_attente' && !$p['archive']): ?>
        <section class="carte" id="validation">
          <h3><?= t('Validation de la déclaration') ?></h3>
          <p class="discret"><?= t('Votre établissement demande de valider les déclarations avant qu\'elles soient visibles au niveau national.') ?></p>
          <div class="actions">
            <?= Composants::action('/projets/' . $p['id'] . '/valider', t('Valider'), 'bouton bouton-plein', ['decision' => 'valider']) ?>
          </div>
          <details class="ajout">
            <summary><?= t('Rejeter avec un motif') ?></summary>
            <?= Composants::formulaireRejet((int) $p['id'], 'motif') ?>
          </details>
        </section>
      <?php endif; ?>
      <?php if ($gerer && $p['validation'] === 'rejetee'): ?>
        <section class="carte">
          <h3><?= t('Déclaration rejetée par l\'établissement') ?></h3>
          <?php if ($r = $this->d['rejet']): ?>
            <blockquote class="motif" dir="auto"><?= nl2br(e($r['description'])) ?></blockquote>
            <p class="motif-auteur"><?= e($r['auteur']) ?>, <time datetime="<?= e(substr($r['cree_le'], 0, 10)) ?>"><?= date_fr($r['cree_le']) ?></time></p>
          <?php endif; ?>
          <p class="discret"><?= t('Corrigez les informations du projet, puis renvoyez la déclaration.') ?></p>
          <?= Composants::action('/projets/' . $p['id'] . '/redemander-validation', t('Redemander la validation'), 'bouton bouton-plein') ?>
        </section>
      <?php endif; ?>
      <?php foreach ($this->d['interlocuteurs'] as $i): ?><?= Composants::carteContact($i, t('Votre interlocuteur')) ?><?php endforeach; ?>
      <?php if ($this->d['porteurProfil']): ?><?= Composants::carteContact($this->d['porteurProfil'], t('Porteur du projet')) ?><?php endif; ?>
      <?php $this->aideDecision($gerer); ?>
      <?php $this->besoinsEtCauses(); ?>
      <?php if ($this->d['peutGerer']) $this->archivage(); ?>
    </aside>
  </div>
</article>
<?php
    }

    private function informations(): void
    {
        $p = $this->p;
        $lignes = [
            t('Type') => t('nature.' . $p['nature']) . ' · ' . t('portee.' . $p['portee']),
            t('Programme') => $p['programme'] ? $p['programme'] . ' · ' . $p['appel'] : t('projet.sans_appel'),
            t('Clôture de l\'appel') => date_fr($p['date_cloture']),
            t('Budget estimé') => $p['nature'] === 'mobilite' ? t('Sans budget (mobilité)') : montant($p['budget_estime']),
            t('Durée prévue') => $p['duree_mois'] ? $p['duree_mois'] . ' ' . t('mois') : '—',
            t('Déclaré le') => date_fr($p['cree_le']),
            t('Soumis le') => date_fr($p['date_soumission']),
            t('Décision le') => $p['date_decision'] ? date_fr($p['date_decision']) . ' · ' . t('saisie par :nom', ['nom' => $p['decision_par']]) : '—',
        ];
        ?>
<section class="carte">
  <h3><?= t('Informations') ?></h3>
  <dl class="informations">
    <?php foreach ($lignes as $libelle => $valeur): ?><div><dt><?= e($libelle) ?></dt><dd><?= e($valeur) ?></dd></div><?php endforeach; ?>
  </dl>
  <?php if ($p['resume']): ?><p class="resume"><?= nl2br(e($p['resume'])) ?></p><?php endif; ?>
</section>
<?php
    }

    private function cycleDeVie(): void
    {
        $p = $this->p;
        $suivants = Projet::TRANSITIONS[$p['statut']];
        ?>
<section class="carte">
  <h3><?= t('Faire avancer le projet') ?></h3>
  <p class="discret"><?= in_array('accepte', $suivants, true) ? t('Déclarez la décision du programme dès que vous la connaissez.') : t('Indiquez la nouvelle étape quand elle est atteinte.') ?></p>
  <form method="post" action="<?= url('/projets/' . $p['id'] . '/statut') ?>" class="formulaire grille-formulaire">
    <?= Composants::csrf() ?>
    <?= Composants::champ('select', 'statut', t('Nouveau statut'), '', array_combine($suivants, array_map(fn($s) => t('statut.' . $s), $suivants)), ['required' => true]) ?>
    <div data-si-champ="statut" data-si-valeurs="soumis accepte refuse">
      <?= Composants::champ('date', 'date', t('Date'), date('Y-m-d'), [], ['max' => date('Y-m-d')]) ?>
    </div>
    <div class="pleine-largeur" data-si-champ="statut" data-si-valeurs="refuse">
      <?= Composants::champ('cases', 'causes', t('Causes du refus'), [], $this->ref['causes']) ?>
      <?= Composants::champ('text', 'precision', t('Précision (retour du programme)'), '', [], ['maxlength' => 255]) ?>
    </div>
    <div class="actions-formulaire pleine-largeur"><button class="bouton bouton-plein"><?= t('Enregistrer') ?></button></div>
  </form>
</section>
<?php
    }

    /** Gestionnaire : une décision saisie par erreur se corrige, avec un motif gardé dans l'historique. */
    private function correctionDecision(): void
    {
        $p = $this->p;
        $refus = array_filter($this->d['causes'], fn($c) => $c['type'] === 'refus');
        ?>
<section class="carte">
  <h3><?= t('Décision du programme') ?></h3>
  <p class="discret"><?= t(':statut le :date. Décision saisie par :nom.', ['statut' => t('statut.' . $p['statut']), 'date' => date_fr($p['date_decision']), 'nom' => $p['decision_par']]) ?></p>
  <details class="ajout">
    <summary><?= t('Corriger une erreur de saisie') ?></summary>
    <form method="post" action="<?= url('/projets/' . $p['id'] . '/corriger-decision') ?>" class="formulaire grille-formulaire">
      <?= Composants::csrf() ?>
      <?= Composants::champ('select', 'decision', t('Décision'), $p['statut'], array_combine(Projet::DECISIONS, array_map(fn($s) => t('statut.' . $s), Projet::DECISIONS)), ['required' => true]) ?>
      <?= Composants::champ('date', 'date', t('Date'), $p['date_decision'], [], ['required' => true, 'min' => $p['date_soumission'], 'max' => date('Y-m-d')]) ?>
      <div class="pleine-largeur" data-si-champ="decision" data-si-valeurs="refuse">
        <?= Composants::champ('cases', 'causes', t('Causes du refus'), array_column($refus, 'cause_id'), $this->ref['causes']) ?>
        <?= Composants::champ('text', 'precision', t('Précision (retour du programme)'), array_values($refus)[0]['precision_cause'] ?? '', [], ['maxlength' => 255]) ?>
      </div>
      <div class="pleine-largeur"><?= Composants::champ('textarea', 'motif', t('Pourquoi cette correction ?'), '', [], ['required' => true, 'rows' => 2, 'maxlength' => Projet::MOTIF_MAX]) ?></div>
      <p class="discret aide pleine-largeur"><?= t('La décision d\'origine et ce motif restent dans l\'historique du projet.') ?></p>
      <div class="actions-formulaire pleine-largeur"><button class="bouton bouton-plein"><?= t('Corriger la décision') ?></button></div>
    </form>
  </details>
</section>
<?php
    }

    private function partenaires(bool $modifiables): void
    {
        $liste = $this->d['partenaires'];
        $roles = ['partenaire' => t('Partenaire'), 'coordinateur' => t('Coordinateur'), 'accueil' => t('Établissement d\'accueil')];
        ?>
<section class="carte" id="partenaires">
  <h3><?= t('Partenaires') ?> <span class="compte-titre"><?= count($liste) ?></span></h3>
  <?= Composants::tableau(['nom' => t('Partenaire'), 'pays' => t('Pays'), 'role' => t('Rôle'), 'ajoute_le' => t('Ajouté le')] + ($modifiables ? ['actions' => ''] : []), $liste, [
        'nom' => fn($pa) => '<a href="' . e(url('/partenaires/' . $pa['id'])) . '">' . e($pa['nom']) . '</a><small>' . e($pa['ville']) . '</small>',
        'pays' => fn($pa) => e($pa['pays']) . '<small>' . e($pa['continent']) . '</small>',
        'role' => fn($pa) => e($roles[$pa['role']]),
        'ajoute_le' => fn($pa) => date_fr($pa['ajoute_le']),
        'actions' => fn($pa) => Composants::action('/projets/' . $this->p['id'] . '/partenaires/' . $pa['id'] . '/retirer', t('Retirer'), 'bouton bouton-petit bouton-secondaire', [], t('Retirer :nom', ['nom' => $pa['nom']])),
      ], t('Aucun partenaire pour l\'instant.')) ?>
  <?php if ($modifiables): ?>
    <details class="ajout">
      <summary><?= t('Ajouter un partenaire') ?></summary>
      <form method="post" action="<?= url('/projets/' . $this->p['id'] . '/partenaires') ?>" class="formulaire grille-formulaire">
        <?= Composants::csrf() ?>
        <div class="pleine-largeur">
          <?= Composants::champ('select', 'partenaire_id', t('Partenaire déjà enregistré'), '', array_map(fn($pa) => $pa['nom'] . ' · ' . $pa['ville'] . ' (' . $pa['pays'] . ')', $this->d['annuaire']), ['placeholder' => t('Nouveau partenaire (à saisir ci-dessous)')]) ?>
        </div>
        <div class="pleine-largeur grille-formulaire" data-si-champ="partenaire_id" data-si-valeurs="">
          <?= Composants::champ('text', 'nom', t('Nom de l\'institution'), '', [], ['maxlength' => 150]) ?>
          <?= Composants::champ('text', 'ville', t('Ville'), '', [], ['maxlength' => 80]) ?>
          <?= Composants::champ('select', 'pays', t('Pays'), '', $this->ref['pays']) ?>
          <p class="discret aide"><?= t('Si ce partenaire existe déjà (même nom, ville et pays), il est réutilisé : pas de doublon.') ?></p>
        </div>
        <?= Composants::champ('select', 'role', t('Rôle'), 'partenaire', $roles) ?>
        <div class="actions-formulaire"><button class="bouton bouton-plein"><?= t('Ajouter') ?></button></div>
      </form>
    </details>
  <?php endif; ?>
</section>
<?php
    }

    private function documents(bool $gerer): void
    {
        $retirables = $gerer && in_array($this->p['statut'], Projet::MODIFIABLES, true);
        $max = en_mo($this->d['documentMax']);
        ?>
<section class="carte" id="documents">
  <h3><?= t('Documents') ?></h3>
  <?php if (!$this->d['documents']): ?><p class="vide"><?= t('Aucun document.') ?></p><?php endif; ?>
  <ul class="liste-documents">
    <?php foreach ($this->d['documents'] as $doc): ?>
      <li><span><a href="<?= url('/documents/' . $doc['id']) ?>"><?= e($doc['nom']) ?></a>
        <small><?= max(1, (int) round($doc['taille'] / 1024)) ?> <?= t('Ko') ?> · <?= date_fr($doc['cree_le']) ?></small></span>
        <?= $retirables ? Composants::action('/projets/' . $this->p['id'] . '/documents/' . $doc['id'] . '/retirer', t('Retirer'), 'bouton bouton-petit bouton-secondaire', [], t('Retirer :nom', ['nom' => $doc['nom']])) : '' ?></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($gerer): ?>
    <form method="post" action="<?= url('/projets/' . $this->p['id'] . '/documents') ?>" enctype="multipart/form-data" class="formulaire ligne-formulaire">
      <?= Composants::csrf() ?>
      <?= Composants::champ('file', 'fichier', t('Ajouter un document (PDF, Word, Excel, CSV, image · :n Mo)', ['n' => $max]), '', [], ['required' => true,
        'data-taille-max' => $this->d['documentMax'], 'data-trop-lourd' => t('Fichier trop lourd (:n Mo au plus).', ['n' => $max]), 'accept' => '.' . implode(',.', array_keys(config('documents')['types']))]) ?>
      <button class="bouton"><?= t('Envoyer') ?></button>
    </form>
  <?php endif; ?>
</section>
<?php
    }

    private function commentaires(bool $gerer): void
    {
        $types = ['evaluation' => t('Commentaire d\'évaluateur'), 'recommandation' => t('Recommandation'), 'accompagnement' => t('Note d\'accompagnement')];
        ?>
<section class="carte commentaires" id="commentaires">
  <h3><?= t('Commentaires et recommandations') ?></h3>
  <?php if (!$this->d['commentaires']): ?><p class="vide"><?= t('Aucun commentaire.') ?></p><?php endif; ?>
  <?php foreach ($this->d['commentaires'] as $c): ?>
    <?= Composants::commentaire($c, $types[$c['type']]) ?>
  <?php endforeach; ?>
  <?php if ($gerer): ?>
    <details class="ajout">
      <summary><?= t('Enregistrer un commentaire reçu') ?></summary>
      <form method="post" action="<?= url('/projets/' . $this->p['id'] . '/commentaires') ?>" class="formulaire grille-formulaire">
        <?= Composants::csrf() ?>
        <?= Composants::champ('select', 'type', t('Type'), 'evaluation', $types, ['required' => true]) ?>
        <div data-si-champ="type" data-si-pas="accompagnement"><?= Composants::champ('text', 'auteur', t('Auteur (panel, évaluateur)'), '', [], ['maxlength' => 150]) ?></div>
        <div class="pleine-largeur"><?= Composants::champ('textarea', 'contenu', t('Commentaire'), '', [], ['required' => true, 'rows' => 3, 'maxlength' => 5000]) ?></div>
        <div class="actions-formulaire"><button class="bouton bouton-plein"><?= t('Enregistrer') ?></button></div>
      </form>
    </details>
  <?php endif; ?>
</section>
<?php
    }

    private function historique(): void
    {
        ?>
<section class="carte">
  <h3><?= t('Historique') ?></h3>
  <ol class="frise">
    <?php foreach ($this->d['historique'] as $h): ?>
      <li class="<?= $h['nouveau_statut'] ? 'frise-statut' : '' ?>">
        <time datetime="<?= e($h['cree_le']) ?>"><?= date_fr($h['cree_le']) ?></time>
        <p><?= e($this->evenement($h)) ?></p>
        <small><?= e($h['auteur']) ?></small>
      </li>
    <?php endforeach; ?>
  </ol>
</section>
<?php
    }

    /** Phrase d'une ligne d'historique, dans la langue de celui qui lit (le modèle n'enregistre que des données). */
    private function evenement(array $h): string
    {
        $statut = ['statut' => $h['nouveau_statut'] ? t('statut.' . $h['nouveau_statut']) : ''];
        if ($h['action'] === 'decision' && in_array($h['ancien_statut'], Projet::DECISIONS, true)) {
            return t('Décision corrigée : :statut (au lieu de :ancien). :motif', $statut + ['ancien' => t('statut.' . $h['ancien_statut']), 'motif' => $h['description']]);
        }
        $texte = match ($h['action']) {
            'creation'   => t('Déclaré au statut « :statut »', $statut),
            'statut'     => t('Passage au statut « :statut »', $statut),
            'decision'   => t('Décision déclarée : :statut', $statut),
            'document'   => t('Document ajouté : :nom', ['nom' => $h['description']]),
            'partenaire' => t('Partenaire ajouté : :nom', ['nom' => $h['description']]),
            'retrait'    => t('Retiré du projet : :nom', ['nom' => $h['description']]),
            'rejet'      => $h['description'] !== '' ? t('Déclaration rejetée par l\'établissement : :motif', ['motif' => $h['description']]) : t('Déclaration rejetée par l\'établissement'),
            default      => t($h['description']),
        };
        $parGestionnaire = $h['role_auteur'] === 'gestionnaire' && in_array($h['action'], ['statut', 'decision', 'budget'], true);
        return $texte . ($parGestionnaire ? ' ' . t('(saisi par le gestionnaire)') : '');
    }

    /** Texte d'un critère de vérification : [libellé, détail]. */
    private function critere(array $c): array
    {
        ['seuil' => $seuil, 'valeur' => $valeur] = $c;
        return match ($c['critere']) {
            'sans_budget'     => [t('Pas de budget pour la mobilité (ICM)'), ''],
            'budget_max'      => [t('Budget ≤ :max', ['max' => montant($seuil)]), $valeur === null ? t('budget non renseigné') : montant($valeur)],
            'partenaires_min' => [t('Au moins :n partenaire(s)', ['n' => $seuil]), (string) $valeur],
            'pays_min'        => [t('Partenaires dans au moins :n pays', ['n' => $seuil]), (string) $valeur],
            'duree_max'       => [t('Durée ≤ :n mois', ['n' => $seuil]), $valeur === null ? t('durée non renseignée') : $valeur . ' ' . t('mois')],
            'appel_ouvert'    => [t('Appel encore ouvert'), $valeur >= 0 ? 'J-' . $valeur : t('clos le :date', ['date' => date_fr($seuil)])],
        };
    }

    /** Innovation : vérifications avant soumission, risque d'échec, suggestions de partenaires. */
    private function aideDecision(bool $gerer): void
    {
        $avantSoumission = in_array($this->p['statut'], Projet::MODIFIABLES, true);
        $v = $this->d['verifications'];
        if ($avantSoumission && $v): ?>
<section class="carte">
  <h3><?= t('Vérifications avant soumission') ?></h3>
  <p class="discret"><?= t('Critères de l\'appel :appel.', ['appel' => $this->p['appel']]) ?></p>
  <ul class="verifications">
    <?php foreach ($v as $c): [$libelle, $detail] = $this->critere($c); $ok = $c['ok']; ?>
      <li class="<?= $ok ? 'ok' : 'manque' ?>"><span class="marque" aria-hidden="true"><?= $ok ? '✓' : '!' ?></span>
        <span><?= e($libelle) ?><?= $detail !== '' ? '<small>' . e($detail) . '</small>' : '' ?></span>
        <span class="sr-only"><?= $ok ? t('respecté') : t('à corriger') ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif;
        $r = $this->d['risque'];
        if ($avantSoumission && $r && $r['decisions']): ?>
<section class="carte">
  <h3><?= t('Risque d\'échec') ?></h3>
  <p><?= t(':refus refus sur :n décisions dans ce programme.', ['refus' => $r['refus'], 'n' => $r['decisions']]) ?></p>
  <?php if ($r['cause']): ?><p class="discret"><?= t('Cause de refus la plus fréquente : :c. Vérifiez ce point avant de soumettre.', ['c' => $r['cause']]) ?></p><?php endif; ?>
</section>
<?php endif;
        if ($gerer && $avantSoumission && $this->d['suggestions']): ?>
<section class="carte">
  <h3><?= t('Partenaires suggérés') ?></h3>
  <p class="discret"><?= t('Ils ont obtenu des projets acceptés dans ce programme avec d\'autres établissements.') ?></p>
  <ul class="suggestions">
    <?php foreach ($this->d['suggestions'] as $s): ?>
      <li><span><strong><?= e($s['nom']) ?></strong><small><?= e($s['ville'] . ', ' . $s['pays']) ?> · <?= t(':n accepté(s) avec :e', ['n' => $s['nb_acceptes'], 'e' => $s['etablissements']]) ?></small></span>
        <?= Composants::action('/projets/' . $this->p['id'] . '/partenaires', t('Ajouter'), 'bouton bouton-petit', ['partenaire_id' => $s['id']]) ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif;
    }

    private function besoinsEtCauses(): void
    {
        $types = ['abandon' => t('Abandon'), 'non_soumission' => t('Non soumis'), 'refus' => t('Refus')];
        if ($this->d['besoins'] || $this->p['besoin_precision']): ?>
<section class="carte">
  <h3><?= t('Besoin d\'accompagnement') ?></h3>
  <ul class="puces"><?php foreach ($this->d['besoins'] as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
  <?php if ($this->p['besoin_precision']): ?><p class="discret"><?= e($this->p['besoin_precision']) ?></p><?php endif; ?>
  <p class="discret"><?= $this->p['accompagnement_contacte_le'] ? t('Contacté par le service de coopération le :d.', ['d' => date_fr($this->p['accompagnement_contacte_le'])]) : t('Pas encore contacté.') ?></p>
</section>
<?php endif;
        if ($this->d['causes']): ?>
<section class="carte">
  <h3><?= t('Causes d\'échec enregistrées') ?></h3>
  <ul class="causes">
    <?php foreach ($this->d['causes'] as $c): ?>
      <li><strong><?= e($c['libelle']) ?></strong> · <?= e($types[$c['type']]) ?><?= $c['precision_cause'] ? '<small>' . e($c['precision_cause']) . '</small>' : '' ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif;
    }

    private function archivage(): void
    {
        $p = $this->p;
        if ($p['archive']): ?>
<section class="carte">
  <h3><?= t('Projet archivé') ?></h3>
  <p class="discret"><?= t('Aucune suppression : le projet reste consultable et compte dans les analyses.') ?></p>
  <?= Composants::action('/projets/' . $p['id'] . '/desarchiver', t('Sortir des archives'), 'bouton bouton-secondaire') ?>
</section>
<?php return; endif;
        $avant = in_array($p['statut'], Projet::MODIFIABLES, true);
        ?>
<section class="carte">
  <details>
    <summary><?= $avant ? t('Abandonner ou ne pas soumettre') : t('Archiver le projet') ?></summary>
    <form method="post" action="<?= url('/projets/' . $p['id'] . '/archiver') ?>" class="formulaire">
      <?= Composants::csrf() ?>
      <?php if ($avant): ?>
        <?= Composants::champ('select', 'type', t('Situation'), 'abandon', ['abandon' => t('Projet abandonné'), 'non_soumission' => t('Préparé mais non soumis')]) ?>
        <?= Composants::champ('cases', 'causes', t('Raisons'), [], $this->ref['causes']) ?>
        <?= Composants::champ('text', 'precision', t('Précision'), '', [], ['maxlength' => 255]) ?>
      <?php endif; ?>
      <p class="discret"><?= t('Le projet est archivé, jamais supprimé.') ?></p>
      <button class="bouton bouton-danger"><?= t('Archiver') ?></button>
    </form>
  </details>
</section>
<?php
    }
}
