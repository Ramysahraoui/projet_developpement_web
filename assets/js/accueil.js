/* Accueil : scènes pilotées par le défilement et carte animée des coopérations.
   Aucune bibliothèque : requestAnimationFrame, IntersectionObserver et un <canvas>. */
(function () {
  var reduit = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var borne = function (v) { return v < 0 ? 0 : v > 1 ? 1 : v; };
  var adoucir = function (t) { return 1 - Math.pow(1 - t, 3); };

  /* Cartes qui arrivent une à une (appels, réponses) */
  var cascades = document.querySelectorAll('.appels, .reponses');
  if (reduit || !('IntersectionObserver' in window)) {
    cascades.forEach(function (c) { c.classList.add('en-vue'); });
  } else {
    var io = new IntersectionObserver(function (entrees) {
      entrees.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('en-vue'); io.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -15% 0px' });
    cascades.forEach(function (c) { io.observe(c); });
  }

  /* Scènes liées au défilement */
  var hero = document.querySelector('.hero-texte'), defiler = document.querySelector('.hero-defiler');
  var chiffres = document.querySelector('[data-scene="chiffres"]'), parcours = document.querySelector('.parcours');
  var compte = false;

  function lancerChiffres() {
    if (compte || !chiffres) return;
    compte = true;
    chiffres.querySelectorAll('.chiffre').forEach(function (d) { if (window.Mouvement && !reduit) Mouvement.compter(d); });
    var b = chiffres.querySelector('.barres'); if (b) b.classList.add('en-vue');
  }

  /* Courbe en S : démarre doucement, accélère, ralentit à l'arrivée (ease-in-out). */
  var lisse = function (t) { t = borne(t); return t * t * (3 - 2 * t); };
  /* Valeurs affichées : elles rejoignent la cible du défilement avec inertie, si bien qu'un coup de molette
     ne fait jamais « sauter » l'entonnoir : il glisse. */
  var cible = { entree: 0, sortie: 0 }, actuel = { entree: 0, sortie: 0 }, dernier = 0, enCours = false;

  function cibles() {
    var vh = window.innerHeight;
    if (hero) {
      var s = borne(window.scrollY / (vh * 0.55)).toFixed(3);
      hero.style.setProperty('--sortie', s); if (defiler) defiler.style.setProperty('--sortie', s);
    }
    if (chiffres) {
      // t : 0 quand la scène apparaît en bas de l'écran, 1 à la fin de la partie fixe.
      // Entrée sur 35 % du parcours (plus d'un écran de défilement), pause, puis sortie lente sur 40 %.
      var r = chiffres.getBoundingClientRect();
      var t = borne((vh - r.top) / r.height);
      cible.entree = lisse((t - 0.05) / 0.35);
      cible.sortie = lisse((t - 0.55) / 0.4);
    }
    if (parcours) {
      var rp = parcours.getBoundingClientRect();
      parcours.style.setProperty('--p', borne((vh * 0.85 - rp.top) / (vh * 0.6)).toFixed(3));
    }
    if (!enCours) { enCours = true; dernier = performance.now(); requestAnimationFrame(suivre); }
  }

  function suivre(maintenant) {
    var k = 1 - Math.exp(-(maintenant - dernier) / 140); // ~140 ms pour rattraper l'essentiel de l'écart
    dernier = maintenant;
    actuel.entree += (cible.entree - actuel.entree) * k;
    actuel.sortie += (cible.sortie - actuel.sortie) * k;
    if (chiffres) {
      chiffres.style.setProperty('--entree', actuel.entree.toFixed(4));
      chiffres.style.setProperty('--sortie', actuel.sortie.toFixed(4));
      if (actuel.entree > 0.6) lancerChiffres();
    }
    if (Math.abs(cible.entree - actuel.entree) + Math.abs(cible.sortie - actuel.sortie) > 0.0005) requestAnimationFrame(suivre);
    else enCours = false;
  }

  if (reduit) { lancerChiffres(); }
  else {
    window.addEventListener('scroll', cibles, { passive: true });
    window.addEventListener('resize', cibles);
    cibles();
  }

  /* Carte des coopérations : pays en points, l'Algérie reliée à ses pays partenaires */
  var toile = document.getElementById('carte-cooperations');
  if (!toile || !toile.getContext) return;
  var donnees = JSON.parse(document.getElementById('donnees-cooperations').textContent);
  var partenaires = {}; donnees.pays.forEach(function (p) { partenaires[p.code] = true; });
  var ctx = toile.getContext('2d'), points = null, arcs = [], debut = 0, visible = true, geo = null;
  var COULEURS = { autre: '#CFE0D6', partenaire: '#86BFA2', dz: '#0B5D3B', arc: 'rgba(11, 93, 59, 0.85)' };

  function projeter(l, h) {
    // Équirectangulaire centrée sur la Méditerranée. Grand écran : à droite, le texte occupe la gauche.
    // Écran étroit : en bas, sous le texte.
    var large = l / h > 1.1, lon0 = 8, lat0 = 40, largeurDeg = large ? 48 : 34;
    var k = (large ? l * 0.62 : l) / largeurDeg, kx = k * Math.cos(lat0 * Math.PI / 180) * 1.3;
    var cx = large ? l * 0.68 : l * 0.5, cy = large ? h * 0.5 : h * 0.74;
    if (document.documentElement.dir === 'rtl' && large) cx = l * 0.36;
    return function (lon, lat) { return [cx + (lon - lon0) * kx, cy - (lat - lat0) * k]; };
  }

  function tracerPolygones(c, f, proj) {
    var g = f.geometry, polys = g.type === 'Polygon' ? [g.coordinates] : g.coordinates;
    c.beginPath();
    polys.forEach(function (poly) { poly.forEach(function (anneau) {
      anneau.forEach(function (pt, i) { var p = proj(pt[0], pt[1]); i ? c.lineTo(p[0], p[1]) : c.moveTo(p[0], p[1]); });
      c.closePath();
    }); });
    c.fill();
  }

  function preparer() {
    var dpr = Math.min(window.devicePixelRatio || 1, 2), l = toile.clientWidth, h = toile.clientHeight;
    if (!l || !h) return;
    toile.width = l * dpr; toile.height = h * dpr;
    var proj = projeter(l, h);
    // Masque : chaque pays peint d'une couleur de code, puis échantillonné en grille de points
    var m = document.createElement('canvas'); m.width = l; m.height = h;
    var mc = m.getContext('2d', { willReadFrequently: true });
    geo.features.forEach(function (f) {
      var code = f.properties.code;
      mc.fillStyle = code === 'DZ' ? 'rgb(3,0,0)' : partenaires[code] ? 'rgb(2,0,0)' : 'rgb(1,0,0)';
      tracerPolygones(mc, f, proj);
    });
    var px = mc.getImageData(0, 0, l, h).data, pas = l < 700 ? 7 : 9;
    points = document.createElement('canvas'); points.width = l * dpr; points.height = h * dpr;
    var pc = points.getContext('2d'); pc.scale(dpr, dpr);
    for (var y = pas / 2; y < h; y += pas) for (var x = pas / 2; x < l; x += pas) {
      var v = px[(Math.floor(y) * l + Math.floor(x)) * 4];
      if (!v) continue;
      pc.fillStyle = v === 3 ? COULEURS.dz : v === 2 ? COULEURS.partenaire : COULEURS.autre;
      pc.beginPath(); pc.arc(x, y, v === 1 ? 1.6 : 2, 0, 6.2832); pc.fill();
    }
    // Arcs : de l'Algérie vers chaque pays partenaire, levés au-dessus de la ligne droite
    var a = proj(donnees.dz.lng, donnees.dz.lat);
    arcs = donnees.pays.map(function (p, i) {
      var b = proj(+p.lng, +p.lat), dx = b[0] - a[0], dy = b[1] - a[1], d = Math.sqrt(dx * dx + dy * dy) || 1;
      var lev = Math.min(d * 0.28, 160);
      return { a: a, b: b, c: [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2 - lev], retard: i * 260 };
    });
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function point(arc, t) {
    var u = 1 - t;
    return [u * u * arc.a[0] + 2 * u * t * arc.c[0] + t * t * arc.b[0], u * u * arc.a[1] + 2 * u * t * arc.c[1] + t * t * arc.b[1]];
  }

  function dessiner(maintenant) {
    if (!points) return;
    var l = toile.clientWidth, h = toile.clientHeight, ecoule = maintenant - debut;
    ctx.clearRect(0, 0, l, h);
    ctx.drawImage(points, 0, 0, l, h);
    ctx.lineCap = 'round'; ctx.lineWidth = 1.6; ctx.strokeStyle = COULEURS.arc;
    arcs.forEach(function (arc) {
      var t = reduit ? 1 : adoucir(borne((ecoule - arc.retard) / 1400));
      if (t <= 0) return;
      ctx.beginPath(); ctx.moveTo(arc.a[0], arc.a[1]);
      for (var i = 1; i <= 40; i++) { var p = point(arc, t * i / 40); ctx.lineTo(p[0], p[1]); }
      ctx.stroke();
      if (t === 1) {
        ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(arc.b[0], arc.b[1], 5, 0, 6.2832); ctx.fill();
        ctx.fillStyle = COULEURS.dz; ctx.beginPath(); ctx.arc(arc.b[0], arc.b[1], 3, 0, 6.2832); ctx.fill();
        // Une impulsion parcourt chaque lien, lentement, une fois le tracé terminé
        if (!reduit) {
          var cycle = ((ecoule - arc.retard - 1400) % 4200) / 4200;
          if (cycle > 0 && cycle < 0.6) { var q = point(arc, cycle / 0.6); ctx.beginPath(); ctx.arc(q[0], q[1], 2.4, 0, 6.2832); ctx.fill(); }
        }
      }
    });
    var o = arcs.length ? arcs[0].a : null;
    if (o) { ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(o[0], o[1], 7, 0, 6.2832); ctx.fill();
      ctx.fillStyle = COULEURS.dz; ctx.beginPath(); ctx.arc(o[0], o[1], 4.5, 0, 6.2832); ctx.fill(); }
  }

  var tourne = false;
  function boucle(t) {
    if (!visible || document.hidden) { tourne = false; return; }
    dessiner(t);
    if (reduit) tourne = false; else requestAnimationFrame(boucle);
  }
  function lancer() { if (!tourne) { tourne = true; requestAnimationFrame(boucle); } }

  fetch(toile.getAttribute('data-geo')).then(function (r) { return r.json(); }).then(function (g) {
    geo = g; preparer(); debut = performance.now(); lancer();
    var minuteur;
    window.addEventListener('resize', function () { clearTimeout(minuteur); minuteur = setTimeout(function () { preparer(); lancer(); }, 200); });
    // La carte ne s'anime que lorsqu'elle est à l'écran
    if ('IntersectionObserver' in window) new IntersectionObserver(function (e) {
      visible = e[0].isIntersecting; if (visible) lancer();
    }).observe(toile);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) lancer(); });
  }).catch(function () { /* sans données cartographiques, le fond reste blanc */ });
})();
