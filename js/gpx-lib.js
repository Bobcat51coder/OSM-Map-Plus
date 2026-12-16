/**
 * OSM Map Plus — bibliothèque GPX partagée (page Carte GPX et superposition sur la carte générale).
 * Expose window.OSMGPXLib : parse, stats, drawInto, fmt, el.
 */
(function () {
  'use strict';
  var PALETTE = ['#d32f2f', '#1565c0', '#2e7d32', '#ef6c00', '#6a1b9a', '#00838f'];
  if (!document.getElementById('osmgpx-lib-css')) {
    var st = document.createElement('style'); st.id = 'osmgpx-lib-css';
    st.textContent = '.gpx-pin{width:14px;height:14px;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.5)}'
      + '.gpx-pin.start{background:#2e7d32}.gpx-pin.end{background:#c62828}.gpx-pin.wpt{background:#f9a825}'
      + '.osmgpx-a #osm-btn-album,.osmgpx-b #osm-btn-album{display:none!important}'
      + '.gpx-pop img{display:block;max-width:160px;max-height:130px;border-radius:3px;margin-bottom:4px}.gpx-pop small{color:#666}';
    document.head.appendChild(st);
  }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function fmt(n, d) { return n.toLocaleString('fr-FR', { maximumFractionDigits: d, minimumFractionDigits: d }); }

  function childText(n, name) {
    for (var i = 0; i < n.children.length; i++) if (n.children[i].localName === name) return n.children[i].textContent.trim();
    return '';
  }
  function pt(n) {
    var la = parseFloat(n.getAttribute('lat')), lo = parseFloat(n.getAttribute('lon'));
    if (!isFinite(la) || !isFinite(lo) || Math.abs(la) > 90 || Math.abs(lo) > 180) return null;
    var e = parseFloat(childText(n, 'ele'));
    return [la, lo, isFinite(e) ? e : NaN];
  }
  function parse(text) {
    var doc = new DOMParser().parseFromString(text, 'application/xml');
    if (doc.getElementsByTagName('parsererror').length) throw new Error('GPX illisible');
    var ns = function (root, name) { return root.getElementsByTagNameNS('*', name); };
    var out = { lines: [], wpts: [] }, i, j, k, segs, pts, p;
    var cor = ns(doc, 'corridor'); if (cor.length && parseFloat(cor[0].textContent) >= 50) out.corridor = parseFloat(cor[0].textContent);   // distance au tracé (m) définie à la création
    var trks = ns(doc, 'trk');
    for (i = 0; i < trks.length; i++) {
      segs = ns(trks[i], 'trkseg');
      for (j = 0; j < segs.length; j++) {
        pts = ns(segs[j], 'trkpt'); var line = [];
        for (k = 0; k < pts.length; k++) { p = pt(pts[k]); if (p) line.push(p); }
        if (line.length) out.lines.push({ name: childText(trks[i], 'name'), pts: line });
      }
    }
    var rtes = ns(doc, 'rte');
    for (i = 0; i < rtes.length; i++) {
      pts = ns(rtes[i], 'rtept'); var rl = [];
      for (k = 0; k < pts.length; k++) { p = pt(pts[k]); if (p) rl.push(p); }
      if (rl.length) out.lines.push({ name: childText(rtes[i], 'name'), pts: rl, route: true });
    }
    var w = ns(doc, 'wpt');
    for (i = 0; i < w.length; i++) {
      p = pt(w[i]);
      var rd = w[i].getElementsByTagNameNS('*', 'radius'), rr = rd.length ? parseFloat(rd[0].textContent) : NaN;   // rayon d'étape (m), écrit par l'outil Itinéraire
      if (p) out.wpts.push({ lat: p[0], lon: p[1], ele: p[2], name: childText(w[i], 'name'), desc: childText(w[i], 'desc') || childText(w[i], 'cmt'), r: (isFinite(rr) && rr > 0) ? rr : 0, note: (function () { var nn = w[i].getElementsByTagNameNS('*', 'note'); return nn.length ? nn[0].textContent.trim() : ''; })() });
    }
    return out;
  }
  function hav(a, b) {
    var R = 6371000, r = Math.PI / 180, dLa = (b[0] - a[0]) * r, dLo = (b[1] - a[1]) * r;
    var x = Math.sin(dLa / 2) * Math.sin(dLa / 2) + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin(dLo / 2) * Math.sin(dLo / 2);
    return 2 * R * Math.asin(Math.min(1, Math.sqrt(x)));
  }
  function stats(g) {
    var dist = 0, asc = 0, ref = null, i, j, l, d;
    for (i = 0; i < g.lines.length; i++) {
      l = g.lines[i].pts; ref = null;
      for (j = 0; j < l.length; j++) {
        if (j) dist += hav(l[j - 1], l[j]);
        if (isFinite(l[j][2])) {
          if (ref === null) ref = l[j][2];
          else { d = l[j][2] - ref; if (d >= 3) { asc += d; ref = l[j][2]; } else if (d <= -3) { ref = l[j][2]; } }
        }
      }
    }
    return { dist: dist, asc: asc };
  }

  // ── Affichage ───────────────────────────────────────────────────────────
  function pin(cls) { return L.divIcon({ className: '', html: '<div class="gpx-pin ' + cls + '"></div>', iconSize: [14, 14], iconAnchor: [7, 7], popupAnchor: [0, -8] }); }

  // Dessine le GPX dans le groupe `group` (vidé au préalable) ; renvoie les limites (LatLngBounds)
  // Les cercles (étapes) sont dessinés sur un canevas dans leur propre calque : avec les fonds vectoriels (OpenFreeMap, satellite + noms)
  // les grands cercles SVG disparaissaient après un zoom.
  function circleRenderer(map) {
    if (!map._osmgpxCR) {
      if (!map.getPane('osmgpxCircles')) { map.createPane('osmgpxCircles'); map.getPane('osmgpxCircles').style.zIndex = 450; map.getPane('osmgpxCircles').style.pointerEvents = 'none'; }
      map._osmgpxCR = L.canvas({ pane: 'osmgpxCircles', padding: 0.5 });
    }
    return map._osmgpxCR;
  }
  function drawInto(group, g, map) {
    var drawGroup = group;
    drawGroup.clearLayers();
    var i, first = null, last = null;
    g.lines.forEach(function (ln, idx) {
      var ll = ln.pts.map(function (p) { return [p[0], p[1]]; });
      var pl = L.polyline(ll, { color: PALETTE[idx % PALETTE.length], weight: 4, opacity: 0.9, dashArray: ln.route ? '8 6' : null });
      if (ln.name) pl.bindTooltip(ln.name, { sticky: true });
      drawGroup.addLayer(pl);
      if (!first) first = ll[0];
      last = ll[ll.length - 1];
    });
    if (first) L.marker(first, { icon: pin('start'), title: 'Départ', keyboard: false }).bindTooltip('Départ').addTo(drawGroup);
    if (last && (g.lines.length > 1 || g.lines[0].pts.length > 1)) L.marker(last, { icon: pin('end'), title: 'Arrivée', keyboard: false }).bindTooltip('Arrivée').addTo(drawGroup);
    g.wpts.forEach(function (w) {
      var m = L.marker([w.lat, w.lon], { icon: pin('wpt'), title: w.name || '' });
      var box = el('div', 'gpx-pop');
      box.appendChild(el('strong', '', w.name || 'Point de passage'));
      if (w.desc) { box.appendChild(el('br')); box.appendChild(el('span', '', w.desc)); }
      if (w.note) { var nb = el('div', 'gpx-note', w.note); nb.style.cssText = 'margin-top:6px;white-space:pre-wrap;max-width:260px;'; box.appendChild(nb); }
      if (isFinite(w.ele)) { box.appendChild(el('br')); box.appendChild(el('small', '', 'Altitude : ' + fmt(w.ele, 0) + ' m')); }
      m.bindPopup(box);
      drawGroup.addLayer(m);
      if (w.r > 0) drawGroup.addLayer(L.circle([w.lat, w.lon], { renderer: circleRenderer(map), radius: w.r, color: '#ef6c00', weight: 1.5, dashArray: '5 5', fillColor: '#ffb74d', fillOpacity: 0.08, interactive: false }));   // zone de l'étape
    });
    // Petites flèches dans le sens du parcours (du premier au dernier point du fichier)
    if (map) {
      var arrowLayer = L.featureGroup();   // featureGroup : getBounds() du groupe parent reste valide
      var refresh = arrows(map, arrowLayer, function () {
        return g.lines.map(function (ln, idx) { return { pts: ln.pts, color: PALETTE[idx % PALETTE.length] }; });
      });
      group.addLayer(arrowLayer);
      if (group._osmArrowH) map.off('zoomend', group._osmArrowH);
      group._osmArrowH = function () { if (group.hasLayer(arrowLayer)) refresh(); else map.off('zoomend', group._osmArrowH); };
      map.on('zoomend', group._osmArrowH);
      refresh();
    }
    return drawGroup.getBounds();
  }

  // Pose des flèches tous les ~90 px le long des lignes {pts:[[lat,lon],...], color} ; renvoie la fonction de rafraîchissement (à rappeler au zoom)
  function arrows(map, layer, getLines) {
    var STEP = 90, MAXN = 500;
    return function refresh() {
      layer.clearLayers();
      var z = map.getZoom(), lines = getLines() || [], total = 0, i, j;
      var proj = lines.map(function (ln) {
        var P = ln.pts.map(function (p) { return map.project(L.latLng(p[0], p[1]), z); });
        for (j = 1; j < P.length; j++) total += P[j].distanceTo(P[j - 1]);
        return { P: P, color: ln.color };
      });
      var step = Math.max(STEP, total / MAXN);
      proj.forEach(function (ln) {
        var P = ln.P, acc = 0, next = step / 2;
        for (i = 1; i < P.length; i++) {
          var a = P[i - 1], b = P[i], dx = b.x - a.x, dy = b.y - a.y, len = Math.sqrt(dx * dx + dy * dy);
          if (len < 0.5) continue;
          while (acc + len >= next) {
            var t = (next - acc) / len, pos = L.point(a.x + dx * t, a.y + dy * t);
            var deg = Math.atan2(dy, dx) * 180 / Math.PI;
            L.marker(map.unproject(pos, z), { interactive: false, keyboard: false, icon: L.divIcon({ className: 'osmgpx-arrow', iconSize: [18, 18], iconAnchor: [9, 9],
              html: '<svg width="18" height="18" viewBox="0 0 14 14" style="transform:rotate(' + deg.toFixed(1) + 'deg);display:block"><path d="M2 2 L12 7 L2 12 L5 7 Z" fill="#fff" stroke="' + ln.color + '" stroke-width="1.3" stroke-linejoin="round"/></svg>' }) }).addTo(layer);
            next += step;
          }
          acc += len;
        }
      });
    };
  }


  // ── Étapes définies à la création (points de passage « Étape n » avec un rayon) ──
  function stagesOf(g) { return (g && g.wpts ? g.wpts : []).filter(function (w) { return w.r > 0; }); }
  function dist2(la1, lo1, la2, lo2) { var r = Math.PI / 180, x = Math.sin((la2 - la1) * r / 2), y = Math.sin((lo2 - lo1) * r / 2); return 12742017.6 * Math.asin(Math.sqrt(x * x + Math.cos(la1 * r) * Math.cos(la2 * r) * y * y)); }
  // Répartit des photos [[id, lat, lng, …]] dans les étapes : chaque photo va à l'étape la plus proche dont elle est dans le rayon.
  // Renvoie [{ name, lat, lng, r, photos: [[id,lat,lng,…]…] }] (étapes vides omises), photos triées par distance au centre de l'étape.
  function assignStages(g, photos, keepEmpty) {
    var st = stagesOf(g).map(function (w, i) { return { name: w.name || ('Étape ' + (i + 1)), lat: w.lat, lng: w.lon, r: w.r, note: w.note || '', photos: [] }; });
    photos.forEach(function (p) {
      var best = -1, bd = Infinity;
      st.forEach(function (s, i) { var d = dist2(s.lat, s.lng, p[1], p[2]); if (d <= s.r && d < bd) { bd = d; best = i; } });
      if (best >= 0) { p = p.slice(); p.push(bd); st[best].photos.push(p); }
    });
    st.forEach(function (s) { s.photos.sort(function (a, b) { return a[a.length - 1] - b[b.length - 1]; }); });
    return keepEmpty ? st : st.filter(function (s) { return s.photos.length; });
  }
  window.OSMGPXLib = { circleRenderer: circleRenderer, stagesOf: stagesOf, assignStages: assignStages, parse: parse, stats: stats, drawInto: drawInto, arrows: arrows, fmt: fmt, el: el };
})();
