/**
 * OSM Map Plus — page Carte GPX : tracé + points de passage d'un fichier GPX, photos géolocalisées proches.
 */
(function () {
  'use strict';
  var C = window.OSMGPX;
  if (!C || !window.L || !window.OSMGPXLib) return;
  var $ = function (id) { return document.getElementById(id); };

  var map, baseLayer, drawGroup = L.featureGroup(), photoGroup = null;
  var cur = null;            // {id, lines: [[[lat,lon],...],...], bounds}
  var catId = 0;             // album filtrant les photos proches (0 = toute la photothèque)
  var pointsPromise = null;  // toutes les photos géolocalisées accessibles : [[id,lat,lng],...]
  var loadToken = 0, msgTimer = null;
  // Distances proposées par le curseur (jusqu'à 50 km)
  var STEPS = [50, 100, 150, 200, 250, 300, 500, 750, 1000, 1500, 2000, 3000, 5000, 7500, 10000, 15000, 20000, 30000, 40000, 50000];
  function distM() { return STEPS[parseInt($('gpx-dist').value, 10)] || 250; }
  function fmtD(d) { return d >= 1000 ? (d / 1000).toLocaleString('fr-FR') + ' km' : d + ' m'; }

  function toast(t, ms) {
    var m = $('gpx-msg'); m.textContent = t; m.style.display = 'block';
    clearTimeout(msgTimer); if (ms !== 0) msgTimer = setTimeout(function () { m.style.display = 'none'; }, ms || 4000);
  }
  function decodeEnt(s) { var t = document.createElement('textarea'); t.innerHTML = s; return t.value; }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function fmt(n, d) { return n.toLocaleString('fr-FR', { maximumFractionDigits: d, minimumFractionDigits: d }); }

  var G = window.OSMGPXLib;
  var parseGpx = G.parse, stats = G.stats;
  function draw(g) {
    var b = G.drawInto(drawGroup, g, map);
    if (b.isValid()) map.fitBounds(b, { padding: [30, 30], maxZoom: 16 });
  }

  // Interface pour l'éditeur d'étapes (js/gpx-stages.js, administrateurs)
  window.OSMGPXAPI = {
    cfg: C, getCur: function () { return cur; }, getMap: function () { return map; }, ensurePoints: ensurePoints,
    getNear: function () { return near; }, updBand: updBand,
    redraw: function () { drawGroup.clearLayers(); if (cur) G.drawInto(drawGroup, cur, map); },
    reload: function () { if (cur) location.href = location.href.replace(/#.*$/, ''); }
  };

  // ── Photos proches du tracé ─────────────────────────────────────────────
  function ensurePoints() {
    if (!pointsPromise) {
      pointsPromise = fetch(C.pointsUrl + (catId ? '?cat_id=' + catId : ''), { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function (t) { t = t.trim(); if (!t || t[0] !== '[') throw new Error('réponse inattendue'); return JSON.parse(t); });
      pointsPromise.catch(function () { pointsPromise = null; });
    }
    return pointsPromise;
  }

  // Photos situées à moins de d mètres d'un segment du tracé (index en grille : rapide même pour de gros tracés)
  function nearPhotos(g, pts, d) {
    var lines = g.lines, i, j, k;
    var minLa = 90, maxLa = -90, minLo = 180, maxLo = -180;
    lines.forEach(function (ln) { ln.pts.forEach(function (p) {
      if (p[0] < minLa) minLa = p[0]; if (p[0] > maxLa) maxLa = p[0];
      if (p[1] < minLo) minLo = p[1]; if (p[1] > maxLo) maxLo = p[1];
    }); });
    var la0 = (minLa + maxLa) / 2, lo0 = (minLo + maxLo) / 2;
    var ky = 110574, kx = 111320 * Math.cos(la0 * Math.PI / 180);
    var padLa = d / ky, padLo = d / Math.max(kx, 1);
    var CELL = Math.max(d, 50), grid = new Map(), OFF = 1e5, W = 2e5, cum = 0;
    function key(cx, cy) { return (cx + OFF) * W + (cy + OFF); }
    function add(x1, y1, x2, y2, c0) {
      var cxa = Math.floor(Math.min(x1, x2) / CELL), cxb = Math.floor(Math.max(x1, x2) / CELL);
      var cya = Math.floor(Math.min(y1, y2) / CELL), cyb = Math.floor(Math.max(y1, y2) / CELL);
      for (var cx = cxa; cx <= cxb; cx++) for (var cy = cya; cy <= cyb; cy++) {
        var kk = key(cx, cy), a = grid.get(kk);
        if (!a) { a = []; grid.set(kk, a); }
        a.push(x1, y1, x2, y2, c0);
      }
    }
    lines.forEach(function (ln) {
      var P = ln.pts, px = [], py = [];
      for (j = 0; j < P.length; j++) { px.push((P[j][1] - lo0) * kx); py.push((P[j][0] - la0) * ky); }
      if (P.length === 1) { add(px[0], py[0], px[0], py[0], cum); return; }
      for (j = 1; j < P.length; j++) {
        var x1 = px[j - 1], y1 = py[j - 1], x2 = px[j], y2 = py[j];
        var len = Math.sqrt((x2 - x1) * (x2 - x1) + (y2 - y1) * (y2 - y1)), n = Math.max(1, Math.ceil(len / CELL));
        for (k = 0; k < n; k++) add(x1 + (x2 - x1) * k / n, y1 + (y2 - y1) * k / n, x1 + (x2 - x1) * (k + 1) / n, y1 + (y2 - y1) * (k + 1) / n, cum + len * k / n);
        cum += len;
      }
    });
    var d2 = d * d, res = [];
    for (i = 0; i < pts.length; i++) {
      var p = pts[i], la = p[1], lo = p[2];
      if (la < minLa - padLa || la > maxLa + padLa || lo < minLo - padLo || lo > maxLo + padLo) continue;
      var x = (lo - lo0) * kx, y = (la - la0) * ky, cx = Math.floor(x / CELL), cy = Math.floor(y / CELL), best = Infinity, along = 0;
      for (var a = -1; a <= 1; a++) for (var b = -1; b <= 1; b++) {
        var arr = grid.get(key(cx + a, cy + b));
        if (!arr) continue;
        for (k = 0; k < arr.length; k += 5) {
          var ax = arr[k], ay = arr[k + 1], bx = arr[k + 2], by = arr[k + 3], dx = bx - ax, dy = by - ay;
          var l2 = dx * dx + dy * dy, t = l2 ? ((x - ax) * dx + (y - ay) * dy) / l2 : 0;
          t = t < 0 ? 0 : (t > 1 ? 1 : t);
          var ex = x - (ax + t * dx), ey = y - (ay + t * dy), dd = ex * ex + ey * ey;
          if (dd < best) { best = dd; along = arr[k + 4] + t * Math.sqrt(l2); }
        }
      }
      if (best <= d2) res.push({ id: p[0], lat: la, lng: lo, along: along });
    }
    res.sort(function (u, v) { return u.along - v.along; });   // dans l'ordre du parcours
    return res;
  }

  function photoPopup(marker, id) {
    var box = el('div', 'gpx-pop', 'Chargement…');
    marker.setPopupContent(box);
    fetch(C.photoUrl + '?ids=' + id, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (arr) {
        var p = arr && arr[0]; box.textContent = '';
        if (!p) { box.textContent = 'Photo introuvable'; return; }
        var a = el('a'); a.href = p.page_url; a.target = '_blank'; a.rel = 'noopener';
        if (p.thumbnail_url) { var im = el('img'); im.src = p.thumbnail_url; im.alt = ''; a.appendChild(im); }
        a.appendChild(el('strong', '', decodeEnt(p.name || '')));
        box.appendChild(a);
        if (p.date || p.album_name) { box.appendChild(el('br')); box.appendChild(el('small', '', [p.date, p.album_name].filter(Boolean).join(' · '))); }
        marker.getPopup().update();
      })
      .catch(function () { box.textContent = 'Erreur de chargement'; });
  }

  var markers = {}, near = [], infoToken = 0, stageCount = 0;
  function hasStages() { return !!(cur && G.stagesOf(cur).length); }
  function stageMode() { return hasStages() && $('gpx-mode').value === 'stages'; }

  // Bande bleue de part et d'autre du tracé (distance du curseur « à moins de ») : tracé sans étapes, « Photos proches » cochée
  var band = null;
  function updBand() {
    var on = cur && $('gpx-photos').checked && !stageMode() && cur.lines && cur.lines.length;
    if (!on) { if (band && map.hasLayer(band)) map.removeLayer(band); return; }
    if (!band) band = L.polyline([], { renderer: G.circleRenderer(map), color: '#1565c0', opacity: 0.2, lineCap: 'round', lineJoin: 'round', interactive: false });
    var c = map.getCenter(), mpp = 156543.03392 * Math.cos(c.lat * Math.PI / 180) / Math.pow(2, map.getZoom());
    band.setLatLngs(cur.lines.map(function (ln) { return ln.pts.map(function (p) { return [p[0], p[1]]; }); }));
    band.setStyle({ weight: Math.max(2, 2 * distM() / mpp) });
    if (!map.hasLayer(band)) band.addTo(map);
    if (band.bringToBack) band.bringToBack();
  }
  function refreshPhotos() {
    updBand();
    if (photoGroup) { map.removeLayer(photoGroup); photoGroup = null; }
    markers = {}; near = []; renderPanel();
    if (!$('gpx-photos').checked || !cur) { updatePhotoUi(); return; }
    var token = loadToken, d = distM(), g = cur, byStage = stageMode();
    toast('Recherche des photos proches…', 0);
    ensurePoints().then(function (pts) {
      if (token !== loadToken || !$('gpx-photos').checked) return;
      if (byStage) {   // par étapes : photos dans le rayon de chaque étape, dans l'ordre des étapes
        near = []; var nst = 0;
        G.assignStages(g, pts).forEach(function (s, si) { nst++; s.photos.forEach(function (p) { near.push({ id: p[0], lat: p[1], lng: p[2], along: si }); }); });
        stageCount = nst;
      } else { near = nearPhotos(g, pts, d); }
      photoGroup = L.markerClusterGroup({ chunkedLoading: true, maxClusterRadius: 60, iconCreateFunction: function (cl) {
        var n = cl.getChildCount(), th = '', ms = cl.getAllChildMarkers();
        for (var q = 0; q < ms.length && !th; q++) { th = ms[q].options.thumbUrl || ''; }
        if (!th) { return L.divIcon({ html: '<div><span>' + n + '</span></div>', className: 'marker-cluster marker-cluster-' + (n < 10 ? 'small' : n < 100 ? 'medium' : 'large'), iconSize: [40, 40] }); }
        return L.divIcon({ className: 'gpx-thumbpin', iconSize: [54, 54], iconAnchor: [27, 27],
          html: '<div style="position:relative;width:54px;height:54px;border:3px solid #1a73e8;border-radius:8px;background:#fff center/cover no-repeat url(\'' + th + '\');box-shadow:0 2px 6px rgba(0,0,0,.55);"><b style="position:absolute;right:-9px;top:-9px;min-width:22px;height:22px;line-height:22px;text-align:center;border-radius:11px;background:#1a73e8;color:#fff;font:700 12px system-ui,sans-serif;border:2px solid #fff;padding:0 3px;box-sizing:border-box;">' + n + '</b></div>' });
      } });
      near.forEach(function (p) {
        var m = L.circleMarker([p.lat, p.lng], { radius: 7, color: '#fff', weight: 2, fillColor: '#1a73e8', fillOpacity: 0.95 });
        m.bindPopup('…', { minWidth: 120 });
        m.on('popupopen', function () { photoPopup(m, p.id); });
        markers[p.id] = m;
        photoGroup.addLayer(m);
      });
      map.addLayer(photoGroup);
      thumbMarkers(photoGroup, token);
      toast(byStage ? (near.length ? near.length + (near.length > 1 ? ' photos' : ' photo') + ' dans ' + stageCount + (stageCount > 1 ? ' étapes' : ' étape') : 'Aucune photo géolocalisée dans les étapes')
        : (near.length ? near.length + (near.length > 1 ? ' photos' : ' photo') + ' à moins de ' + fmtD(d) + ' du tracé' : 'Aucune photo géolocalisée à proximité du tracé'));
      updatePhotoUi(); renderPanel();
    }).catch(function (e) { toast('Photos : ' + e.message, 6000); });
  }

  // Vignettes sur la carte : les points bleus sont remplacés par la miniature de la photo (jusqu'à 3000 photos ; au-delà, points seuls)
  function thumbMarkers(group, token) {
    var MAXT = 3000, list = near.slice(0, MAXT), i = 0;
    (function next() {
      if (i >= list.length || token !== loadToken || group !== photoGroup) return;
      var batch = list.slice(i, i + 100); i += 100;
      fetch(C.photoUrl + '?ids=' + batch.map(function (p) { return p.id; }).join(','), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (arr) {
          if (token !== loadToken || group !== photoGroup) return;
          (arr || []).forEach(function (ph) {
            var old = markers[ph.id]; if (!old || !ph.thumbnail_url) return;
            var ll = old.getLatLng(), url = String(ph.thumbnail_url).replace(/["'\\\n()]/g, '');
            var m = L.marker(ll, { thumbUrl: url, icon: L.divIcon({ className: 'gpx-thumbpin', iconSize: [46, 46], iconAnchor: [23, 23],
              html: '<div style="width:46px;height:46px;border:3px solid #1a73e8;border-radius:6px;background:#fff center/cover no-repeat url(' + "'" + url + "'" + ');box-shadow:0 1px 5px rgba(0,0,0,.5);"></div>' }) });
            m.bindPopup('…', { minWidth: 120 });
            m.on('popupopen', function () { photoPopup(m, ph.id); });
            group.removeLayer(old); group.addLayer(m); markers[ph.id] = m;
          });
          try { group.refreshClusters(); } catch (e) {}
          next();
        }).catch(function () {});
    })();
  }

  // Boutons dépendant des photos (liste, création d'album)
  function updatePhotoUi() {
    var on = $('gpx-photos').checked;
    $('gpx-mode-wrap').style.display = (on && hasStages()) ? '' : 'none';
    $('gpx-dist-wrap').style.display = (on && !stageMode()) ? '' : 'none';
    $('gpx-btn-panel').style.display = on ? '' : 'none';
    var ab = $('gpx-btn-album'); if (ab) ab.style.display = (on && near.length) ? '' : 'none';
    var ub = $('gpx-btn-update'); if (ub) ub.style.display = (cur && linkedAlbums().length) ? '' : 'none';
    showLinked();
    if (!on) setPanel(false);
  }

  // ── Panneau « liste des photos » (à droite, comme la carte générale) ────
  function setPanel(open) {
    $('gpx-panel').classList.toggle('open', open);
    $('gpx-btn-panel').classList.toggle('on', open);
    setTimeout(function () { map.invalidateSize(); }, 50);
  }
  function renderPanel() {
    var list = $('gpx-panel-list'), cnt = $('gpx-panel-count'), tk = ++infoToken;
    list.textContent = '';
    cnt.textContent = near.length ? near.length + (near.length > 1 ? ' photos' : ' photo') + ' — dans l\'ordre du parcours' : '0 photo';
    if (!near.length) { return; }
    var rows = {};
    near.forEach(function (p) {
      var row = el('div', 'gpx-pi'); row.dataset.id = p.id;
      row.appendChild(el('div', 'gpx-pi-th', '…')); var inf = el('div', 'gpx-pi-info'); inf.appendChild(el('span', 'gpx-pi-name', 'Photo ' + p.id)); row.appendChild(inf);
      row.addEventListener('click', function (e) {
        if (e.target.closest('a')) return;
        var m = markers[p.id]; if (!m || !photoGroup) return;
        photoGroup.zoomToShowLayer(m, function () { map.setView(m.getLatLng(), Math.max(map.getZoom(), 16)); m.openPopup(); });
      });
      list.appendChild(row); rows[p.id] = row;
    });
    // Détails (vignette, nom, date) chargés par lots de 100, dans l'ordre d'affichage
    var ids = near.map(function (p) { return p.id; }), i = 0;
    (function next() {
      if (tk !== infoToken || i >= ids.length) return;
      var batch = ids.slice(i, i + 100); i += 100;
      fetch(C.photoUrl + '?ids=' + batch.join(','), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (arr) {
          if (tk !== infoToken) return;
          (arr || []).forEach(function (p) {
            var row = rows[p.id]; if (!row) return;
            row.textContent = '';
            var a = el('a', 'gpx-pi-th'); a.href = p.page_url; a.target = '_blank'; a.rel = 'noopener';
            if (p.thumbnail_url) { var im = el('img'); im.src = p.thumbnail_url; im.alt = ''; im.loading = 'lazy'; a.appendChild(im); } else a.textContent = '\uD83D\uDCF7';
            var inf = el('a', 'gpx-pi-info'); inf.href = p.page_url; inf.target = '_blank'; inf.rel = 'noopener';
            inf.appendChild(el('span', 'gpx-pi-name', decodeEnt(p.name || '')));
            if (p.album_name) inf.appendChild(el('span', 'gpx-pi-sub', '\uD83D\uDCC1 ' + p.album_name));
            if (p.date) inf.appendChild(el('span', 'gpx-pi-sub', '\uD83D\uDCC5 ' + p.date));
            row.appendChild(a); row.appendChild(inf);
          });
          next();
        })
        .catch(function () { next(); });
    })();
  }

  // ── Mise à jour d'un album lié (administrateurs) : ajoute les photos arrivées depuis sa création ──
  function showLinked() {
    var box = $('gpx-linked'); if (!box) return;
    var a = linkedAlbums(); box.textContent = '';
    if (!a.length) { box.style.display = 'none'; return; }
    box.style.display = '';
    box.appendChild(document.createTextNode('\uD83D\uDCC1 Album' + (a.length > 1 ? 's créés' : ' créé') + ' avec cet itinéraire : '));
    a.forEach(function (x, i) {
      if (i) box.appendChild(document.createTextNode(', '));
      var l = el('a', '', x.name); l.href = 'index.php?/category/' + x.id; l.target = '_blank'; l.rel = 'noopener'; box.appendChild(l);
    });
  }
  function linkedAlbums() { return (C.linked && cur && C.linked[cur.id]) || []; }
  function openUpdateDialog() {
    var albs = linkedAlbums(); if (!C.isAdmin || !albs.length) return;
    var m = el('div'); m.id = 'gpx-modal'; var ov = el('div'); ov.id = 'gpx-modal-ov'; m.appendChild(ov);
    var dlg = el('div'); dlg.id = 'gpx-modal-dlg'; m.appendChild(dlg);
    dlg.appendChild(el('h3', '', '\uD83D\uDD04 Mettre à jour l\'album'));
    dlg.appendChild(el('p', '', (near.length ? near.length + ' photo' + (near.length > 1 ? 's' : '') + ' correspondent à la sélection actuelle (' + (stageMode() ? 'rayons des étapes' : 'à moins de ' + fmtD(distM()) + ' du tracé') + ').' : 'Les photos proches du tracé seront recherchées par le serveur (' + (hasStages() ? 'rayons des étapes' : 'distance enregistrée dans le GPX, à défaut ' + fmtD(distM())) + ').') + ' Celles qui ne sont pas déjà dans l\'album y seront ajoutées ; aucune photo n\'est retirée.'));
    var l1 = el('label', '', 'Album'); l1.setAttribute('for', 'gpx-up-cat'); dlg.appendChild(l1);
    var sel = el('select'); sel.id = 'gpx-up-cat'; albs.forEach(function (a) { var o = el('option', '', a.name); o.value = a.id; sel.appendChild(o); }); dlg.appendChild(sel);
    var lq = el('label', 'gpx-chk'); var cbAll = el('input'); cbAll.type = 'checkbox'; cbAll.checked = true; lq.appendChild(cbAll);
    lq.appendChild(document.createTextNode(' Mettre à jour quelle que soit la date de capture ou d\'ajout')); dlg.appendChild(lq);
    var per = el('div'); per.style.display = 'none';
    var lt = el('label', '', 'Critère de date'); per.appendChild(lt);
    var dty = el('select'); [['added', 'Date d\'ajout dans la photothèque'], ['taken', 'Date de capture (prise de vue)']].forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; dty.appendChild(o); }); per.appendChild(dty);
    var lf = el('label', '', 'Entre le'); per.appendChild(lf);
    var dfr = el('input'); dfr.type = 'text'; dfr.placeholder = 'jj/mm/aaaa'; dfr.maxLength = 10; dfr.setAttribute('inputmode', 'numeric'); per.appendChild(dfr);
    var lu = el('label', '', 'et le'); per.appendChild(lu);
    var dto = el('input'); dto.type = 'text'; dto.placeholder = 'jj/mm/aaaa'; dto.maxLength = 10; dto.setAttribute('inputmode', 'numeric'); per.appendChild(dto);
    dlg.appendChild(per);
    cbAll.addEventListener('change', function () { per.style.display = cbAll.checked ? 'none' : ''; });
    var st = el('div'); st.id = 'gpx-al-status'; dlg.appendChild(st);
    var bar = el('div'); bar.id = 'gpx-al-actions';
    var bc = el('button', '', 'Annuler'); bc.type = 'button'; var bo = el('button', 'primary', '\u2713 Mettre à jour'); bo.type = 'button';
    bar.appendChild(bc); bar.appendChild(bo); dlg.appendChild(bar); document.body.appendChild(m);
    function close() { m.remove(); } ov.addEventListener('click', close); bc.addEventListener('click', close);
    bo.addEventListener('click', function () {
      var pd = function (v) { var m = /^\s*(\d{1,2})[\/.\-\s](\d{1,2})[\/.\-\s](\d{4})\s*$/.exec(v || ''); if (!m) return null; var d = +m[1], mo = +m[2], y = +m[3], t = new Date(y, mo - 1, d); if (t.getFullYear() !== y || t.getMonth() !== mo - 1 || t.getDate() !== d) return null; return y + '-' + (mo < 10 ? '0' : '') + mo + '-' + (d < 10 ? '0' : '') + d; }, dF = '', dT = '';
      if (!cbAll.checked) {
        dF = dfr.value.trim() ? pd(dfr.value) : ''; dT = dto.value.trim() ? pd(dto.value) : '';
        if ((dfr.value.trim() && !dF) || (dto.value.trim() && !dT)) { st.className = 'ko'; st.textContent = '\u2717 Date invalide : utilisez le format jj/mm/aaaa.'; return; }
        if (!dF && !dT) { st.className = 'ko'; st.textContent = '\u2717 Indiquez au moins une date.'; return; }
        if (dF && dT && dF > dT) { st.className = 'ko'; st.textContent = '\u2717 La date de début est postérieure à la date de fin.'; return; }
      }
      bo.disabled = true; bc.disabled = true; st.textContent = 'Mise à jour en cours…'; st.className = '';
      var fd = new FormData(); fd.append('pwg_token', C.token); fd.append('gpx', cur.id); fd.append('update_cat', sel.value);
      if (!cbAll.checked) { fd.append('dtype', dty.value); fd.append('dfrom', dF); fd.append('dto', dT); }
      if (near.length) fd.append('ids', near.map(function (p) { return p.id; }).join(',')); else fd.append('dist', String(distM()));
      fetch(C.albumUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
        if (!res || !res.ok) throw new Error(res && res.error ? res.error : 'échec');
        st.className = 'ok'; st.textContent = '';
        st.appendChild(document.createTextNode('\u2713 ' + res.added + ' photo' + (res.added > 1 ? 's' : '') + ' ajoutée' + (res.added > 1 ? 's' : '') + ' (' + res.already + ' déjà présente' + (res.already > 1 ? 's' : '') + '). '));
        var a = el('a', '', 'Ouvrir l\'album'); a.href = res.url; a.target = '_blank'; a.rel = 'noopener'; st.appendChild(a);
        bc.disabled = false; bc.textContent = 'Fermer'; bo.style.display = 'none';
      }).catch(function (e) { st.className = 'ko'; st.textContent = '\u2717 Erreur : ' + e.message; bo.disabled = false; bc.disabled = false; });
    });
  }

  // ── Création d'un album (administrateurs) ──────────────────────────────
  function openAlbumDialog() {
    if (!near.length || !C.isAdmin) return;
    var d = distM(), item = C.list.filter(function (x) { return x.id === cur.id; })[0];
    var m = el('div'); m.id = 'gpx-modal';
    var ov = el('div'); ov.id = 'gpx-modal-ov'; m.appendChild(ov);
    var dlg = el('div'); dlg.id = 'gpx-modal-dlg'; m.appendChild(dlg);
    dlg.appendChild(el('h3', '', '\uD83D\uDCC1 Créer un album'));
    dlg.appendChild(el('p', '', stageMode() ? near.length + (near.length > 1 ? ' photos situées' : ' photo située') + ' dans le rayon des ' + stageCount + ' étape' + (stageCount > 1 ? 's' : '') + ' seront ajoutées (dans l\'ordre des étapes).'
      : near.length + (near.length > 1 ? ' photos situées' : ' photo située') + ' à moins de ' + fmtD(d) + ' du tracé seront ajoutées.'));
    var l1 = el('label', '', 'Nom de l\'album'); l1.setAttribute('for', 'gpx-al-name'); dlg.appendChild(l1);
    var nm = el('input'); nm.type = 'text'; nm.id = 'gpx-al-name'; nm.value = (item ? item.title : 'Tracé GPX') + ' (' + near.length + ' photos)'; dlg.appendChild(nm);
    var l2 = el('label', '', 'Album parent'); l2.setAttribute('for', 'gpx-al-parent'); dlg.appendChild(l2);
    var par = el('select'); par.id = 'gpx-al-parent';
    var r0 = el('option', '', '— Racine —'); r0.value = '0'; par.appendChild(r0);
    (C.albums || []).forEach(function (a) { var o = el('option', '', '\u00A0\u00A0'.repeat(a.depth) + a.name); o.value = a.id; par.appendChild(o); });
    dlg.appendChild(par);
    var l3 = el('label', '', 'Ordre des photos dans l\'album'); l3.setAttribute('for', 'gpx-al-order'); dlg.appendChild(l3);
    var ord = el('select'); ord.id = 'gpx-al-order';
    [['route', 'Ordre du parcours (départ \u2192 arrivée)'], ['date', 'Date de prise de vue (anciennes \u2192 récentes)']].forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; ord.appendChild(o); });
    dlg.appendChild(ord);
    var lk = el('label', 'gpx-chk'); var cb = el('input'); cb.type = 'checkbox'; cb.checked = true; lk.appendChild(cb);
    lk.appendChild(document.createTextNode(' La carte de cet album affiche le tracé GPX')); dlg.appendChild(lk);
    var st = el('div'); st.id = 'gpx-al-status'; dlg.appendChild(st);
    var bar = el('div'); bar.id = 'gpx-al-actions';
    var bc = el('button', '', 'Annuler'); bc.type = 'button'; var bo = el('button', 'primary', '\u2713 Créer'); bo.type = 'button';
    bar.appendChild(bc); bar.appendChild(bo); dlg.appendChild(bar);
    document.body.appendChild(m);
    function close() { m.remove(); }
    ov.addEventListener('click', close); bc.addEventListener('click', close);
    bo.addEventListener('click', function () {
      var name = nm.value.trim(); if (!name) { nm.focus(); return; }
      bo.disabled = true; bc.disabled = true; st.textContent = 'Création en cours…'; st.className = '';
      var fd = new FormData();
      fd.append('pwg_token', C.token); fd.append('name', name); fd.append('gpx', cur.id); fd.append('link', cb.checked ? '1' : '0');
      fd.append('parent', par.value); fd.append('order', ord.value); fd.append('ids', near.map(function (p) { return p.id; }).join(','));
      fetch(C.albumUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res || !res.ok) throw new Error(res && res.error ? res.error : 'échec');
          st.className = 'ok'; st.textContent = '';
          st.appendChild(document.createTextNode('\u2713 Album créé (' + res.count + ' photos). '));
          var a = el('a', '', 'Ouvrir l\'album'); a.href = res.url; a.target = '_blank'; a.rel = 'noopener'; st.appendChild(a);
          bc.disabled = false; bc.textContent = 'Fermer'; bo.style.display = 'none';
        })
        .catch(function (e) { st.className = 'ko'; st.textContent = '\u2717 Erreur : ' + e.message; bo.disabled = false; bc.disabled = false; });
    });
    setTimeout(function () { nm.focus(); nm.select(); }, 50);
  }

  // ── Chargement d'un fichier ─────────────────────────────────────────────
  function load(id) {
    var item = C.list.filter(function (x) { return x.id === id; })[0];
    if (!item) return;
    var token = ++loadToken;
    toast('Chargement du GPX…', 0);
    $('gpx-stats').textContent = '';
    fetch(item.url, { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
      .then(function (t) {
        if (token !== loadToken) return;
        var g = parseGpx(t); g.id = id;
        if (!g.lines.length && !g.wpts.length) throw new Error('aucun point dans ce GPX');
        cur = g; draw(g);
        if (g.corridor) { var ci = 0; STEPS.forEach(function (s, i) { if (Math.abs(s - g.corridor) < Math.abs(STEPS[ci] - g.corridor)) ci = i; }); $('gpx-dist').value = ci; $('gpx-dist-val').textContent = fmtD(distM()); }   // distance choisie à la création du tracé
        var s = stats(g), parts = [];
        if (s.dist > 0) parts.push(fmt(s.dist / 1000, 1) + ' km');
        if (s.asc > 0) parts.push('D+ ' + fmt(s.asc, 0) + ' m');
        if (g.wpts.length) parts.push(g.wpts.length + (g.wpts.length > 1 ? ' points de passage' : ' point de passage'));
        $('gpx-stats').textContent = parts.join(' · ');
        var dl = $('gpx-dl'); dl.href = C.dlUrl + id; dl.style.display = '';
        $('gpx-msg').style.display = 'none';
        try { document.dispatchEvent(new Event('osmgpx:loaded')); } catch (e) {}
        refreshPhotos();
      })
      .catch(function (e) { if (token === loadToken) toast('Erreur : ' + e.message, 7000); });
  }

  // ── Fond de carte ───────────────────────────────────────────────────────
  // Mêmes fonds que la carte OSM Map Plus (map.js : OpenFreeMap, Satellite + noms…) ; le choix est partagé via le navigateur
  var baseTok = 0;
  function setBase(key) {
    var tok = ++baseTok;
    if (window.OSMMap && OSMMap.createBaseLayer) {
      OSMMap.createBaseLayer(key, function (layer, k) {
        if (tok !== baseTok) return;
        if (baseLayer) { try { map.removeLayer(baseLayer); } catch (e) {} }
        baseLayer = layer; layer.addTo(map); if (layer.bringToBack) layer.bringToBack();
        try { $('gpx-base').value = k; window.localStorage.setItem('osmme_basemap', JSON.stringify({ d: C.tile, k: k })); } catch (e) {}
      }, function () { toast('Ce fond de carte n\u2019a pas pu être chargé (WebGL requis).', 4000); try { $('gpx-base').value = baseKeyOk; } catch (e) {} });
      baseKeyOk = key;
      return;
    }
    var t = C.tiles[key] || C.tiles.carto_voyager;
    if (baseLayer) map.removeLayer(baseLayer);
    baseLayer = L.tileLayer(t.url, { attribution: t.attr, maxZoom: t.max || 19 }).addTo(map);
    baseLayer.bringToBack();
  }
  var baseKeyOk = C.tile;

  function init() {
    map = L.map('gpx-map', { center: [46.6, 2.5], zoom: 5, maxZoom: 19 });
    L.control.scale({ imperial: false }).addTo(map);
    drawGroup.addTo(map);
    var fsel = $('gpx-file'), bsel = $('gpx-base');
    C.list.forEach(function (x) { var o = el('option', '', x.title); o.value = x.id; fsel.appendChild(o); });
    var choices = (window.OSMMap && OSMMap.basemapChoices) ? OSMMap.basemapChoices : Object.keys(C.tiles).map(function (k) { return [k, C.tiles[k].label]; });
    choices.forEach(function (c) { var o = el('option', '', c[1]); o.value = c[0]; bsel.appendChild(o); });
    var startBase = C.tile;
    try { var sv = JSON.parse(window.localStorage.getItem('osmme_basemap') || 'null'); if (sv && sv.d === C.tile && choices.some(function (c) { return c[0] === sv.k; })) startBase = sv.k; } catch (e) {}
    fsel.value = C.current; bsel.value = startBase; setBase(startBase);
    fsel.addEventListener('change', function () {
      try { history.replaceState(null, '', '?id=' + encodeURIComponent(fsel.value)); } catch (e) {}
      load(fsel.value);
    });
    bsel.addEventListener('change', function () { setBase(bsel.value); });
    // Album des photos proches : proposé par la carte générale (?cat=) ou choisi ici
    (function () {
      var as = $('gpx-album'); if (!as) return;
      (C.filterAlbums || []).forEach(function (a) { var o = document.createElement('option'); o.value = a.id; o.textContent = a.label; as.appendChild(o); });
      catId = +C.cat || 0; if (catId && !(C.filterAlbums || []).some(function (a) { return a.id === catId; })) catId = 0;
      as.value = String(catId);
      as.addEventListener('change', function () {
        catId = +as.value || 0; pointsPromise = null;
        try { var u = new URL(window.location.href); if (catId) u.searchParams.set('cat', catId); else u.searchParams.delete('cat'); window.history.replaceState(null, '', u.toString()); } catch (e) {}
        if (!$('gpx-photos').checked) { $('gpx-photos').checked = true; updatePhotoUi(); } refreshPhotos();
      });
    })();
    $('gpx-photos').addEventListener('change', function () { updatePhotoUi(); refreshPhotos(); });   // « Photos proches » affiche les vignettes sur la carte ; le bouton « Liste » ouvre ou ferme la liste
    $('gpx-btn-panel').addEventListener('click', function () { setPanel(!$('gpx-panel').classList.contains('open')); });
    $('gpx-panel-close').addEventListener('click', function () { setPanel(false); });
    if ($('gpx-btn-album')) $('gpx-btn-album').addEventListener('click', openAlbumDialog);
    if ($('gpx-btn-update')) $('gpx-btn-update').addEventListener('click', openUpdateDialog);
    $('gpx-dist').addEventListener('input', function () { $('gpx-dist-val').textContent = fmtD(distM()); updBand(); });
    map.on('zoomend', updBand);
    $('gpx-dist').addEventListener('change', refreshPhotos);
    $('gpx-mode').addEventListener('change', function () { updatePhotoUi(); refreshPhotos(); });
    $('gpx-dist-val').textContent = fmtD(distM());
    // Arrivée depuis l'outil « Itinéraire » de la carte générale : photos proches et liste déjà affichées
    if (C.autoPhotos) { $('gpx-photos').checked = true; updatePhotoUi(); }
    load(C.current);
  }
  init();
})();
