// Comportements communs (jQuery).
$(function () {
  // Jeton CSRF envoyé avec chaque requête Ajax (vérifié côté serveur pour les POST)
  $.ajaxSetup({ headers: { 'X-CSRF-Token': $('meta[name="csrf"]').attr('content') } });

  // Menu latéral sur mobile
  $('[data-bascule]').on('click', function () { $($(this).data('bascule')).toggleClass('ouvert'); });

  // Filtres : recharge la zone cible sans recharger la page, et garde l'adresse à jour
  function charger($cible, adresse) {
    $cible.addClass('chargement');
    $.get(adresse).done(function (html) {
      $cible.html(html);
      history.replaceState(null, '', adresse);
    }).always(function () { $cible.removeClass('chargement'); });
  }

  var minuteur;
  $(document).on('input change', '.js-filtres', function () {
    var $form = $(this);
    clearTimeout(minuteur);
    minuteur = setTimeout(function () {
      charger($($form.data('cible')), $form.attr('action') + '?' + $form.serialize());
    }, 250);
  });
  $(document).on('submit', '.js-filtres', function (e) { e.preventDefault(); });

  // Le lien d'export CSV suit les filtres affichés
  $(document).on('input change', '.js-filtres', function () {
    var $form = $(this);
    $('.js-export').attr('href', function (i, h) { return h.split('?')[0] + '?' + $form.serialize(); });
  });

  // Listes déroulantes qui rechargent la page (ex. choix de l'établissement)
  $(document).on('change', '.js-auto select', function () { this.form.submit(); });

  $(document).on('click', '.js-imprimer', function () { window.print(); });

  // Bord de défilement : l'en-tête translucide ne se détache que lorsque du contenu passe dessous
  var defile = function () { document.body.classList.toggle('defile', window.scrollY > 0); };
  window.addEventListener('scroll', defile, { passive: true }); defile();

  // Champs conditionnels : data-si-champ="nature" + data-si-valeurs="a b" (afficher si) ou data-si-pas="a b" (masquer si)
  function conditions() {
    $('[data-si-champ]').each(function () {
      var $bloc = $(this), $form = $bloc.closest('form');
      var valeur = $form.find('[name="' + $bloc.data('si-champ') + '"]').val() || '';
      var liste = String($bloc.attr('data-si-valeurs') !== undefined ? $bloc.attr('data-si-valeurs') : $bloc.attr('data-si-pas')).split(' ');
      var visible = $bloc.attr('data-si-valeurs') !== undefined ? liste.indexOf(valeur) >= 0 : liste.indexOf(valeur) < 0;
      $bloc.toggle(visible).find('input, select, textarea').prop('disabled', !visible);
    });
  }
  $(document).on('change', 'form select', conditions);
  conditions();

  // Pagination dans une zone rechargée par des filtres
  $(document).on('click', '.js-filtres ~ [id] .pagination a', function (e) {
    e.preventDefault();
    charger($(this).closest('[id]'), this.href);
  });
});
