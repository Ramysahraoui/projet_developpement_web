// Carte mondiale des collaborations (§7) : Leaflet + contours Natural Earth, données en Ajax.
$(function () {
  var $racine = $('.carte-mondiale');
  if (!$racine.length) return;
  var T = $racine.data('textes');
  // Le contenu du panneau change : léger fondu pour signaler la mise à jour
  var panneau = function (h) { $('#panneau-contenu').html(h); Mouvement.rejouer(document.getElementById('panneau-contenu'), 'apparition'); };
  var echap = function (s) { return $('<span>').text(s == null ? '' : s).html(); };

  // Emprise de chaque continent : [[sud, ouest], [nord, est]]
  var EMPRISES = {
    'Monde': [[-50, -150], [70, 160]], 'Afrique': [[-36, -20], [38, 52]], 'Europe': [[34, -12], [71, 35]],
    'Amériques': [[-56, -130], [72, -30]], 'Asie': [[-10, 25], [60, 150]], 'Océanie': [[-48, 110], [5, 180]]
  };

  var carte = L.map('carte', { worldCopyJump: true, minZoom: 2 }).fitBounds(EMPRISES['Monde']);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 12, attribution: '&copy; OpenStreetMap'
  }).addTo(carte);

  var niveau = function (n) { return n >= 4 ? 3 : n >= 2 ? 2 : 1; };
  var COULEURS = { 1: '#CFE3D8', 2: '#2E9E6B', 3: '#0B5D3B' };

  $.when($.getJSON($racine.data('donnees')), $.getJSON($racine.data('pays'))).done(function (r1, r2) {
    var donnees = r1[0], contours = r2[0];
    var pays = {};
    donnees.pays.forEach(function (p) { p.partenairesListe = []; pays[p.code] = p; });
    donnees.partenaires.forEach(function (pa) { if (pays[pa.pays_code]) pays[pa.pays_code].partenairesListe.push(pa); });

    // Pays accueillant des partenaires, colorés selon le nombre de projets communs
    var couche = L.geoJSON(contours, {
      filter: function (f) { return pays[f.properties.code] || f.properties.code === 'DZ'; },
      style: function (f) {
        var p = pays[f.properties.code];
        if (!p) return { color: '#8A6416', weight: 1.5, fillColor: '#D9A441', fillOpacity: 0.35 }; // l'Algérie
        return { color: '#094A2F', weight: 1, fillColor: COULEURS[niveau(+p.projets)], fillOpacity: 0.55 };
      },
      onEachFeature: function (f, couche) {
        var p = pays[f.properties.code];
        if (!p) return;
        couche.bindTooltip(echap(p.nom) + ' · ' + p.partenaires + ' ' + T.partenaires + ' · ' + p.projets + ' ' + T.projets, { sticky: true });
        couche.on('click', function () { ouvrirPays(p); });
      }
    }).addTo(carte);

    // Un marqueur par partenaire
    donnees.partenaires.forEach(function (pa) {
      L.circleMarker([pa.latitude, pa.longitude], {
        radius: 5 + Math.min(pa.projets.length, 6), color: '#fff', weight: 1.5, fillColor: '#C8372D', fillOpacity: 0.9
      }).addTo(carte).bindTooltip(echap(pa.nom)).on('click', function () {
        $('#panneau-titre').text(pa.nom);
        panneau(htmlPartenaire(pa, true));
      });
    });

    function htmlPartenaire(pa, avecPays) {
      var etabs = $.unique(pa.projets.map(function (p) { return p.etablissement; }));
      var h = '<div class="bloc-partenaire"><a href="' + $racine.data('fiche-partenaire') + pa.id + '"><strong>' + echap(pa.nom) + '</strong></a>'
        + '<small>' + echap(pa.ville) + (avecPays && pays[pa.pays_code] ? ', ' + echap(pays[pa.pays_code].nom) : '') + '</small>';
      if (etabs.length) h += '<small>' + echap(T.etablissements) + ' : ' + echap(etabs.join(', ')) + '</small>';
      h += '<ul class="projets-carte">' + pa.projets.map(function (p) {
        return '<li><a href="' + $racine.data('fiche-projet') + p.id + '">' + echap(p.titre) + '</a> <span class="badge badge-' + p.statut + '">' + echap(T.statuts[p.statut]) + '</span></li>';
      }).join('') + '</ul></div>';
      return h;
    }

    // Centré sur le pays lui-même (les contours incluent parfois des territoires d'outre-mer)
    function ouvrirPays(p) {
      carte.setView([p.latitude, p.longitude], 4);
      $('#panneau-titre').text(p.nom);
      panneau('<p class="discret">' + p.partenaires + ' ' + echap(T.partenaires) + ' · ' + p.projets + ' ' + echap(T.projets) + '</p>'
        + p.partenairesListe.map(function (pa) { return htmlPartenaire(pa, false); }).join(''));
    }

    // Navigation continent → pays
    function ouvrirContinent(nom) {
      carte.fitBounds(EMPRISES[nom]);
      var liste = Object.keys(pays).map(function (c) { return pays[c]; })
        .filter(function (p) { return nom === 'Monde' || p.continent === nom; })
        .sort(function (a, b) { return b.projets - a.projets; });
      $('#panneau-titre').text(nom === 'Monde' ? T.paysPartenaires : T.paysPartenaires + ' · ' + $('[data-continent="' + nom + '"]').text());
      panneau(liste.length ? '<ul class="liste-pays">' + liste.map(function (p) {
        return '<li><button type="button" data-pays="' + p.code + '"><span>' + echap(p.nom) + '</span><small>' + p.partenaires + ' · ' + p.projets + '</small></button></li>';
      }).join('') + '</ul>' : '<p class="vide">' + echap(T.aucun) + '</p>');
    }

    $racine.on('click', '[data-continent]', function () {
      $('[data-continent]').removeClass('actif');
      ouvrirContinent($(this).addClass('actif').data('continent'));
    });
    $racine.on('click', '[data-pays]', function () {
      ouvrirPays(pays[$(this).data('pays')]);
    });
    ouvrirContinent('Monde');
  });
});
