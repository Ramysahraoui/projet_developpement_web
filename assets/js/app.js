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

  // Pagination dans une zone rechargée par des filtres
  $(document).on('click', '.js-filtres ~ [id] .pagination a', function (e) {
    e.preventDefault();
    charger($(this).closest('[id]'), this.href);
  });
});
