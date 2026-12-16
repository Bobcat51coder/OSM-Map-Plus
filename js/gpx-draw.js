/**
 * OSM Map Plus — carte générale (administrateurs) : tracer un itinéraire à la main et l'enregistrer en GPX.
 * Clic sur la carte : ajoute un point · glisser un point : le déplace · clic droit sur un point : le supprime.
 * Le routage optionnel (à pied, vélo, voiture) utilise le service public routing.openstreetmap.de.
 */
(function () {
  'use strict';
  if (!window.OSMMap || !OSMMap.onReady || !window.OSM_GPX_SAVE_URL) return;

  var ROUTERS = { foot: 'routed-foot', bike: 'routed-bike', car: 'routed-car' };

  OSMMap.onReady(function (map) {
    var atStart = false, active = false, verts = [], legs = [], markers = [], legVer = [], mode = 'straight', notes = [], editId = '', editTitle = '';
    var line = L.polyline([], { color: '#d81b60', weight: 4, opacity: 0.9 }).addTo(map);
    var arrowLayer = L.layerGroup().addTo(map), G = window.OSMGPXLib, arrowRefresh = null;
    if (G && G.arrows) {
      arrowRefresh = G.arrows(map, arrowLayer, function () { var c = coords(); return c.length > 1 ? [{ pts: c, color: '#d81b60' }] : []; });
      map.on('zoomend', function () { arrowRefresh(); });
    }
    var $ = function (id) { return document.getElementById(id); };
    function el(tag, attrs, text) { var e = document.createElement(tag); if (attrs) Object.keys(attrs).forEach(function (k) { e.setAttribute(k, attrs[k]); }); if (text != null) e.textContent = text; return e; }

    // ── Interface ──────────────────────────────────────────────────────────
    var st = el('style'); st.textContent =
      '#osm-draw-bar{display:none;flex-wrap:wrap;align-items:center;gap:8px 12px;padding:8px 12px;background:#fff8e1;border-bottom:1px solid #e0cf8f;font-size:13px}'
      + '#osm-draw-bar.on{display:flex}#osm-draw-bar select,#osm-draw-bar input[type=text]{padding:5px 8px;border:1px solid #ccc;border-radius:4px}'
      + '#osm-draw-bar button{padding:5px 10px;border:1px solid #ccc;border-radius:4px;background:#fff;cursor:pointer}'
      + '#osm-draw-bar button.paused{background:#ffb300;border-color:#ff8f00;font-weight:600}#osm-map.osm-paused{cursor:grab}#osm-draw-bar button.primary{background:#d81b60;border-color:#d81b60;color:#fff;font-weight:600}'
      + '#osm-draw-bar .hint{color:#7a6a1f;flex-basis:100%}#osm-draw-info{color:#444}#osm-draw-info.ko{color:#c62828}#osm-draw-info.ok{color:#2e7d32}'
      + '.osm-dvi{display:flex;align-items:center;justify-content:center;cursor:move!important}.osm-dvmenu .leaflet-popup-content{margin:8px 10px}.osm-dvmenu button{padding:5px 10px;margin:2px;cursor:pointer}'
      + '.osm-dv{width:14px;height:14px;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.55);background:#d81b60}'
      + '.osm-dv.s{background:#2e7d32}.osm-dv.e{background:#c62828}#osm-map.osm-drawing{cursor:crosshair}#osm-map .osm-dvmenu,#osm-map .osm-dvmenu *{cursor:pointer!important;pointer-events:auto!important}'
      // En mode tracé, photos et groupes de photos laissent passer les clics : on peut pointer au milieu d'un cercle, la carte reste déplaçable / zoomable
      + '#osm-map.osm-drawing .leaflet-interactive:not(.osm-dvi){pointer-events:none!important}#osm-map.osm-drawing .leaflet-interactive:not(.osm-dvi) *{pointer-events:none!important}';
    st.textContent += '.osm-hid{display:none!important}body.osmgpx-b .osm-gpx-group{display:none!important}#osm-draw-modes button[aria-pressed="true"]{background:#fff;border:2px solid #333;font-weight:700;text-decoration:underline}';
    document.head.appendChild(st);

    var bar = el('div', { id: 'osm-draw-bar' });
    bar.innerHTML = '<strong>&#9999;&#65039; Itinéraire</strong>'
      + '<span id="osm-draw-modes" style="display:inline-flex;gap:6px;"><button type="button" data-m="create">&#10133; Créer</button><button type="button" data-m="dup">&#128209; Dupliquer</button><button type="button" data-m="mod">&#9998; Modifier</button></span>'
      + '<span id="osm-draw-exw" style="display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap;padding:2px 8px;border:1px dashed #c9b458;border-radius:6px;"><label>Itinéraire existant <select id="osm-draw-ex"></select></label>'
      + '<button type="button" id="osm-draw-open" title="Charger l\'itinéraire pour le modifier, puis le mettre à jour">&#9998; Modifier</button>'
      + '<button type="button" id="osm-draw-dup" title="Crée une copie de l\'itinéraire et la charge : vous modifiez la copie sans perdre l\'original">&#128209; Dupliquer</button></span>'
      + '<label>Tracé <select id="osm-draw-mode"><option value="straight">en lignes droites</option><option value="foot">à pied (suit les chemins)</option><option value="bike">à vélo (suit les routes)</option><option value="car">en voiture (suit les routes)</option></select></label>'
      + '<button type="button" id="osm-draw-pause" title="Mettre le tracé en pause pour déplacer / zoomer la carte, puis reprendre">&#9208; Pause (déplacer la carte)</button>'
      + '<label title="Chaque point posé est une étape : rayon de la zone qui regroupera ses photos">Rayon d\'étape <select id="osm-draw-rad"><option value="1000">1 km</option><option value="2000">2 km</option><option value="5000">5 km</option><option value="10000" selected>10 km</option><option value="25000">25 km</option><option value="50000">50 km</option><option value="100000">100 km</option></select> <input type="checkbox" id="osm-draw-radall"> pour tous</label>'
      + '<label title="Enregistre un tracé simple, sans points d\'étape (les photos proches se règlent alors par distance)"><input type="checkbox" id="osm-draw-nost"> Sans étapes</label>'
      + '<label id="osm-draw-corw" style="display:none;" title="Les photos situées à moins de cette distance du tracé seront prises en compte">Distance de part et d\'autre du tracé <select id="osm-draw-cor"><option value="250">250 m</option><option value="500">500 m</option><option value="1000">1 km</option><option value="2000" selected>2 km</option><option value="5000">5 km</option><option value="10000">10 km</option><option value="20000">20 km</option><option value="50000">50 km</option></select></label>'
      + '<button type="button" id="osm-draw-undo">&#8630; Annuler le dernier point</button>'
      + '<button type="button" id="osm-draw-side" title="Où ajouter les nouveaux points posés sur la carte : après le dernier point (fin) ou avant le premier (début)">Nouveaux points : à la fin</button>'
      + '<button type="button" id="osm-draw-clear">&#128465; Effacer</button>'
      + '<input type="text" id="osm-draw-title" placeholder="Nom de l\'itinéraire" size="26" maxlength="120">'
      + '<button type="button" class="primary" id="osm-draw-upd" style="display:none;">&#128190; Mettre à jour l\'itinéraire</button>'
      + '<button type="button" class="primary" id="osm-draw-save">&#128190; Enregistrer en GPX</button>'
      + '<button type="button" id="osm-draw-close">&#10005; Fermer</button>'
      + '<span id="osm-draw-info"></span>'
      + '<span class="hint">Clic sur la carte : ajouter un point (= une étape, avec son rayon) · clic sur le tracé : insérer un point · glisser le tracé : l\'étirer (un point se crée et entraîne les deux segments) · glisser un point (la pastille) : le déplacer · clic droit sur un point : menu « Supprimer ce point ». Après l\'enregistrement, vous passez sur la carte GPX (liste des photos du tracé et création d\'album).</span>';
    var header = document.querySelector('.osm-header'), body = document.querySelector('.osm-body');
    if (header && header.parentNode) header.parentNode.insertBefore(bar, body || header.nextSibling); else return;

    var btn = el('button', { id: 'osm-btn-draw', type: 'button', title: 'Tracer un itinéraire sur la carte et l\'enregistrer en GPX' });
    btn.innerHTML = '&#9999;&#65039; Itinéraire';
    var actions = document.querySelector('.osm-actions'), albumBtn = $('osm-btn-album');
    if (actions) actions.insertBefore(btn, albumBtn && albumBtn.parentNode === actions ? albumBtn : null); else (document.querySelector('.osm-controls') || header).appendChild(btn);

    function info(t, cls) { var i = $('osm-draw-info'); i.textContent = t || ''; i.className = cls || ''; }

    // ── Géométrie ──────────────────────────────────────────────────────────
    function hav(a, b) {
      var R = 6371000, r = Math.PI / 180, dLa = (b[0] - a[0]) * r, dLo = (b[1] - a[1]) * r;
      var x = Math.sin(dLa / 2) * Math.sin(dLa / 2) + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin(dLo / 2) * Math.sin(dLo / 2);
      return 2 * R * Math.asin(Math.min(1, Math.sqrt(x)));
    }
    function coords() {
      var out = [];
      legs.forEach(function (leg) { leg.forEach(function (p, i) { if (out.length && i === 0) return; out.push(p); }); });
      if (!legs.length && verts.length) out.push(verts[0]);
      return out;
    }
    function redraw() {
      var c = coords(), d = 0, i;
      line.setLatLngs(c);
      if (arrowRefresh) arrowRefresh();
      for (i = 1; i < c.length; i++) d += hav(c[i - 1], c[i]);
      markers.forEach(function (m, k) { m.setIcon(vIcon(k)); });
      info(verts.length ? verts.length + (verts.length > 1 ? ' points' : ' point') + (verts.length > 1 ? ' · ' + (d / 1000).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' km' : '') : '');
    }
    function vIcon(k) {
      var cls = 'osm-dv' + (k === 0 ? ' s' : (k === verts.length - 1 && verts.length > 1 ? ' e' : ''));
      return L.divIcon({ className: 'osm-dvi', html: '<div class="' + cls + '"></div>', iconSize: [24, 24], iconAnchor: [12, 12] });      // zone de saisie plus large que le point visible
    }

    // ── Segments (droits ou routés) ────────────────────────────────────────
    function computeLeg(i) {
      var a = verts[i], b = verts[i + 1];
      if (!a || !b) return;
      legs[i] = [a, b];
      var v = legVer[i] = (legVer[i] || 0) + 1;
      if (mode === 'straight') { redraw(); return; }
      var url = 'https://routing.openstreetmap.de/' + ROUTERS[mode] + '/route/v1/driving/' + a[1] + ',' + a[0] + ';' + b[1] + ',' + b[0] + '?overview=full&geometries=geojson';
      var ctl = window.AbortController ? new AbortController() : null, to = setTimeout(function () { if (ctl) ctl.abort(); }, 12000);
      fetch(url, ctl ? { signal: ctl.signal } : {})
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function (d) {
          clearTimeout(to);
          if (v !== legVer[i]) return;
          var g = d && d.routes && d.routes[0] && d.routes[0].geometry && d.routes[0].geometry.coordinates;
          if (!g || g.length < 2) throw new Error('aucun chemin');
          legs[i] = g.map(function (c) { return [c[1], c[0]]; });
          legs[i][0] = a; legs[i][legs[i].length - 1] = b;
          redraw();
        })
        .catch(function () { clearTimeout(to); if (v === legVer[i]) info('Routage indisponible pour un segment : tracé en ligne droite', 'ko'); });
      redraw();
    }
    function recomputeAround(k) { if (k - 1 >= 0) computeLeg(k - 1); if (k < verts.length - 1) computeLeg(k); if (verts.length < 2) { legs = []; redraw(); } }

    // Rayon d'étape de chaque point (m) et cercle correspondant : la zone des photos de l'étape
    var rads = [], circles = [];
    function curRad() { return parseInt($('osm-draw-rad').value, 10) || 10000; }
    var noSt = false;
    function mkCircle(ll, r) { var c = L.circle(ll, { renderer: G.circleRenderer(map), radius: r, color: '#ef6c00', weight: 1.5, dashArray: '5 5', fillColor: '#ffb74d', fillOpacity: 0.1, interactive: false }); if (!noSt) c.addTo(map); return c; }
    // Sans étapes : une bande de part et d'autre du tracé (distance choisie) montre où les photos sont prises en compte
    function corR() { return parseInt($('osm-draw-cor').value, 10) || 1000; }
    var corLine = L.polyline([], { renderer: G.circleRenderer(map), color: '#1565c0', opacity: 0.2, lineCap: 'round', lineJoin: 'round', interactive: false });
    function updCor() {
      var ll = line.getLatLngs();
      if (!noSt || ll.length < 2) { if (map.hasLayer(corLine)) map.removeLayer(corLine); return; }
      var c = map.getCenter(), mpp = 156543.03392 * Math.cos(c.lat * Math.PI / 180) / Math.pow(2, map.getZoom());
      corLine.setLatLngs(ll); corLine.setStyle({ weight: Math.max(2, 2 * corR() / mpp) });
      if (!map.hasLayer(corLine)) corLine.addTo(map);
    }
    var _sll = line.setLatLngs; line.setLatLngs = function (x) { var o = _sll.call(this, x); updCor(); return o; };
    map.on('zoomend', updCor);
    // Marqueur d'un point : glisser = déplacer ; clic droit (ou Ctrl+clic) = petit menu « Supprimer ce point »
    var lastPopupClose = 0, menuEl = null, menuAt = 0;
    function closeMenu() { if (menuEl) { if (menuEl.parentNode) menuEl.parentNode.removeChild(menuEl); menuEl = null; lastPopupClose = Date.now(); } }
    map.on('movestart zoomstart', closeMenu);
    function vertexMenu(m) {
      closeMenu();
      var box = el('div', { 'class': 'osm-dvmenu' }), host = map.getContainer(), pt = map.latLngToContainerPoint(m.getLatLng());
      box.style.cssText = 'position:absolute;z-index:2000;background:#fff;border:1px solid #888;border-radius:6px;box-shadow:0 2px 10px rgba(0,0,0,.35);padding:6px;cursor:default;pointer-events:auto;left:' + Math.max(4, Math.min(pt.x - 20, host.clientWidth - 200)) + 'px;top:' + Math.max(4, pt.y + 14) + 'px';
      var b1 = el('button', { type: 'button' }, '\uD83D\uDDD1 Supprimer ce point'), b2 = el('button', { type: 'button' }, 'Annuler');
      [b1, b2, box].forEach(function (x) { ['click', 'dblclick', 'mousedown', 'mouseup', 'contextmenu', 'touchstart', 'pointerdown'].forEach(function (ev) { x.addEventListener(ev, function (e) { e.stopPropagation(); }); }); });
      // Sur Mac, Ctrl+clic = clic droit : aucun « click » n'est émis. On agit donc dès l'appui (souris, Ctrl+clic ou clic droit), une seule fois.
      function onceOn(btn, fn) { var done = false; function go(e) { e.preventDefault(); if (done) return; done = true; fn(); } ['mousedown', 'contextmenu', 'click', 'touchend'].forEach(function (ev) { btn.addEventListener(ev, go); }); }
      onceOn(b1, function () { var k = markers.indexOf(m); closeMenu(); menuAt = Date.now(); if (k >= 0) removeVertex(k); });
      onceOn(b2, function () { menuAt = Date.now(); closeMenu(); });
      box.appendChild(b1); box.appendChild(b2); host.appendChild(box); menuEl = box;
    }
    // Clic droit / Ctrl+clic (Mac) sur un point OU dans sa zone : le menu « Supprimer » s'ouvre et rien d'autre ne se déclenche
    function vertexAt(e) {
      var host = map.getContainer(), r = host.getBoundingClientRect(), cx = e.clientX - r.left, cy = e.clientY - r.top, best = -1, bd = 1e12, i;
      for (i = 0; i < markers.length; i++) { var p = map.latLngToContainerPoint(markers[i].getLatLng()), d = Math.sqrt((p.x - cx) * (p.x - cx) + (p.y - cy) * (p.y - cy)); if (d <= 16 && d < bd) { bd = d; best = i; } }
      if (best >= 0) return best;
      var ll = map.containerPointToLatLng(L.point(cx, cy)); bd = 1e12;
      for (i = 0; i < verts.length; i++) { var dm = map.distance(ll, L.latLng(verts[i][0], verts[i][1])); if (dm <= rads[i] && dm < bd) { bd = dm; best = i; } }
      return best;
    }
    function wantMenu(e) { return e.button === 2 || (e.button === 0 && e.ctrlKey); }
    function inMenu(e) { return e.target && e.target.closest && e.target.closest('.osm-dvmenu'); }
    (function () {
      var host = map.getContainer();
      host.addEventListener('contextmenu', function (e) {
        if (!active || inMenu(e)) { if (active) e.preventDefault(); return; }
        e.preventDefault(); e.stopPropagation();
        var k = vertexAt(e); if (k >= 0) { menuAt = Date.now(); vertexMenu(markers[k]); }
      }, true);
      host.addEventListener('mousedown', function (e) {
        if (!active || inMenu(e) || !wantMenu(e)) return;
        e.preventDefault(); e.stopPropagation();
        var k = vertexAt(e); if (k >= 0) { menuAt = Date.now(); vertexMenu(markers[k]); }
      }, true);
      // Étirer le tracé : appuyer sur la ligne et glisser crée un point qui entraîne les deux segments voisins
      var dragAt = 0;
      host.addEventListener('mousedown', function (e) {
        if (!active || paused || inMenu(e) || e.button !== 0 || e.ctrlKey || (e.target.closest && e.target.closest('.osm-dvi,.leaflet-control'))) return;
        var r = host.getBoundingClientRect(), near = nearestOnLine(L.point(e.clientX - r.left, e.clientY - r.top)); if (!near) return;
        e.preventDefault(); e.stopPropagation();
        var sx = e.clientX, sy = e.clientY, idx = -1;
        function mv(ev) {
          if (idx < 0) { if (Math.abs(ev.clientX - sx) + Math.abs(ev.clientY - sy) < 5) return; idx = insertVertex(near, true); }
          var ll = map.mouseEventToLatLng(ev); verts[idx] = [ll.lat, ll.lng]; markers[idx].setLatLng(ll); circles[idx].setLatLng(ll); line.setLatLngs(coordsFast(idx));
        }
        function up() { document.removeEventListener('mousemove', mv, true); document.removeEventListener('mouseup', up, true); if (idx >= 0) { dragAt = Date.now(); recomputeAround(idx); } }
        document.addEventListener('mousemove', mv, true); document.addEventListener('mouseup', up, true);
      }, true);
      // Double-clic sur un point ou dans sa zone : même menu (sans Ctrl, utilisable partout)
      host.addEventListener('dblclick', function (e) {
        if (!active || paused || inMenu(e)) return;
        var k = vertexAt(e); if (k < 0) return;
        e.preventDefault(); e.stopPropagation(); clearTimeout(clickTimer); menuAt = Date.now(); vertexMenu(markers[k]);
      }, true);
      host.addEventListener('click', function (e) {
        if (!active || inMenu(e)) return;
        if (e.ctrlKey || Date.now() - menuAt < 600 || Date.now() - dragAt < 400) { e.preventDefault(); e.stopPropagation(); }
      }, true);
      host.addEventListener('mouseup', function (e) { if (active && !inMenu(e) && (e.ctrlKey || e.button === 2)) e.stopPropagation(); }, true);
    })();
    // ── Ajout d'un point au début ou à la fin (bouton « Nouveaux points ») ──
    function insertAtIdx(k, ll) {
      var old = verts.length;
      verts.splice(k, 0, [ll.lat, ll.lng]); rads.splice(k, 0, curRad()); notes.splice(k, 0, '');
      circles.splice(k, 0, mkCircle(ll, rads[k])); markers.splice(k, 0, newMarker(ll));
      if (old >= 1) {
        if (k === 0) { legs.splice(0, 0, [verts[0], verts[1]]); legVer.splice(0, 0, 0); }
        else { legs.push([verts[k - 1], verts[k]]); legVer.push(0); }
      }
      redraw(); recomputeAround(k);
    }
    $('osm-draw-side').addEventListener('click', function () {
      atStart = !atStart;
      this.textContent = atStart ? 'Nouveaux points : au début' : 'Nouveaux points : à la fin';
    });
    function newMarker(ll) {
      var m = L.marker(ll, { icon: vIcon(0), draggable: true, keyboard: false, zIndexOffset: 1000, title: 'Glisser : déplacer le point \u00b7 double-clic ou Ctrl+clic : menu de suppression' }).addTo(map);
      m.on('drag', function (e) { var i = markers.indexOf(m); verts[i] = [e.latlng.lat, e.latlng.lng]; circles[i].setLatLng(e.latlng); var c = coordsFast(i); line.setLatLngs(c); });
      m.on('dragend', function () { recomputeAround(markers.indexOf(m)); });
      return m;
    }
    function addVertex(ll, rad, note, noLeg) {
      var k = verts.length; verts.push([ll.lat, ll.lng]); rads.push(rad || curRad()); notes.push(note || ''); circles.push(mkCircle(ll, rads[k]));
      markers.push(newMarker(ll));
      if (noLeg) return;
      if (k > 0) computeLeg(k - 1); else redraw();
    }
    // Clic sur le tracé (à moins de 12 px) : un point est inséré à cet endroit du segment ; les autres segments gardent leur tracé
    function nearestOnLine(cp) {
      var best = null, bd = 12, i, j;
      for (i = 0; i < legs.length; i++) {
        var leg = legs[i]; if (!leg) continue;
        for (j = 0; j < leg.length - 1; j++) {
          var p1 = map.latLngToContainerPoint(leg[j]), p2 = map.latLngToContainerPoint(leg[j + 1]), dx = p2.x - p1.x, dy = p2.y - p1.y, l2 = dx * dx + dy * dy;
          var t = l2 ? Math.max(0, Math.min(1, ((cp.x - p1.x) * dx + (cp.y - p1.y) * dy) / l2)) : 0, px = p1.x + t * dx, py = p1.y + t * dy, d = Math.sqrt((cp.x - px) * (cp.x - px) + (cp.y - py) * (cp.y - py));
          if (d < bd) { bd = d; best = { i: i, j: j, ll: map.containerPointToLatLng(L.point(px, py)) }; }
        }
      }
      return best;
    }
    function insertVertex(best, noCompute) {
      var i = best.i, k = i + 1, P = best.ll, leg = legs[i];
      verts.splice(k, 0, [P.lat, P.lng]); rads.splice(k, 0, curRad()); notes.splice(k, 0, '');
      circles.splice(k, 0, mkCircle(P, rads[k])); markers.splice(k, 0, newMarker(P));
      var a = leg.slice(0, best.j + 1).concat([[P.lat, P.lng]]), b = [[P.lat, P.lng]].concat(leg.slice(best.j + 1));
      legs.splice(i, 1, a, b); legVer.splice(i, 1, 0, 0);
      redraw();
      if (mode !== 'straight' && !noCompute) { computeLeg(i); computeLeg(i + 1); }
      return k;
    }
    // pendant un glissement : lignes droites provisoires seulement autour du point déplacé, les autres segments gardent leur tracé
    function coordsFast(k) {
      var out = [], i;
      for (i = 0; i < verts.length - 1; i++) {
        var leg = (i === k - 1 || i === k || !legs[i]) ? [verts[i], verts[i + 1]] : legs[i];
        leg.forEach(function (p, j) { if (out.length && j === 0) return; out.push(p); });
      }
      return out;
    }
    function removeVertex(k) {
      if (k < 0 || k >= verts.length) return;
      var oldLen = verts.length;
      map.removeLayer(markers[k]); markers.splice(k, 1); verts.splice(k, 1); notes.splice(k, 1);
      if (map.hasLayer(circles[k])) map.removeLayer(circles[k]); circles.splice(k, 1); rads.splice(k, 1);
      if (verts.length < 2) { legs = []; legVer = []; redraw(); return; }
      // seuls les segments voisins du point supprimé sont refaits ; les autres gardent leur tracé
      var middle = k > 0 && k < oldLen - 1, first = Math.max(k - 1, 0);
      legs.splice(first, middle ? 2 : 1); legVer.splice(first, middle ? 2 : 1);
      if (middle) { legs.splice(k - 1, 0, [verts[k - 1], verts[k]]); legVer.splice(k - 1, 0, 0); redraw(); computeLeg(k - 1); } else { redraw(); }
    }
    function clearAll() {
      markers.forEach(function (m) { map.removeLayer(m); }); circles.forEach(function (c) { map.removeLayer(c); });
      markers = []; circles = []; rads = []; notes = []; verts = []; legs = []; legVer = []; line.setLatLngs([]); info('');
    }

    // Le point n'est ajouté qu'après un court délai : un double-clic (zoom) ne crée donc pas de points
    var clickTimer = null;
    var paused = false;
    function setPaused(p) {
      paused = p; clearTimeout(clickTimer);
      var b = $('osm-draw-pause'), c = $('osm-map');
      b.classList.toggle('paused', p); b.innerHTML = p ? '&#9998; Reprendre le tracé' : '&#9208; Pause (déplacer la carte)';
      if (c) { c.classList.toggle('osm-paused', p); c.classList.toggle('osm-drawing', active && !p); }
    }
    function onMapClick(e) {
      if (!active || paused) return;
      clearTimeout(clickTimer);
      if (menuEl) { closeMenu(); return; }
      if (Date.now() - lastPopupClose < 400) return;      // le clic qui ferme le menu d'un point n'ajoute pas de point
      var ll = e.latlng, near = nearestOnLine(e.containerPoint);
      clickTimer = setTimeout(function () { if (active) { if (near) insertVertex(near); else if (atStart && verts.length) insertAtIdx(0, ll); else addVertex(ll); } }, 260);
    }
    function onMapDblClick() { clearTimeout(clickTimer); }
    // Trois modes : Créer (outils de dessin) · Dupliquer (liste + validation seulement) · Modifier (liste + outils, sans bouton Dupliquer)
    var uiMode = 'create', uiInit = false;
    function setUiMode(m) {
      uiMode = m;
      var keep = { 'osm-draw-modes': 1, 'osm-draw-exw': 1, 'osm-draw-info': 1, 'osm-draw-close': 1 };
      Array.prototype.forEach.call(bar.children, function (c) {
        var hide = false;
        if (c.id === 'osm-draw-exw') hide = (m === 'create');
        else if (!keep[c.id] && c !== bar.firstChild) hide = (m === 'dup');
        c.classList.toggle('osm-hid', hide);
      });
      $('osm-draw-open').classList.toggle('osm-hid', m === 'dup');
      $('osm-draw-dup').classList.toggle('osm-hid', m !== 'dup');
      $('osm-draw-open').textContent = '\u2713 Valider'; $('osm-draw-dup').textContent = '\u2713 Valider';
      $('osm-draw-open').title = 'Charger l\'itinéraire choisi pour le modifier'; $('osm-draw-dup').title = 'Créer une copie de l\'itinéraire choisi et la charger pour la modifier';
      var sd = $('osm-draw-side'); if (m !== 'mod') { atStart = false; sd.textContent = 'Nouveaux points : à la fin'; } sd.classList.toggle('osm-hid', m !== 'mod');
      Array.prototype.forEach.call($('osm-draw-modes').querySelectorAll('button'), function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-m') === m ? 'true' : 'false'); });
      if (m === 'create' && editId) { clearAll(); setEdit(''); }
      if (m !== 'create') fillEx();
      setTimeout(function () { map.invalidateSize(); }, 50);
    }
    Array.prototype.forEach.call($('osm-draw-modes').querySelectorAll('button'), function (b) { b.addEventListener('click', function () { setUiMode(b.getAttribute('data-m')); }); });
    function setActive(on) {
      active = on; if (!on) setPaused(false); document.body.classList.toggle('osmgpx-b', on); bar.classList.toggle('on', on); btn.classList.toggle('active', on);
      var c = $('osm-map'); if (c) c.classList.toggle('osm-drawing', on);
      if (on) { var gs0 = $('osm-gpx-sel'); if (gs0 && gs0.value) { gs0.value = ''; gs0.dispatchEvent(new Event('change')); } if (!uiInit) { uiInit = true; setUiMode('create'); } fillEx(); map.closePopup(); map.on('click', onMapClick); map.on('dblclick', onMapDblClick); map.scrollWheelZoom.enable(); map.dragging.enable(); map.doubleClickZoom.enable(); if (!$('osm-draw-title').value) { var d = new Date(); $('osm-draw-title').value = 'Itinéraire ' + d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); } }
      else { map.off('click', onMapClick); map.off('dblclick', onMapDblClick); clearTimeout(clickTimer); }
      setTimeout(function () { map.invalidateSize(); }, 50);
    }

    btn.addEventListener('click', function () { setActive(!active); });
    $('osm-draw-close').addEventListener('click', function () { setActive(false); });
    $('osm-draw-pause').addEventListener('click', function () { setPaused(!paused); });
    $('osm-draw-clear').addEventListener('click', function () { clearAll(); setEdit(''); });
    // Le rayon choisi s'applique au dernier point posé (et aux suivants) ; « Rayon pour tous » l'applique à tous les points
    function applyAll() { var r = curRad(); rads = rads.map(function () { return r; }); circles.forEach(function (c) { c.setRadius(r); }); }
    $('osm-draw-rad').addEventListener('change', function () { if ($('osm-draw-radall').checked) { applyAll(); return; } var k = verts.length - 1; if (k >= 0) { rads[k] = curRad(); circles[k].setRadius(rads[k]); } });
    $('osm-draw-radall').addEventListener('change', function () { if (this.checked) applyAll(); });
    function applyNoSt(v) {      // itinéraire sans étapes : pas de cercles ni de rayons
      noSt = v; $('osm-draw-nost').checked = v;
      circles.forEach(function (c) { if (noSt) { if (map.hasLayer(c)) map.removeLayer(c); } else c.addTo(map); }); updCor();
      $('osm-draw-rad').disabled = $('osm-draw-radall').disabled = noSt; $('osm-draw-corw').style.display = noSt ? '' : 'none';
    }
    $('osm-draw-nost').addEventListener('change', function () { applyNoSt(this.checked); });
    $('osm-draw-cor').addEventListener('change', function () { updCor(); });
    $('osm-draw-undo').addEventListener('click', function () { if (verts.length) removeVertex(atStart ? 0 : verts.length - 1); });
    $('osm-draw-mode').addEventListener('change', function () { mode = this.value; for (var i = 0; i < verts.length - 1; i++) computeLeg(i); redraw(); });

    // ── Itinéraire existant : modifier (puis mettre à jour) ou dupliquer (puis modifier la copie) ──
    function setEdit(id, title) {
      editId = id || ''; editTitle = title || '';
      $('osm-draw-upd').style.display = editId ? '' : 'none';
      $('osm-draw-save').innerHTML = editId ? '&#128209; Enregistrer comme nouvel itinéraire' : '&#128190; Enregistrer en GPX';
      $('osm-draw-save').classList.toggle('primary', !editId);
      if (editId) info('Modification de « ' + editTitle + ' » : « Mettre à jour » réécrit cet itinéraire (les albums déjà créés y restent liés)');
    }
    function fillEx() {
      var sel = $('osm-draw-ex'), list = window.OSM_GPX_LIST || [], keep = sel.value;
      sel.innerHTML = ''; var o0 = el('option', { value: '' }, list.length ? '— choisir —' : 'aucun itinéraire'); sel.appendChild(o0);
      list.forEach(function (x) { sel.appendChild(el('option', { value: x.id }, x.title)); });
      if (keep) sel.value = keep;
      $('osm-draw-exw').style.display = list.length ? '' : 'none';
    }
    function xy(p, lat0) { return [p[1] * Math.cos(lat0 * Math.PI / 180) * 111320, p[0] * 110540]; }
    function segDist(p, a, b) {
      var dx = b[0] - a[0], dy = b[1] - a[1], l2 = dx * dx + dy * dy, t = l2 ? Math.max(0, Math.min(1, ((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / l2)) : 0;
      var ex = p[0] - (a[0] + t * dx), ey = p[1] - (a[1] + t * dy); return Math.sqrt(ex * ex + ey * ey);
    }
    // Douglas-Peucker : indices des points conservés (au plus maxN) pour un tracé sans étapes
    function simplifyIdx(pts, maxN) {
      var n = pts.length; if (n <= 2) return pts.map(function (_, i) { return i; });
      var lat0 = pts[0][0], xs = pts.map(function (q) { return xy(q, lat0); }), tol = 8, keep;
      do {
        keep = {}; keep[0] = keep[n - 1] = true; var stack = [[0, n - 1]];
        while (stack.length) {
          var r = stack.pop(), i0 = r[0], i1 = r[1], md = 0, mi = -1, i;
          for (i = i0 + 1; i < i1; i++) { var d = segDist(xs[i], xs[i0], xs[i1]); if (d > md) { md = d; mi = i; } }
          if (mi >= 0 && md > tol) { keep[mi] = true; stack.push([i0, mi], [mi, i1]); }
        }
        tol *= 1.6;
      } while (Object.keys(keep).length > maxN);
      return Object.keys(keep).map(Number).sort(function (a, b) { return a - b; });
    }
    function loadRoute(item) {
      if (!item || !item.url) return;
      info('Chargement…');
      fetch(item.url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); }).then(function (t) {
        var g = G.parse(t); if (!g.lines.length || g.lines[0].pts.length < 2) throw new Error('tracé vide');
        var pts = g.lines[0].pts, wp = G.stagesOf(g), anchors = [], idx = [], i, j;
        clearAll(); setPaused(false); if (!active) setActive(true); setUiMode('mod');
        // le tracé affiché par la liste « Tracé GPX » est retiré : seul le tracé en cours de modification reste visible
        var gs = $('osm-gpx-sel'); if (gs && gs.value) { gs.value = ''; gs.dispatchEvent(new Event('change')); }
        if (wp.length) {
          var from = 0, lat0 = pts[0][0];
          wp.forEach(function (w) {
            var best = from, bd = Infinity, a = xy([w.lat, w.lon], lat0);
            for (j = from; j < pts.length; j++) { var q = xy(pts[j], lat0), d = (q[0] - a[0]) * (q[0] - a[0]) + (q[1] - a[1]) * (q[1] - a[1]); if (d < bd) { bd = d; best = j; } }
            anchors.push({ ll: [w.lat, w.lon], rad: w.r, note: w.note || '' }); idx.push(best); from = best;
          });
        } else {
          idx = simplifyIdx(pts, 60); idx.forEach(function (k) { anchors.push({ ll: [pts[k][0], pts[k][1]], rad: 0, note: '' }); });
        }
        applyNoSt(!wp.length);
        if (!wp.length) { var cor = g.corridor || 1000, sel = $('osm-draw-cor'), bo = 0; Array.prototype.forEach.call(sel.options, function (o, k) { if (Math.abs(+o.value - cor) < Math.abs(+sel.options[bo].value - cor)) bo = k; }); sel.selectedIndex = bo; }
        anchors.forEach(function (a) { addVertex(L.latLng(a.ll[0], a.ll[1]), a.rad, a.note, true); });
        for (i = 0; i < anchors.length - 1; i++) {      // chaque segment garde le tracé d'origine
          var sl = pts.slice(idx[i], idx[i + 1] + 1).map(function (q) { return [q[0], q[1]]; });
          if (sl.length < 2) sl = [anchors[i].ll, anchors[i + 1].ll];
          sl[0] = verts[i]; sl[sl.length - 1] = verts[i + 1]; legs[i] = sl; legVer[i] = 0;
        }
        $('osm-draw-mode').value = 'straight'; mode = 'straight';
        $('osm-draw-title').value = item.title; redraw();
        map.fitBounds(line.getBounds(), { padding: [50, 50] });
        setEdit(item.id, item.title);
        if (g.lines.length > 1) info('Attention : cet itinéraire a plusieurs lignes, seule la première est chargée ; une mise à jour supprimerait les autres.', 'ko');
      }).catch(function (e) { info('Chargement impossible : ' + e.message, 'ko'); });
    }
    function selected() { var id = $('osm-draw-ex').value, list = window.OSM_GPX_LIST || [], r = null; list.forEach(function (x) { if (x.id === id) r = x; }); return r; }
    $('osm-draw-open').addEventListener('click', function () { var it = selected(); if (!it) { info('Choisissez un itinéraire dans la liste', 'ko'); return; } loadRoute(it); });
    $('osm-draw-dup').addEventListener('click', function () {
      var it = selected(); if (!it) { info('Choisissez un itinéraire dans la liste', 'ko'); return; }
      var nm = window.prompt('Nom de la copie :', it.title + ' (copie)'); if (nm === null) return; nm = nm.trim(); if (!nm) return;
      var b = this; b.disabled = true; info('Duplication…');
      var fd = new FormData(); fd.append('pwg_token', window.OSM_GPX_TOKEN || ''); fd.append('duplicate', it.id); fd.append('title', nm);
      fetch(window.OSM_GPX_SAVE_URL, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
        if (!res || !res.ok) throw new Error(res && res.error ? res.error : 'échec');
        var ni = { id: res.id, title: res.title, url: res.url }; (window.OSM_GPX_LIST = window.OSM_GPX_LIST || []).push(ni); fillEx(); $('osm-draw-ex').value = ni.id;
        loadRoute(ni);      // la copie est chargée : on la modifie sans toucher à l'original
      }).catch(function (e) { info('Duplication impossible : ' + e.message, 'ko'); }).then(function () { b.disabled = false; });
    });
    $('osm-draw-upd').addEventListener('click', function () {
      if (!editId) return;
      if (!window.confirm('Mettre à jour l\u2019itinéraire \u00ab ' + editTitle + ' \u00bb avec ce tracé ?\nLe fichier GPX est réécrit : seuls le tracé, les étapes, rayons et carnets de route sont conservés. Les albums déjà créés restent liés, mais ne sont pas modifiés (utilisez \uD83D\uDD04 « Mettre à jour l\u2019album » sur la carte GPX).')) return;
      doSave(true, this);
    });
    $('osm-draw-save').addEventListener('click', function () { doSave(false, this); });
    $('osm-draw-ex') && fillEx();
    // Raccourcis à côté de la liste « Tracé GPX » de la carte : modifier / dupliquer le tracé choisi, sans ouvrir d'abord la barre de tracé
    function shortcuts(tries) {
      var gsel = $('osm-gpx-sel');
      if (!gsel || !gsel.parentNode) { if (tries < 20) setTimeout(function () { shortcuts(tries + 1); }, 250); return; }
      var mk = function (txt, tip, which) {
        var b = el('button', { type: 'button', title: tip, style: 'display:none;margin-left:6px;' }, txt);
        b.addEventListener('click', function () {
          var id = gsel.value; if (!id) return;
          if (!active) setActive(true);
          fillEx(); $('osm-draw-ex').value = id; setUiMode(which === 'osm-draw-dup' ? 'dup' : 'mod'); $(which).click();
        });
        gsel.parentNode.appendChild(b); return b;
      };
      var bE = mk('\u270E Modifier', 'Modifier cet itinéraire dans l\'outil de tracé, puis le mettre à jour', 'osm-draw-open'), bD = mk('\uD83D\uDCD1 Dupliquer', 'Créer une copie de cet itinéraire et la modifier', 'osm-draw-dup');
      var sync = function () { var on = !!gsel.value; bE.style.display = bD.style.display = on ? '' : 'none'; };
      gsel.addEventListener('change', sync); sync();
    }
    shortcuts(0);
    function doSave(asUpdate, b) {
      var title = $('osm-draw-title').value.trim(), c = coords();
      if (verts.length < 2) { info('Placez au moins deux points sur la carte', 'ko'); return; }
      if (!title) { $('osm-draw-title').focus(); return; }
      b.disabled = true; info('Enregistrement…');
      var fd = new FormData(); if (asUpdate) fd.append('update', editId);
      fd.append('pwg_token', window.OSM_GPX_TOKEN || ''); fd.append('title', title); fd.append('points', JSON.stringify(c.map(function (p) { return [+p[0].toFixed(6), +p[1].toFixed(6)]; })));
      if (noSt) fd.append('corridor', $('osm-draw-cor').value);
      if (!noSt) fd.append('stages', JSON.stringify(verts.map(function (v, i) { return [+v[0].toFixed(6), +v[1].toFixed(6), rads[i], notes[i] || '']; })));
      fetch(window.OSM_GPX_SAVE_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res || !res.ok) throw new Error(res && res.error ? res.error : 'échec');
          setEdit(''); clearAll(); setActive(false);
          // On passe sur la carte GPX : tracé créé, photos proches et création d'album y sont corrects
          if (window.OSM_GPX_PAGE) {
            var af = document.getElementById('osm-album-filter'), cat = af ? parseInt(af.value, 10) : 0;      // album choisi sur la carte générale : repris sur la carte GPX
            window.location.href = window.OSM_GPX_PAGE + '?id=' + encodeURIComponent(res.id) + '&photos=1' + (cat > 0 ? '&cat=' + cat : ''); return; }
          if (window.OSMGPXOverlay) window.OSMGPXOverlay.add({ id: res.id, title: res.title, url: res.url });
        })
        .catch(function (e) { info('Erreur : ' + e.message, 'ko'); })
        .then(function () { b.disabled = false; });
    }
  });
})();
