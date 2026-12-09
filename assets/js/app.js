// Comportements communs (jQuery).

/* Mouvement : apparitions au défilement, compteurs, graphiques. Aucune bibliothèque :
   IntersectionObserver + requestAnimationFrame, et rien du tout si l'utilisateur réduit les animations. */
var Mouvement = (function () {
  var reduit = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var observateur = !reduit && 'IntersectionObserver' in window && new IntersectionObserver(function (entrees) {
    entrees.forEach(function (e) {
      if (!e.isIntersecting) return;
      observateur.unobserve(e.target);
      declencher(e.target);
    });
  }, { rootMargin: '0px 0px -8% 0px' });

  function declencher(el) {
    if (el.classList.contains('a-reveler')) {
      el.classList.add('revele');
      // Une fois arrivé, l'élément retrouve son état d'origine (pas de transform résiduel)
      el.addEventListener('transitionend', function fin(ev) {
        if (ev.target !== el) return;
        el.classList.remove('a-reveler', 'revele'); el.removeEventListener('transitionend', fin);
      });
    }
    if (el.classList.contains('indicateur-valeur')) compter(el);
    else el.classList.add('en-vue');
  }

  // Compte de 0 à la valeur affichée, en gardant le texte exact du serveur (séparateurs, %, unités)
  function compter(el) {
    var texte = el.textContent, nombres = texte.match(/\d+(?:[\s\u00a0\u202f]\d{3})*/g);
    if (!nombres || /\d[.,]\d/.test(texte)) return;
    var cibles = nombres.map(function (n) { return parseInt(n.replace(/\D/g, ''), 10); });
    if (Math.max.apply(null, cibles) < 2) return;
    var sep = (texte.match(/\d([\s\u00a0\u202f])\d{3}/) || [])[1] || '';
    var grouper = function (v) { return sep ? String(v).replace(/\B(?=(\d{3})+(?!\d))/g, sep) : String(v); };
    var debut = performance.now(), duree = 600;
    el.setAttribute('aria-label', texte);
    (function pas(t) {
      var p = Math.min(1, (t - debut) / duree), k = 1 - Math.pow(1 - p, 3), i = 0;
      el.textContent = p < 1 ? texte.replace(/\d+(?:[\s\u00a0\u202f]\d{3})*/g, function () { return grouper(Math.round(cibles[i++] * k)); }) : texte;
      if (p < 1) requestAnimationFrame(pas); else el.removeAttribute('aria-label');
    })(debut);
  }

  // Observe les graphiques et les blocs situés sous la ligne de flottaison
  function observer(racine) {
    var graphiques = racine.querySelectorAll('.barres, .courbe, .camembert-disque, .indicateur-valeur');
    if (!observateur) { graphiques.forEach(function (g) { g.classList.add('en-vue'); }); return; }
    // Les scènes de l'accueil pilotent elles-mêmes leurs graphiques (voir accueil.js)
    graphiques = Array.prototype.filter.call(graphiques, function (g) { return !g.closest('[data-scene]'); });
    graphiques.forEach(function (g) { observateur.observe(g); });
    var bas = window.innerHeight;
    racine.querySelectorAll('.contenu > *, .contenu-public > *, .pile > .carte, .grille-2 > .carte, .grille-egale > .carte, .grille-appels > .carte, .grille-indicateurs > .indicateur')
      .forEach(function (b) {
        if (b.getBoundingClientRect().top < bas || b.parentElement.closest('.a-reveler')) return;
        b.classList.add('a-reveler'); observateur.observe(b);
      });
  }

  // Rejoue une animation CSS (ex. contenu remplacé par Ajax)
  function rejouer(el, classe) {
    if (reduit || !el) return;
    el.classList.remove(classe); void el.offsetWidth; el.classList.add(classe);
    el.addEventListener('animationend', function fin(ev) { if (ev.target === el) { el.classList.remove(classe); el.removeEventListener('animationend', fin); } });
  }

  return { observer: observer, rejouer: rejouer, compter: compter, reduit: reduit };
})();
$(function () {
  // Jeton CSRF envoyé avec chaque requête Ajax (vérifié côté serveur pour les POST)
  $.ajaxSetup({ headers: { 'X-CSRF-Token': $('meta[name="csrf"]').attr('content') } });

  // Menu latéral sur mobile : état annoncé aux lecteurs d'écran, Échap le referme
  $('[data-bascule]').on('click', function () {
    var ouvert = $($(this).data('bascule')).toggleClass('ouvert').hasClass('ouvert');
    $(this).attr('aria-expanded', ouvert);
  });
  // Le menu mobile flotte sur le contenu : un toucher à côté le referme
  $(document).on('click', function (e) {
    $('[data-bascule]').each(function () {
      var $panneau = $($(this).data('bascule'));
      if ($panneau.hasClass('ouvert') && !$(e.target).closest($panneau).length && !$(e.target).closest(this).length) {
        $panneau.removeClass('ouvert'); $(this).attr('aria-expanded', false);
      }
    });
  });
  $(document).on('keydown', function (e) {
    if (e.key !== 'Escape') return;
    $('[data-bascule]').each(function () {
      var $panneau = $($(this).data('bascule'));
      if ($panneau.hasClass('ouvert')) { $panneau.removeClass('ouvert'); $(this).attr('aria-expanded', false).trigger('focus'); }
    });
  });

  // Squelette : reprend la forme exacte du tableau affiché (mêmes en-têtes, même nombre de lignes,
  // mêmes libellés en mobile) pour que rien ne saute quand les vraies données arrivent
  var CHARGEMENT = { fr: 'Chargement…', ar: 'جارٍ التحميل…', en: 'Loading…' }[document.documentElement.lang] || 'Chargement…';
  function squelette($cible) {
    var $table = $cible.find('.tableau').first(), lignes = '', i, j;
    var largeur = function (k) { return [72, 48, 88, 60, 40, 80][k % 6] + '%'; };
    if (!$table.length) {
      for (i = 0; i < 4; i++) lignes += '<span class="os" style="inline-size:' + largeur(i) + '"></span>';
      return '<div class="squelette squelette-texte" aria-hidden="true">' + lignes + '</div>';
    }
    var libelles = $table.find('tbody tr:first td').map(function () { return $(this).attr('data-libelle') || ''; }).get();
    var n = Math.min(Math.max($table.find('tbody tr').length, 3), 8), cols = Math.max(libelles.length, $table.find('thead th').length, 1);
    for (i = 0; i < n; i++) {
      lignes += '<tr>';
      for (j = 0; j < cols; j++) lignes += '<td data-libelle="' + $('<span>').text(libelles[j] || '').html() + '"><span class="os" style="inline-size:' + largeur(i + j) + '"></span></td>';
      lignes += '</tr>';
    }
    return '<div class="tableau-defilant squelette" aria-hidden="true"><table class="tableau"><thead>' + $table.find('thead').html() + '</thead><tbody>' + lignes + '</tbody></table></div>';
  }

  // Filtres : recharge la zone cible sans recharger la page, et garde l'adresse à jour.
  // Réponse rapide (< 150 ms) : rien ne bouge. Sinon : squelette à la place du contenu.
  function charger($cible, adresse) {
    var precedente = $cible.data('requete');
    if (precedente) precedente.abort();
    clearTimeout($cible.data('minuteurSquelette'));
    $cible.addClass('chargement').attr('aria-busy', 'true');
    $cible.data('minuteurSquelette', setTimeout(function () {
      if ($cible.data('avant') === undefined) $cible.data('avant', $cible.html());
      $cible.html(squelette($cible) + '<span class="sr-only" role="status">' + CHARGEMENT + '</span>');
    }, 150));
    var requete = $.get(adresse).done(function (html) {
      $cible.html(html);
      history.replaceState(null, '', adresse);
      Mouvement.rejouer($cible[0], 'apparition');
      Mouvement.observer($cible[0]);
    }).fail(function (x, statut) {
      // Échec réseau : on remet ce qui était affiché plutôt que de laisser un squelette vide
      if (statut !== 'abort' && $cible.data('avant') !== undefined) $cible.html($cible.data('avant'));
    }).always(function (x, statut) {
      if (statut === 'abort') return;
      clearTimeout($cible.data('minuteurSquelette'));
      $cible.removeClass('chargement').removeAttr('aria-busy').removeData('avant requete');
    });
    $cible.data('requete', requete);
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

  Mouvement.observer(document);

  /* Sélecteur de langue : un curseur de verre qu'on peut attraper et faire glisser.
     Survol : il grossit. Appui maintenu : il suit la souris (ou le doigt), avec une résistance aux bords.
     Relâché : il se pose sur la langue la plus proche, puis la page change de langue. Clavier : liens normaux. */
  document.querySelectorAll('.langues').forEach(function (nav) {
    var curseur = nav.querySelector('.langues-curseur');
    var liens = Array.prototype.slice.call(nav.querySelectorAll('a'));
    if (!curseur || !liens.length) return;
    var actif = liens.filter(function (a) { return a.hasAttribute('aria-current'); })[0] || liens[0];
    var x = 0, depart = null, x0 = 0, glisse = false, annulerClic = false;

    function placer(a, anime) {
      curseur.classList.toggle('sans-transition', !anime);
      curseur.style.inlineSize = a.offsetWidth + 'px';
      x = a.offsetLeft;
      curseur.style.transform = 'translateX(' + x + 'px)';
    }
    function plusProche(px) {
      var centre = px + curseur.offsetWidth / 2;
      return liens.reduce(function (m, a) { return Math.abs(a.offsetLeft + a.offsetWidth / 2 - centre) < Math.abs(m.offsetLeft + m.offsetWidth / 2 - centre) ? a : m; });
    }
    function choisir(a) {
      placer(a, true);
      if (a === actif) return;
      liens.forEach(function (l) { l.classList.toggle('cible', l === a); });
      setTimeout(function () { window.location.href = a.href; }, Mouvement.reduit ? 0 : 260);
    }
    placer(actif, false);
    requestAnimationFrame(function () { curseur.classList.remove('sans-transition'); nav.classList.add('pret'); });
    window.addEventListener('resize', function () { placer(actif, false); });

    nav.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      depart = e.clientX; x0 = x; glisse = false;
      nav.setPointerCapture(e.pointerId);
      nav.classList.add('saisi');
    });
    nav.addEventListener('pointermove', function (e) {
      if (depart === null) return;
      var dx = e.clientX - depart;
      if (!glisse && Math.abs(dx) < 4) return;
      glisse = true;
      var min = liens[0].offsetLeft, max = liens[liens.length - 1].offsetLeft + liens[liens.length - 1].offsetWidth - curseur.offsetWidth;
      var nx = x0 + dx;
      // Au-delà des bords, le verre résiste au lieu de s'arrêter net
      if (nx < min) nx = min - Math.sqrt(min - nx) * 2;
      if (nx > max) nx = max + Math.sqrt(nx - max) * 2;
      curseur.classList.add('sans-transition');
      curseur.style.transform = 'translateX(' + nx + 'px)';
      x = nx;
    });
    function relacher(e) {
      if (depart === null) return;
      nav.classList.remove('saisi');
      depart = null;
      annulerClic = true; // le choix est fait ici ; le clic natif qui suit est ignoré
      if (glisse) { choisir(plusProche(x)); return; }
      var sous = document.elementFromPoint(e.clientX, e.clientY);
      var a = sous && sous.closest('.langues a');
      choisir(a && liens.indexOf(a) >= 0 ? a : actif);
    }
    nav.addEventListener('pointerup', relacher);
    nav.addEventListener('pointercancel', function () { if (depart !== null) { depart = null; nav.classList.remove('saisi'); placer(actif, true); } });
    nav.addEventListener('click', function (e) {
      // Clic à la souris déjà traité par pointerup ; un clic clavier (Entrée) garde le comportement normal
      if (annulerClic || e.detail > 0) { e.preventDefault(); annulerClic = false; }
    }, true);
  });

  // Pagination dans une zone rechargée par des filtres
  $(document).on('click', '.js-filtres ~ [id] .pagination a', function (e) {
    e.preventDefault();
    charger($(this).closest('[id]'), this.href);
  });
});
