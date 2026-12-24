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
    if (!window.matchMedia('(max-width: 760px)').matches) return; // ordinateur : géré par data-replier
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
  function charger($cible, adresse, discret) {
    var precedente = $cible.data('requete');
    if (precedente) precedente.abort();
    clearTimeout($cible.data('minuteurSquelette'));
    $cible.addClass('chargement').attr('aria-busy', 'true');
    if (!discret) $cible.data('minuteurSquelette', setTimeout(function () {
      if ($cible.data('avant') === undefined) $cible.data('avant', $cible.html());
      $cible.html(squelette($cible) + '<span class="sr-only" role="status">' + CHARGEMENT + '</span>');
    }, 150));
    var requete = $.get(adresse).done(function (html) {
      $cible.html(html);
      history.replaceState(null, '', adresse);
      if (!discret) Mouvement.rejouer($cible[0], 'apparition');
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

  // Photo de profil : envoyée dès qu'elle est choisie (sans JavaScript, un bouton « Envoyer » apparaît)
  $(document).on('change', '.js-envoi-auto', function () { if (this.files.length) this.form.submit(); });

  // Fichier trop lourd : signalé dès le choix, avant un envoi inutile (le serveur vérifie de toute façon)
  $(document).on('change', 'input[data-taille-max]', function () {
    var trop = this.files.length && this.files[0].size > Number(this.getAttribute('data-taille-max'));
    this.setCustomValidity(trop ? this.getAttribute('data-trop-lourd') : '');
    if (trop) this.reportValidity();
  });

  // Double clic sur un bouton d'envoi : un formulaire déjà parti ne repart pas (retour arrière : il est de nouveau utilisable)
  $(document).on('submit', 'form[method="post"]', function (e) {
    if ($(this).data('envoye')) { e.preventDefault(); return; }
    if (!e.isDefaultPrevented()) $(this).data('envoye', true);
  });
  window.addEventListener('pageshow', function () { $('form[method="post"]').removeData('envoye'); });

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

  /* Curseur de verre : une goutte translucide qu'on peut attraper et faire glisser (sélecteur de langue à
     l'horizontale, menu latéral à la verticale). Survol : elle grossit. Appui maintenu : elle suit la souris
     ou le doigt, avec une résistance aux bords. Relâchée : elle se pose sur l'entrée la plus proche, puis la
     page s'ouvre. Clavier : les liens fonctionnent normalement. */
  function curseurDeVerre(conteneur, curseur, vertical) {
    var liens = Array.prototype.slice.call(conteneur.querySelectorAll('a'));
    if (!curseur || !liens.length) return;
    var actif = liens.filter(function (a) { return a.hasAttribute('aria-current'); })[0] || null;
    var pos = 0, depart = null, pos0 = 0, glisse = false, annulerClic = false;
    var debut = function (a) { return vertical ? a.offsetTop : a.offsetLeft; };
    var taille = function (a) { return vertical ? a.offsetHeight : a.offsetWidth; };
    var deplacer = function (p) { pos = p; curseur.style.transform = (vertical ? 'translateY(' : 'translateX(') + p + 'px)'; };

    function placer(a, anime) {
      curseur.classList.toggle('sans-transition', !anime);
      curseur.style[vertical ? 'blockSize' : 'inlineSize'] = taille(a) + 'px';
      deplacer(debut(a));
    }
    function plusProche(p) {
      var centre = p + (vertical ? curseur.offsetHeight : curseur.offsetWidth) / 2;
      return liens.reduce(function (m, a) { return Math.abs(debut(a) + taille(a) / 2 - centre) < Math.abs(debut(m) + taille(m) / 2 - centre) ? a : m; });
    }
    function choisir(a) {
      placer(a, true);
      conteneur.classList.add('a-une-cible');
      if (a === actif) return;
      liens.forEach(function (l) { l.classList.toggle('cible', l === a); });
      setTimeout(function () { window.location.href = a.href; }, Mouvement.reduit ? 0 : 260);
    }
    // Sans entrée active (page hors menu), la goutte reste cachée jusqu'au premier choix
    if (actif) { placer(actif, false); conteneur.classList.add('a-une-cible'); }
    requestAnimationFrame(function () { curseur.classList.remove('sans-transition'); });
    window.addEventListener('resize', function () { if (actif) placer(actif, false); });
    // Menu fermé au chargement (téléphone) ou replié : mesures nulles ; on replace la goutte quand il réapparaît
    if ('ResizeObserver' in window) new ResizeObserver(function () { if (actif && depart === null) placer(actif, false); }).observe(conteneur);

    conteneur.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      depart = vertical ? e.clientY : e.clientX; pos0 = pos; glisse = false;
      if (!actif) { var a0 = e.target.closest('a'); if (a0) { placer(a0, false); pos0 = pos; conteneur.classList.add('a-une-cible'); } }
      conteneur.setPointerCapture(e.pointerId);
      conteneur.classList.add('saisi');
    });
    conteneur.addEventListener('pointermove', function (e) {
      if (depart === null) return;
      var d = (vertical ? e.clientY : e.clientX) - depart;
      if (!glisse && Math.abs(d) < 4) return;
      glisse = true;
      var dernier = liens[liens.length - 1];
      var min = debut(liens[0]), max = debut(dernier) + taille(dernier) - (vertical ? curseur.offsetHeight : curseur.offsetWidth);
      var p = pos0 + d;
      // Au-delà des bords, le verre résiste au lieu de s'arrêter net
      if (p < min) p = min - Math.sqrt(min - p) * 2;
      if (p > max) p = max + Math.sqrt(p - max) * 2;
      curseur.classList.add('sans-transition');
      deplacer(p);
    });
    conteneur.addEventListener('pointerup', function (e) {
      if (depart === null) return;
      conteneur.classList.remove('saisi');
      depart = null;
      annulerClic = true; // le choix est fait ici ; le clic natif qui suit est ignoré
      if (glisse) { choisir(plusProche(pos)); return; }
      var sous = document.elementFromPoint(e.clientX, e.clientY);
      var a = sous && sous.closest('a');
      if (a && liens.indexOf(a) >= 0) choisir(a); else if (actif) placer(actif, true);
    });
    conteneur.addEventListener('pointercancel', function () { if (depart !== null) { depart = null; conteneur.classList.remove('saisi'); if (actif) placer(actif, true); } });
    conteneur.addEventListener('click', function (e) {
      // Clic à la souris déjà traité par pointerup ; un clic clavier (Entrée) garde le comportement normal
      if (annulerClic || e.detail > 0) { e.preventDefault(); annulerClic = false; }
    }, true);
  }
  document.querySelectorAll('.langues').forEach(function (nav) { curseurDeVerre(nav, nav.querySelector('.langues-curseur'), false); });
  document.querySelectorAll('.sidebar > nav').forEach(function (nav) { curseurDeVerre(nav, nav.querySelector('.menu-curseur'), true); });

  /* Replier / déplier le menu latéral (bouton de la barre du haut). Sur ordinateur, le choix est mémorisé ;
     sur téléphone, le même bouton ouvre le menu par-dessus la page. */
  $('[data-replier]').on('click', function () {
    if (window.matchMedia('(max-width: 760px)').matches) return; // téléphone : géré par data-bascule
    var replie = document.documentElement.classList.toggle('menu-replie');
    try { localStorage.setItem('menu-replie', replie ? '1' : '0'); } catch (e) { /* navigation privée */ }
    $(this).attr('aria-expanded', !replie);
  });
  $('[data-replier]').attr('aria-expanded', !document.documentElement.classList.contains('menu-replie'));

  /* Cloche : le lien vers /notifications devient un bouton qui ouvre le panneau, rempli en Ajax à chaque ouverture.
     Sans réseau, le lien reprend son rôle. Échap ou un clic à côté referme ; le nombre suit le sondage de /maj. */
  var $cloche = $('.bouton-cloche'), $panneau = $('#panneau-notifications');
  function compterCloche(n) {
    if (!$cloche.length || typeof n !== 'number') return;
    var $compte = $cloche.find('.cloche-compte'), avant = Number($compte.text()) || 0;
    $compte.text(Math.min(n, 99)).prop('hidden', n === 0);
    $cloche.attr('aria-label', n ? $cloche.data('libelle-non-lues').replace(':n', n) : $cloche.data('libelle'));
    if (n > avant) Mouvement.rejouer($cloche.find('svg')[0], 'sonne');
  }
  function fermerCloche(rendreFocus) {
    if ($panneau.prop('hidden')) return;
    $panneau.prop('hidden', true);
    $cloche.attr('aria-expanded', 'false');
    if (rendreFocus) $cloche.trigger('focus');
  }
  $cloche.attr({ role: 'button', 'aria-expanded': 'false', 'aria-controls': 'panneau-notifications' });
  $cloche.on('click', function (e) {
    if (e.ctrlKey || e.metaKey || e.shiftKey) return; // ouvrir la page dans un autre onglet reste possible
    e.preventDefault();
    if (!$panneau.prop('hidden')) { fermerCloche(false); return; }
    var lien = this.href;
    $.ajax({ url: lien, cache: false }).done(function (html) {
      $panneau.html(html).prop('hidden', false);
      $cloche.attr('aria-expanded', 'true');
    }).fail(function () { window.location.href = lien; });
  });
  $cloche.on('keydown', function (e) { if (e.key === ' ') { e.preventDefault(); this.click(); } });
  $(document).on('click', function (e) { if (!$(e.target).closest('.cloche').length) fermerCloche(false); });
  $(document).on('keydown', function (e) { if (e.key === 'Escape') fermerCloche(true); });
  $(document).on('focusin', function (e) { if (!$(e.target).closest('.cloche').length) fermerCloche(false); });
  $panneau.on('click', '.js-tout-lire', function () {
    var $bouton = $(this);
    $.post($cloche[0].href + '/lues').done(function (r) {
      compterCloche(r.n);
      $panneau.find('.non-lue').removeClass('non-lue').find('.sr-only').remove();
      $bouton.remove();
      $cloche.trigger('focus');
    });
  });

  /* Mise à jour automatique. Deux sources :
     - une autre fenêtre du même navigateur vient d'enregistrer quelque chose (BroadcastChannel, instantané) ;
     - un autre utilisateur a modifié des données : empreinte demandée au serveur toutes les 30 s, onglet visible.
     Les listes filtrées se rechargent sur place ; ailleurs, un bandeau propose d'actualiser (un formulaire en
     cours de saisie n'est jamais écrasé). */
  var urlMaj = $('meta[name="url-maj"]').attr('content');
  if (urlMaj) {
    var canal = 'BroadcastChannel' in window ? new BroadcastChannel('tdw-maj') : null;
    var version = null, bandeau = null;
    var TEXTES = {
      fr: ['Des informations ont changé.', 'Actualiser'], en: ['Information has changed.', 'Refresh'], ar: ['تغيّرت بعض المعلومات.', 'تحديث']
    }[document.documentElement.lang] || ['Des informations ont changé.', 'Actualiser'];

    var proposer = function () {
      if (bandeau) return;
      bandeau = $('<div class="bandeau-maj" role="status"><span></span><button type="button" class="bouton bouton-plein bouton-petit"></button></div>');
      bandeau.find('span').text(TEXTES[0]); bandeau.find('button').text(TEXTES[1]).on('click', function () { location.reload(); });
      $('body').append(bandeau);
    };
    var actualiser = function () {
      var zones = $('.js-filtres').map(function () { return $($(this).data('cible'))[0]; });
      zones.each(function () { charger($(this), location.pathname + location.search, true); });
      // Sans liste rechargeable, ou avec des compteurs à côté de la liste : on propose d'actualiser la page
      if (!zones.length || $('.indicateur, .chiffre').length) proposer();
    };
    var verifier = function () {
      if (document.hidden) return;
      $.ajax({ url: urlMaj, headers: { 'X-Sondage': '1' }, dataType: 'json', cache: false }).done(function (r) {
        if (version !== null && r.v !== version) actualiser();
        version = r.v;
        compterCloche(r.n);
      }).fail(function (x) { if (x.status === 401) clearInterval(intervalle); });
    };
    var intervalle = setInterval(verifier, 30000);
    verifier();
    document.addEventListener('visibilitychange', function () { if (!document.hidden) verifier(); });
    if (canal) {
      canal.onmessage = function () { actualiser(); version = null; verifier(); };
      // Cette page fait suite à un enregistrement réussi : on prévient les autres fenêtres
      if ($('.alerte-succes').length) canal.postMessage('maj');
    }
  }

  /* Fenêtres de détail des statistiques (<dialog>) : clic sur l'indicateur ou la carte, ou bouton « Agrandir ».
     Fermeture : bouton ✕, Échap (natif) ou clic sur le fond flouté. */
  $(document).on('click', '[data-focus]', function (e) {
    if ($(e.target).closest('a, select, input, label, .js-auto').length) return; // les commandes de la carte gardent leur rôle
    var d = document.getElementById($(this).data('focus'));
    if (!d || d.open || !d.showModal) return;
    e.stopPropagation();
    d.showModal();
  });
  $(document).on('click', 'dialog.focus', function (e) {
    if ($(e.target).is('dialog.focus') || $(e.target).closest('[data-fermer]').length) this.close();
  });

  // Pagination dans une zone rechargée par des filtres
  $(document).on('click', '.js-filtres ~ [id] .pagination a', function (e) {
    e.preventDefault();
    charger($(this).closest('[id]'), this.href);
  });
});
