/* OSM Map Plus — éditeur d'étapes d'un tracé GPX (administrateurs).
 * Affiche sur la carte le périmètre de l'étape choisie, permet de le modifier, de valider puis de passer à l'étape suivante ;
 * « Enregistrer » réécrit les rayons dans le fichier GPX. */
(function () {
  'use strict';
  var A = window.OSMGPXAPI, C = window.OSMGPX, G = window.OSMGPXLib;
  var btn = document.getElementById('gpx-btn-stages');
  if (!A || !C || !G || !btn) return;
  var STEPS = [200, 300, 500, 750, 1000, 1500, 2000, 3000, 5000, 7500, 10000, 15000, 25000, 40000, 60000, 100000, 200000];
  var pmode = false, pclu = [], pR = 2000, bar = null, circ = null, ctr = null, radii = [], notes = [], done = [], idx = 0, dirty = false, photos = null, open = false, g = null, token = 0;

  function fmtR(r) { return r >= 1000 ? (Math.round(r / 100) / 10).toLocaleString('fr-FR') + ' km' : r + ' m'; }
  function nearestStep(r) { var b = 0; STEPS.forEach(function (s, i) { if (Math.abs(s - r) < Math.abs(STEPS[b] - r)) b = i; }); return b; }
  function stages() { return G.stagesOf(g); }
  function dist(la1, lo1, la2, lo2) { var r = Math.PI / 180, x = Math.sin((la2 - la1) * r / 2), y = Math.sin((lo2 - lo1) * r / 2); return 12742017.6 * Math.asin(Math.sqrt(x * x + Math.cos(la1 * r) * Math.cos(la2 * r) * y * y)); }

  function refreshBtn() {
    g = A.getCur(); var has = !!(g && stages().length);
    btn.style.display = g ? '' : 'none';
    btn.innerHTML = has ? '&#127919; Étapes' : '&#127919; Points photos';      // tracé sans étapes : navigation de point photos en point photos
    btn.title = has ? 'Vérifier et modifier le périmètre de chaque étape' : 'Parcourir les photos proches du tracé, point par point';
    if (open && pmode === has) close();
  }
  document.addEventListener('osmgpx:loaded', function () { if (open) close(); refreshBtn(); });

  function build() {
    bar = document.createElement('div'); bar.id = 'gpx-stage-editor';
    bar.style.cssText = 'position:absolute;left:50%;transform:translateX(-50%);bottom:18px;z-index:1200;max-width:96%;background:#fff;color:#222;border:2px solid #d32f2f;border-radius:10px;box-shadow:0 3px 14px rgba(0,0,0,.4);padding:8px 12px;font:14px system-ui,sans-serif;display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:center;';
    bar.innerHTML = '<button type="button" data-a="prev" title="Étape précédente">&#9664;</button>' +
      '<b data-r="title"></b>' +
      '<button type="button" data-a="next" title="Étape suivante (sans valider)">&#9654;</button>' +
      '<span>Rayon <input type="range" data-r="rad" min="0" max="' + (STEPS.length - 1) + '" step="1" style="vertical-align:middle;width:150px;"> <b data-r="val"></b></span>' +
      '<span data-r="cnt" style="color:#555;"></span>' +
      '<textarea data-r="note" rows="2" maxlength="5000" placeholder="Carnet de route de l\'étape (affiché sous les vignettes de l\'album)…" style="flex:1 1 100%;min-width:260px;font:13px system-ui,sans-serif;padding:4px 6px;box-sizing:border-box;"></textarea>' +
      '<button type="button" data-a="ok" style="font-weight:700;">&#10003; Valider et suivante</button>' +
      '<button type="button" data-a="save" title="Écrire les rayons et les carnets de route dans le fichier GPX">&#128190; Enregistrer</button>' +
      '<button type="button" data-a="close">Fermer</button>';
    (document.getElementById('gpx-body') || document.body).appendChild(bar);
    if (window.L && L.DomEvent) { L.DomEvent.disableClickPropagation(bar); L.DomEvent.disableScrollPropagation(bar); }
    var q = function (k) { return bar.querySelector('[data-r="' + k + '"]'); };
    bar.addEventListener('click', function (e) {
      var a = e.target && e.target.getAttribute && e.target.getAttribute('data-a'); if (!a) return;
      if (a === 'prev') go(idx - 1); else if (a === 'next') go(idx + 1);
      else if (a === 'ok') { done[idx] = true; if (idx < radii.length - 1) go(idx + 1); else { render(); toast2('Toutes les étapes sont passées en revue : cliquez sur « Enregistrer ».'); } }
      else if (a === 'save') save(); else if (a === 'close') close();
    });
    q('note').addEventListener('input', function () { if (pmode) return; notes[idx] = this.value; dirty = true; });
    q('rad').addEventListener('input', function () { if (pmode) { pR = STEPS[+this.value]; idx = 0; clusterPts(); renderP(); return; } radii[idx] = STEPS[+this.value]; dirty = true; done[idx] = false; syncWpt(); render(true); });
  }
  function toast2(t) { var m = document.getElementById('gpx-msg'); if (m) { m.textContent = t; m.style.display = 'block'; setTimeout(function () { m.style.display = 'none'; }, 4000); } }
  function syncWpt() { stages().forEach(function (w, i) { w.r = radii[i]; w.note = notes[i] || ''; }); A.redraw(); }

  // ── Tracé sans étapes : « points photos » = regroupements de photos proches le long du tracé (même calcul que l'album) ──
  function clusterPts() {
    pclu = []; var cur = null;
    A.getNear().forEach(function (p) {
      if (cur && dist(cur.lat, cur.lng, p.lat, p.lng) <= pR) { cur.n++; cur.lat += (p.lat - cur.lat) / cur.n; cur.lng += (p.lng - cur.lng) / cur.n; }
      else { cur = { lat: p.lat, lng: p.lng, n: 1 }; pclu.push(cur); }
    });
  }
  function renderP(keepView) {
    var map = A.getMap(), q = function (k) { return bar.querySelector('[data-r="' + k + '"]'); }, c = pclu[idx];
    q('rad').value = nearestStep(pR); q('val').textContent = fmtR(pR);
    if (circ) { map.removeLayer(circ); circ = null; } if (ctr) { map.removeLayer(ctr); ctr = null; }
    if (!c) { q('title').textContent = 'Aucun point photos'; q('cnt').textContent = 'Cochez « Photos proches » ou augmentez la distance au tracé.'; return; }
    q('title').textContent = 'Point photos ' + (idx + 1) + '/' + pclu.length;
    bar.querySelector('[data-a="prev"]').disabled = idx <= 0; bar.querySelector('[data-a="next"]').disabled = idx >= pclu.length - 1;
    // pas de cercle d'étape ici : la zone du tracé sans étapes est la bande bleue de part et d'autre du tracé (A.updBand) ; le point photos est repéré par son numéro
    ctr = L.marker([c.lat, c.lng], { zIndexOffset: 9000, icon: L.divIcon({ className: 'osmgpx-stg-ed', iconSize: [26, 26], iconAnchor: [13, 13],
      html: '<div style="width:26px;height:26px;line-height:22px;text-align:center;border-radius:13px;border:2px solid #fff;background:#d32f2f;color:#fff;font:700 12px system-ui,sans-serif;box-shadow:0 1px 4px rgba(0,0,0,.6);">' + (idx + 1) + '</div>' }) }).addTo(map);
    if (!keepView) map.fitBounds(L.latLng(c.lat, c.lng).toBounds(Math.max(pR * 2, 600)), { padding: [50, 50], maxZoom: 15 });
    if (A.updBand) A.updBand();
    q('cnt').textContent = c.n + ' photo' + (c.n > 1 ? 's' : '');
  }
  function openPts() {
    open = true; pmode = true; idx = 0; dirty = false;
    if (!bar) build();
    bar.style.display = 'flex'; btn.style.background = '#ffd54f';
    Array.prototype.forEach.call(bar.querySelectorAll('[data-a="ok"],[data-a="save"]'), function (b) { b.style.display = 'none'; });
    bar.querySelector('[data-r="rad"]').closest('span').firstChild.nodeValue = 'Rayon du point ';
    bar.querySelector('[data-r="note"]').style.display = 'none';
    var ph = document.getElementById('gpx-photos'), t = ++token, tries = 0;
    if (ph && !ph.checked) { ph.checked = true; ph.dispatchEvent(new Event('change')); }
    (function wait() {
      if (t !== token) return;
      if (!A.getNear().length && tries++ < 40) { bar.querySelector('[data-r="cnt"]').textContent = 'Recherche des photos…'; setTimeout(wait, 300); return; }
      clusterPts(); renderP();
    })();
  }
  function render(keepView) {
    if (!open) return;
    if (pmode) { renderP(keepView); return; }
    var map = A.getMap(), st = stages()[idx]; if (!st) return;
    var q = function (k) { return bar.querySelector('[data-r="' + k + '"]'); };
    q('title').textContent = 'Étape ' + (idx + 1) + '/' + radii.length + (done[idx] ? ' ✓' : '');
    q('rad').value = nearestStep(radii[idx]); q('val').textContent = fmtR(radii[idx]);
    q('note').style.display = ''; q('note').value = notes[idx] || '';
    bar.querySelector('[data-a="prev"]').disabled = idx <= 0; bar.querySelector('[data-a="next"]').disabled = idx >= radii.length - 1;
    bar.querySelector('[data-a="ok"]').textContent = idx < radii.length - 1 ? '✓ Valider et suivante' : '✓ Valider';
    bar.querySelector('[data-a="save"]').style.background = dirty ? '#ffd54f' : '';
    if (circ) map.removeLayer(circ);
    circ = L.circle([st.lat, st.lon], { renderer: G.circleRenderer(map), radius: radii[idx], color: '#d32f2f', weight: 4, fillColor: '#d32f2f', fillOpacity: 0.12, interactive: false }).addTo(map);
    if (ctr) map.removeLayer(ctr);
    ctr = L.marker([st.lat, st.lon], { zIndexOffset: 9000, icon: L.divIcon({ className: 'osmgpx-stg-ed', iconSize: [26, 26], iconAnchor: [13, 13],
      html: '<div style="width:26px;height:26px;line-height:22px;text-align:center;border-radius:13px;border:2px solid #fff;background:#d32f2f;color:#fff;font:700 12px system-ui,sans-serif;box-shadow:0 1px 4px rgba(0,0,0,.6);">' + (idx + 1) + '</div>' }) }).addTo(map);
    if (!keepView) map.fitBounds(circ.getBounds(), { padding: [50, 50], maxZoom: 15 });
    // nombre de photos dans le périmètre
    var cnt = q('cnt');
    if (!photos) { cnt.textContent = '…'; return; }
    var mine = 0, shared = 0, S = stages();
    photos.forEach(function (p) {
      if (dist(st.lat, st.lon, p[1], p[2]) > radii[idx]) return;
      var best = -1, bd = Infinity;
      S.forEach(function (s, i) { var d = dist(s.lat, s.lon, p[1], p[2]); if (d <= s.r && d < bd) { bd = d; best = i; } });
      if (best === idx) mine++; else shared++;
    });
    cnt.textContent = (mine + shared) + ' photo' + (mine + shared > 1 ? 's' : '') + ' du site dans le cercle' + (shared ? ' — ' + mine + ' pour cette étape, ' + shared + ' pour une étape voisine plus proche' : '');
  }
  function go(i) { var n = pmode ? pclu.length : radii.length; if (i < 0 || i >= n) return; idx = i; render(); }

  function openEd() {
    g = A.getCur(); if (!g) return;
    if (!stages().length) { openPts(); return; }
    pmode = false; open = true; radii = stages().map(function (w) { return w.r; }); notes = stages().map(function (w) { return w.note || ''; }); done = radii.map(function () { return false; }); idx = 0; dirty = false;
    if (!bar) build(); bar.style.display = 'flex'; btn.style.background = '#ffd54f';
    Array.prototype.forEach.call(bar.querySelectorAll('[data-a="ok"],[data-a="save"]'), function (b) { b.style.display = ''; });
    bar.querySelector('[data-r="rad"]').closest('span').firstChild.nodeValue = 'Rayon ';
    var t = ++token;
    A.ensurePoints().then(function (pts) { if (t !== token) return; photos = pts; render(true); }).catch(function () { photos = []; render(true); });
    render();
  }
  function close() {
    if (!pmode && dirty && !window.confirm('Des modifications (rayons ou carnet de route) ne sont pas enregistrées : cliquez sur « Enregistrer » avant de fermer. Fermer quand même ?')) return;
    open = false; token++; btn.style.background = '';
    var map = A.getMap();
    if (circ) { map.removeLayer(circ); circ = null; } if (ctr) { map.removeLayer(ctr); ctr = null; }
    if (bar) bar.style.display = 'none';
    if (!pmode && dirty) A.reload();
    pmode = false;
  }
  function save() {
    var fd = new FormData(); fd.append('pwg_token', C.token); fd.append('id', g.id); fd.append('radii', JSON.stringify(radii)); fd.append('notes', JSON.stringify(notes)); fd.append('probe', 'a"b\'c\\d');
    toast2('Enregistrement…'); var sb = bar.querySelector('[data-a="save"]'); sb.disabled = true; sb.textContent = 'Enregistrement…';
    fetch(C.stagesUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        sb.disabled = false; sb.innerHTML = '&#128190; Enregistrer';
        if (!j || !j.ok) throw new Error(j && j.error || 'échec');
        dirty = false; sb.innerHTML = '&#10003; Enregistré'; setTimeout(function () { sb.innerHTML = '&#128190; Enregistrer'; }, 2500); toast2('Enregistré : rayons et carnet de route (' + radii.length + ' étape' + (radii.length > 1 ? 's' : '') + '). Les albums déjà créés ne sont pas modifiés.'); render(true);
      })
      .catch(function (e) { sb.disabled = false; sb.innerHTML = '&#128190; Enregistrer'; toast2('Erreur : ' + e.message); window.alert('Enregistrement impossible : ' + e.message + '\n(le fichier GPX n\u2019a pas été modifié)'); });
  }
  btn.addEventListener('click', function () { if (open) close(); else openEd(); });
  refreshBtn();
})();
