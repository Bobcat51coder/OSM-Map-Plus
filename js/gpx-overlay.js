/**
 * OSM Map Plus — carte générale : menu « Tracé GPX » pour superposer un tracé aux photos.
 */
(function () {
  'use strict';
  var list = window.OSM_GPX_LIST || [], G = window.OSMGPXLib;
  if ((!list.length && !window.OSM_IS_ADMIN) || !G || !window.OSMMap || !OSMMap.onReady) return;

  OSMMap.onReady(function (map) {
    var group = L.featureGroup().addTo(map), token = 0;

    var wrap = document.createElement('span');
    wrap.className = 'osm-control-group osm-gpx-group'; wrap.style.marginRight = '14px';
    var label = document.createElement('label'); label.setAttribute('for', 'osm-gpx-sel'); label.textContent = 'Tracé GPX';
    var sel = document.createElement('select'); sel.id = 'osm-gpx-sel';
    var none = document.createElement('option'); none.value = ''; none.textContent = '— Aucun —'; sel.appendChild(none);
    list.forEach(function (x) { var o = document.createElement('option'); o.value = x.id; o.textContent = x.title; sel.appendChild(o); });
    var info = document.createElement('span'); info.style.cssText = 'font-size:0.85em;color:#555;margin-left:6px;';
    wrap.appendChild(label); wrap.appendChild(sel); wrap.appendChild(info);

    // ── Album itinéraire : photos de la page de vignettes affichée, ou navigation par « étapes » ──
    // La carte est cadrée sur ces photos ; leurs points et imagettes sont affichés par-dessus le tracé.
    // Étape = suite de photos consécutives (dans l'ordre de l'album) situées à moins d'un rayon réglable les unes des autres.
    var pagePhotos = window.OSM_GPX_PAGE_PHOTOS || [], pageTotal = window.OSM_GPX_PAGE_TOTAL || 0, allPhotos = window.OSM_GPX_ALBUM_PHOTOS || [];
    var hasPages = pagePhotos.length && pageTotal > pagePhotos.length;   // l'album compte plusieurs pages
    var zone = L.featureGroup(), badges = L.featureGroup(), zoneBounds = null, trackBounds = null, zoneOn = true;
    var reorder = false, reorderIdx = -1, gro = null, groC = null, gnote = null, gnoteBtn = null, gupBtn = null, gss = null, gsa = null, curG = null, onGpxLoaded = function () {}, restoreFirst = 0, restoreIdx = -1, autoDone = false, stageMode = false, stages = [], sIdx = 0, thumbs = {}, strip = null, zUpd = function () {};
    var fitZone = function () { if (!zoneBounds) return; map.invalidateSize(); map.fitBounds(zoneBounds.pad(0.12), { maxZoom: 16, animate: false }); };
    var mkBtn = function (txt, title) { var b = document.createElement('button'); b.type = 'button'; b.textContent = txt; b.title = title; b.style.marginLeft = '6px'; return b; };
    var photoUrl = window.OSM_PHOTO_URL;
    // Fenêtre « Édition rapide » (administrateurs) : titre et descriptif de la photo, enregistrés par le service web de Piwigo
    // Date de capture (date_creation Piwigo, « AAAA-MM-JJ hh:mm:ss ») en français ; l'heure n'est affichée que si elle est renseignée
    var fmtCapture = function (v) {
      var m = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(v || ''); if (!m || m[1] === '0000') return 'Date de capture : non renseignée';
      var mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
      return 'Capture : ' + (+m[3]) + (+m[3] === 1 ? 'er ' : ' ') + mois[+m[2] - 1] + ' ' + m[1] + ((m[4] && (m[4] !== '00' || m[5] !== '00')) ? ' à ' + m[4] + ':' + m[5] : '');
    };
    var fmtAdded = function (v) {
      var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v || ''); if (!m || m[1] === '0000') return '';
      var mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
      return 'Ajout : ' + (+m[3]) + (+m[3] === 1 ? 'er ' : ' ') + mois[+m[2] - 1] + ' ' + m[1];
    };
    // Liste des albums d'une photo (résultat de pwg.images.getInfo : categories[{id, name, page_url}]) dans l'élément box
    var showAlbums = function (box, cats, label) {
      box.textContent = ''; var b = document.createElement('b'); b.textContent = label || 'Albums : '; box.appendChild(b);
      if (!cats || !cats.length) { box.appendChild(document.createTextNode('aucun (la photo n\'est dans aucun album)')); return; }
      cats.forEach(function (c, i) {
        if (i) box.appendChild(document.createTextNode(', '));
        var a = document.createElement('a'); a.textContent = String(c.name || ('Album ' + c.id)).replace(/<[^>]*>/g, ''); a.href = c.page_url || ('index.php?/category/' + c.id); a.target = '_blank'; a.rel = 'noopener'; a.style.color = '#9cf'; box.appendChild(a);
      });
    };
    var editPhoto = function (id, li) {
      var E = window.OSM_GPX_EDIT; if (!E) return;
      var ov = document.createElement('div'); ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:100000;display:flex;align-items:center;justify-content:center;padding:12px;';
      var box = document.createElement('div'); box.style.cssText = 'background:#444;color:#eee;border:2px solid #ddd;border-radius:4px;padding:16px;width:min(680px,100%);max-height:100%;overflow:auto;font:14px system-ui,sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.6);';
      var ph = thumbs[id] || {};
      box.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;"><b style="font-size:1.15em;">Édition rapide</b><button type="button" data-x style="font-size:16px;cursor:pointer;">\u2715</button></div>' +
        '<div style="display:flex;gap:14px;flex-wrap:wrap;"><div style="flex:0 0 120px;"><img alt="" style="width:120px;height:120px;object-fit:cover;border:2px solid #888;"><div data-d style="margin-top:6px;font-size:.85em;line-height:1.3;opacity:.9;"></div><div data-a style="margin-top:4px;font-size:.85em;line-height:1.3;opacity:.9;"></div></div>' +
        '<div style="flex:1 1 260px;"><label style="font-weight:700;display:block;margin-bottom:4px;">Nom</label><input type="text" data-n style="width:100%;box-sizing:border-box;padding:6px;margin-bottom:12px;">' +
        '<label style="font-weight:700;display:block;margin-bottom:4px;">Description</label><textarea data-c rows="6" style="width:100%;box-sizing:border-box;padding:6px;"></textarea></div></div>' +
        '<div data-al style="margin-top:12px;font-size:.9em;line-height:1.4;"></div>' +
        '<div style="margin-top:12px;display:flex;gap:12px;align-items:center;"><button type="button" data-s style="background:#e07b22;color:#fff;border:0;padding:8px 16px;font-size:15px;cursor:pointer;">Sauvegarder</button><button type="button" data-x style="background:none;border:0;color:#ddd;font-size:15px;cursor:pointer;">\u2715 Annuler</button><span data-m style="margin-left:auto;"></span></div>' +
        (E.gid && window.OSM_GPX_PAGE_CAT ? '<div style="margin-top:14px;padding-top:10px;border-top:1px solid #777;"><button type="button" data-rm style="background:#a33;color:#fff;border:0;padding:7px 14px;font-size:14px;cursor:pointer;">\uD83D\uDDD1 Supprimer de l\'itinéraire</button> <span style="font-size:.85em;opacity:.8;">retire la photo de cet album (elle reste dans la photothèque)</span></div>' : '');
      ov.appendChild(box); document.body.appendChild(ov);
      var q = function (s) { return box.querySelector(s); }, close = function () { if (ov.parentNode) ov.parentNode.removeChild(ov); };
      if (ph.thumbnail_url) q('img').src = ph.thumbnail_url; else q('img').style.display = 'none';
      Array.prototype.forEach.call(box.querySelectorAll('[data-x]'), function (b) { b.addEventListener('click', close); });
      ov.addEventListener('mousedown', function (e) { if (e.target === ov) close(); });
      var msg = q('[data-m]'); msg.textContent = 'Chargement…';
      var call = function (params) { var fd = new FormData(); Object.keys(params).forEach(function (k) { fd.append(k, params[k]); }); return fetch(E.ws, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }); };
      call({ method: 'pwg.images.getInfo', image_id: id }).then(function (j) {
        if (!j || j.stat !== 'ok') throw new Error('lecture impossible'); q('[data-n]').value = j.result.name || ''; q('[data-c]').value = j.result.comment || ''; q('[data-d]').textContent = fmtCapture(j.result.date_creation); q('[data-a]').textContent = fmtAdded(j.result.date_available); showAlbums(q('[data-al]'), j.result.categories); msg.textContent = ''; q('[data-n]').focus();
      }).catch(function (e) { msg.textContent = 'Erreur : ' + e.message; });
      if (q('[data-rm]')) q('[data-rm]').addEventListener('click', function () {
        if (!window.confirm('Retirer cette photo de l\'album itinéraire ?\nElle reste dans la photothèque et ne sera pas remise par « Mettre à jour l\'album ».')) return;
        msg.textContent = 'Retrait en cours…';
        var fd = new FormData(); fd.append('pwg_token', E.token); fd.append('gpx', E.gid); fd.append('remove_cat', window.OSM_GPX_PAGE_CAT); fd.append('remove_id', id);
        fetch(E.album, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.text().then(function (t) { try { return JSON.parse(t); } catch (x) { throw new Error('réponse inattendue du serveur (' + r.status + ') : ' + t.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200)); } }); }).then(function (j) {
          if (!j || !j.ok) throw new Error((j && j.error) || 'échec');
          return call({ method: 'pwg.images.getInfo', image_id: id }).then(function (k) {
            q('[data-rm]').disabled = true; q('[data-s]').disabled = true; msg.textContent = '\u2713 Photo retirée de l\'itinéraire.';
            showAlbums(q('[data-al]'), k && k.stat === 'ok' ? k.result.categories : [], 'Elle se trouve désormais dans : ');
            Array.prototype.forEach.call(box.querySelectorAll('[data-x]'), function (b) { b.addEventListener('click', function () { window.location.reload(); }); });
            ov.addEventListener('mousedown', function (e) { if (e.target === ov) window.location.reload(); });
          });
        }).catch(function (e) { msg.textContent = 'Erreur : ' + e.message; });
      });
      q('[data-s]').addEventListener('click', function () {
        var n = q('[data-n]').value, c = q('[data-c]').value; msg.textContent = 'Enregistrement…';
        call({ method: 'pwg.images.setInfo', image_id: id, name: n, comment: c, single_value_mode: 'replace', pwg_token: E.token }).then(function (j) {
          if (!j || j.stat !== 'ok') throw new Error((j && j.message) || 'échec');
          var esc = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
          if (thumbs[id]) { thumbs[id].name = esc(n); thumbs[id].comment = esc(c.replace(/<[^>]*>/g, '')); }
          if (li) { var capt = li.querySelectorAll('.osmgpx-cap'); Array.prototype.forEach.call(capt, function (c0) { if (!c0.querySelector('button')) c0.parentNode.removeChild(c0); });
            var cap = document.createElement('div'); cap.className = 'osmgpx-cap'; cap.style.cssText = 'padding:4px 6px;font-size:.85em;line-height:1.3;text-align:left;word-break:break-word;';
            if (n) { var b1 = document.createElement('div'); b1.style.fontWeight = '600'; b1.textContent = n; cap.appendChild(b1); }
            var ct = c.replace(/<[^>]*>/g, ''); if (ct) { var d1 = document.createElement('div'); d1.style.opacity = '.85'; d1.textContent = ct; cap.appendChild(d1); }
            if (cap.firstChild) li.insertBefore(cap, li.lastChild); }
          close();
        }).catch(function (e) { msg.textContent = 'Erreur : ' + e.message; });
      });
    };
    // Fenêtre « Carnet de route » (administrateurs) : texte de l'étape, écrit dans le fichier GPX
    var editNote = function (i) {
      var E = window.OSM_GPX_EDIT, st = stages[i]; if (!E || !E.stages || !st) return;
      var ov = document.createElement('div'); ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:100000;display:flex;align-items:center;justify-content:center;padding:12px;';
      var box = document.createElement('div'); box.style.cssText = 'background:#444;color:#eee;border:2px solid #ddd;border-radius:4px;padding:16px;width:min(680px,100%);max-height:100%;overflow:auto;font:14px system-ui,sans-serif;box-shadow:0 6px 30px rgba(0,0,0,.6);';
      box.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;"><b style="font-size:1.15em;" data-t></b><button type="button" data-x style="font-size:16px;cursor:pointer;">\u2715</button></div>' +
        '<textarea data-c rows="9" maxlength="5000" style="width:100%;box-sizing:border-box;padding:6px;" placeholder="Carnet de route de cette étape…"></textarea>' +
        '<div style="margin-top:12px;display:flex;gap:12px;align-items:center;"><button type="button" data-s style="background:#e07b22;color:#fff;border:0;padding:8px 16px;font-size:15px;cursor:pointer;">Sauvegarder</button><button type="button" data-x style="padding:8px 14px;cursor:pointer;">Annuler</button><span data-m style="opacity:.9;"></span></div>';
      ov.appendChild(box); document.body.appendChild(ov);
      var q = function (s) { return box.querySelector(s); }, close = function () { if (ov.parentNode) ov.parentNode.removeChild(ov); };
      q('[data-t]').textContent = 'Carnet de route \u2014 ' + (st.name || ('Étape ' + (i + 1))); q('[data-c]').value = st.note || ''; q('[data-c]').focus();
      Array.prototype.forEach.call(box.querySelectorAll('[data-x]'), function (b) { b.addEventListener('click', close); });
      ov.addEventListener('mousedown', function (e) { if (e.target === ov) close(); });
      q('[data-s]').addEventListener('click', function () {
        var txt = q('[data-c]').value, msg = q('[data-m]'); msg.textContent = 'Enregistrement…';
        var fd = new FormData(); fd.append('pwg_token', E.token); fd.append('id', E.gid); fd.append('note_idx', i); fd.append('note', txt); fd.append('probe', 'a"b\'c\\d');
        fetch(E.stages, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
          if (!j || !j.ok) throw new Error((j && j.error) || 'échec');
          st.note = txt.trim(); var w = G.stagesOf(curG)[i]; if (w) w.note = st.note; close(); refresh(true);
        }).catch(function (e) { msg.textContent = 'Erreur : ' + e.message; });
      });
    };
    // Diaporama de l'étape (ou du point photos) affichée : plein écran, lecture automatique, flèches clavier, Échap pour fermer
    // Diapositive « carte » du diaporama : { all: true } = tout l'itinéraire ; { from: i, to: j } = étape précédente et étape suivante
    var mapSlide = function (host, spec, st) {
      if (!window.L || !curG) return '';
      if (!st.map) {
        st.map = L.map(host, { zoomControl: false, attributionControl: false, dragging: false, scrollWheelZoom: false, doubleClickZoom: false, boxZoom: false, keyboard: false, touchZoom: false });
        var url = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', opt = { maxZoom: 19 };
        try { map.eachLayer(function (l) { if (l instanceof L.TileLayer && l._url && /\{z\}/.test(l._url)) { url = l._url; opt = l.options; } }); } catch (e) {}
        L.tileLayer(url, opt).addTo(st.map); st.layer = L.featureGroup().addTo(st.map);
      }
      var m = st.map; m.invalidateSize(); st.layer.clearLayers();
      var pts = [], all = [];
      curG.lines.forEach(function (ln) { var ll = ln.pts.map(function (q) { return [q[0], q[1]]; }); if (ll.length > 1) { L.polyline(ll, { color: '#d32f2f', weight: 4, opacity: .85 }).addTo(st.layer); } ll.forEach(function (x) { all.push(x); }); });
      var pin = function (k, col) { return L.marker([stages[k].lat, stages[k].lng], { interactive: false, icon: L.divIcon({ className: '', iconSize: [30, 30], iconAnchor: [15, 15], html: '<div style="width:30px;height:30px;line-height:26px;text-align:center;border-radius:15px;border:2px solid #fff;background:' + col + ';color:#fff;font:700 14px system-ui,sans-serif;box-shadow:0 1px 5px rgba(0,0,0,.6);">' + (k + 1) + '</div>' }) }).addTo(st.layer); };
      var label;
      if (spec.all) { stages.forEach(function (x, k) { if (x.photos.length) { pin(k, '#1565c0'); pts.push([x.lat, x.lng]); } }); label = 'Tout l\u2019itinéraire'; if (!pts.length) pts = all; }
      else {
        stages.forEach(function (x, k) { if (x.photos.length && k !== spec.from && k !== spec.to) { L.circleMarker([x.lat, x.lng], { radius: 5, color: '#fff', weight: 1, fillColor: '#1565c0', fillOpacity: .8, interactive: false }).addTo(st.layer); } });
        pin(spec.from, '#546e7a'); pin(spec.to, '#e07b22'); pts = [[stages[spec.from].lat, stages[spec.from].lng], [stages[spec.to].lat, stages[spec.to].lng]];
        label = wordOf(spec.from) + ' (terminée) \u2192 ' + wordOf(spec.to) + ' (suivante)';
      }
      if (pts.length) { m.fitBounds(L.latLngBounds(pts), { padding: [70, 70], maxZoom: 12, animate: false }); }
      return label;
    };
    var slideshow = function (st, title, tags, opts) {
      var ids = st.photos.map(function (p) { return p[0]; }); if (!ids.length) return;
      var items = opts && opts.items ? opts.items : ids, ms = { map: null, layer: null };
      var pos = 0, timer = null, delay = 4000;
      var ov = document.createElement('div'); ov.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;box-sizing:border-box;background:#000;z-index:100001;display:flex;flex-direction:column;color:#eee;font:15px system-ui,sans-serif;';
      ov.innerHTML = '<div style="display:flex;gap:8px;align-items:center;padding:8px 12px;background:#222;flex-wrap:wrap;"><b data-t style="flex:1 1 auto;"></b><span data-n></span>' +
        '<button type="button" data-a="prev" title="Précédente (\u2190)">\u25C0</button><button type="button" data-a="play" title="Lecture / pause (espace)"></button><button type="button" data-a="next" title="Suivante (\u2192)">\u25B6</button>' +
        '<select data-d title="Durée par photo"><option value="3000">3 s</option><option value="4000" selected>4 s</option><option value="6000">6 s</option><option value="10000">10 s</option></select>' +
        '<button type="button" data-a="full" title="Plein écran">\u26F6</button><button type="button" data-a="close" title="Fermer (Échap)">\u2715</button></div>' +
        '<div style="flex:1 1 0;min-height:0;position:relative;overflow:hidden;"><img data-i alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:contain;"><div data-mp style="position:absolute;inset:0;display:none;"></div></div>' +
        '<div data-c style="flex:0 0 auto;max-height:32vh;overflow:auto;padding:8px 14px;background:#222;text-align:center;min-height:2.6em;"></div>';
      document.body.appendChild(ov);
      var q = function (k) { return ov.querySelector(k); }, img = q('[data-i]'), cap = q('[data-c]'), playing = true;
      q('[data-t]').textContent = title;      // tags (optionnel) : libellé de l'étape de chaque photo, ajouté au titre (diaporama de tout l'itinéraire)
      var show = function (i) {
        pos = (i + items.length) % items.length; var it = items[pos], isMap = typeof it === 'object', mp = q('[data-mp]');
        q('[data-n]').textContent = (pos + 1) + ' / ' + items.length; if (tags) q('[data-t]').textContent = title + ' \u2014 ' + tags[pos];
        if (isMap) {
          img.style.display = 'none'; mp.style.display = 'block'; var lab = mapSlide(mp, it, ms);
          cap.textContent = ''; var bm = document.createElement('b'); bm.textContent = 'Carte \u2014 ' + lab; cap.appendChild(bm); return;
        }
        img.style.display = ''; mp.style.display = 'none';
        var ph = thumbs[it] || {}, u = ph.thumbnail_url || '';
        var big = u.replace(/-(sq|th|2s|xs|sm|me)(\.[a-z0-9]+(\?.*)?)$/i, '-xl$2'), med = u.replace(/-(sq|th|2s|xs|sm)(\.[a-z0-9]+(\?.*)?)$/i, '-me$2'), step = 0;
        img.onerror = function () { step++; if (step === 1 && med !== big) { img.src = med; } else if (step === 2) { img.src = u; } };
        img.src = big || u;
        cap.textContent = ''; var b = document.createElement('b'); b.textContent = ph.name || ''; cap.appendChild(b);
        if (ph.comment) { var d = document.createElement('div'); d.textContent = ph.comment; cap.appendChild(d); }
        var nx = typeof items[(pos + 1) % items.length] === 'number' ? thumbs[items[(pos + 1) % items.length]] : null; if (nx && nx.thumbnail_url) { var pre = new Image(); pre.src = nx.thumbnail_url.replace(/-(sq|th|2s|xs|sm)(\.[a-z0-9]+(\?.*)?)$/i, '-me$2'); }
      };
      var stop = function () { playing = false; clearInterval(timer); q('[data-a="play"]').textContent = '\u25B6 Lecture'; };
      var play = function () { playing = true; clearInterval(timer); q('[data-a="play"]').textContent = '\u23F8 Pause'; timer = setInterval(function () { if (pos >= items.length - 1) { stop(); return; } show(pos + 1); }, delay); };
      var close = function () { clearInterval(timer); if (ms.map) { try { ms.map.remove(); } catch (e) {} } document.removeEventListener('keydown', key, true); if (document.fullscreenElement && document.exitFullscreen) { try { document.exitFullscreen(); } catch (e) {} } if (ov.parentNode) ov.parentNode.removeChild(ov); };
      var key = function (e) {
        if (e.key === 'Escape') { e.stopPropagation(); close(); } else if (e.key === 'ArrowRight') { e.preventDefault(); show(pos + 1); } else if (e.key === 'ArrowLeft') { e.preventDefault(); show(pos - 1); }
        else if (e.key === ' ') { e.preventDefault(); playing ? stop() : play(); }
      };
      document.addEventListener('keydown', key, true);
      ov.addEventListener('click', function (e) {
        var a = e.target && e.target.getAttribute && e.target.getAttribute('data-a'); if (!a) return;
        if (a === 'prev') { show(pos - 1); } else if (a === 'next') { show(pos + 1); } else if (a === 'play') { playing ? stop() : play(); }
        else if (a === 'close') close(); else if (a === 'full') { if (document.fullscreenElement) document.exitFullscreen(); else if (ov.requestFullscreen) ov.requestFullscreen(); }
      });
      q('[data-d]').addEventListener('change', function () { delay = +this.value; if (playing) play(); });
      loadThumbs(ids, function () { show(0); play(); });
    };
    var loadThumbs = function (ids, done) {      // imagettes par paquets de 100 (même service que les listes de la carte), avec cache
      var need = ids.filter(function (id) { return !thumbs[id]; });
      if (!need.length || !photoUrl) { done(); return; }
      var left = 0;
      for (var i = 0; i < need.length; i += 100) {
        left++;
        fetch(photoUrl + '?ids=' + need.slice(i, i + 100).join(',') + (window.OSM_GPX_PAGE_CAT ? '&cat_id=' + window.OSM_GPX_PAGE_CAT : ''), { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (arr) { (arr || []).forEach(function (ph) { thumbs[ph.id] = ph; }); })
          .catch(function () {})
          .then(function () { if (--left === 0) done(); });
      }
    };
    var showPhotos = function (pl) {
      zone.clearLayers();
      var dots = {};
      pl.forEach(function (p) {
        var d = L.circleMarker([p[1], p[2]], { radius: 6, color: '#fff', weight: 2, fillColor: '#ef6c00', fillOpacity: 1 });
        dots[p[0]] = d; zone.addLayer(d);
      });
      var mine = zone;
      loadThumbs(pl.map(function (p) { return p[0]; }), function () {
        pl.forEach(function (p) {
          var ph = thumbs[p[0]];
          if (!ph || !ph.thumbnail_url || !dots[p[0]] || !mine.hasLayer(dots[p[0]])) return;   // liste changée entre-temps
          mine.removeLayer(dots[p[0]]);
          var a = document.createElement('a'); a.href = ph.page_url || '#'; a.title = ph.name || '';
          a.style.cssText = 'display:block;width:46px;height:46px;border:3px solid #ef6c00;border-radius:6px;background:#fff center/cover no-repeat;box-shadow:0 1px 5px rgba(0,0,0,.5);';
          a.style.backgroundImage = 'url("' + String(ph.thumbnail_url).replace(/["\\\n]/g, '') + '")';
          var mk = L.marker([p[1], p[2]], { icon: L.divIcon({ html: a.outerHTML, className: 'osmgpx-pagephoto', iconSize: [46, 46], iconAnchor: [23, 23] }) });
          mk.on('click', function () { if (ph.page_url) window.location.href = ph.page_url; });
          mine.addLayer(mk);
        });
      });
    };
    var curList = function () { return stageMode && stages[sIdx] ? stages[sIdx].photos : (hasPages ? pagePhotos : []); };
    var refresh = function (fit) {
      var pl = curList();
      showPhotos(pl);
      var cs0 = stageMode && stages[sIdx];
      zoneBounds = pl.length ? L.latLngBounds(pl.map(function (p) { return [p[1], p[2]]; })) : (cs0 && cs0.r ? L.latLng(cs0.lat, cs0.lng).toBounds(cs0.r * 2) : null);   // étape sans photo : cadrée sur son périmètre
      zUpd();
      if (fit && zoneBounds && OSMMap.setForcedBounds) OSMMap.setForcedBounds(zoneBounds.pad(0.12));   // le cadrage final de la carte reste sur l'étape
      if (fit) fitZone();
    };

    if (hasPages || allPhotos.length > 1) {
      var tbtn = mkBtn('🗺️ Tout l’itinéraire', 'Cadrer la carte sur tout l’itinéraire');
      tbtn.addEventListener('click', function () { if (trackBounds && trackBounds.isValid()) { map.invalidateSize(); map.fitBounds(trackBounds, { padding: [30, 30], maxZoom: 16, animate: false }); } });
      if (hasPages) {
        var zlab = document.createElement('label'); zlab.style.cssText = 'margin-left:10px;cursor:pointer;';
        var zcb = document.createElement('input'); zcb.type = 'checkbox'; zcb.checked = true; zcb.style.marginRight = '4px';
        var ztxt = document.createTextNode('Photos de cette page (' + pagePhotos.length + ')');
        zlab.appendChild(zcb); zlab.appendChild(ztxt);
        var zbtn = mkBtn('🔍 Cette page', 'Cadrer la carte sur les photos de cette page');
        wrap.appendChild(zlab); wrap.appendChild(zbtn);
        zcb.addEventListener('change', function () { zoneOn = zcb.checked; if (zoneOn) zone.addTo(map); else map.removeLayer(zone); });
        zbtn.addEventListener('click', fitZone);
        if (OSMMap.setForcedBounds) OSMMap.setForcedBounds(L.latLngBounds(pagePhotos.map(function (p) { return [p[1], p[2]]; })).pad(0.12));
      }
      wrap.appendChild(tbtn);

      // ── Navigation par étapes ──
      if (allPhotos.length > 1) {
        var slab = document.createElement('label'); slab.style.cssText = 'margin-left:10px;cursor:pointer;';
        var scb = document.createElement('input'); scb.type = 'checkbox'; scb.style.marginRight = '4px';
        var slabT = document.createTextNode('Par points photos'); slab.appendChild(scb); slab.appendChild(slabT);
        var isSt = function () { return srad.value === 'gpx' && curG && G.stagesOf(curG).length > 0; };      // étapes du tracé, sinon points photos (regroupement par proximité)
        var wordOf = function (i) { return isSt() ? 'Étape ' + (i + 1) : 'Point photos ' + (i + 1); };
        var sbox = document.createElement('span'); sbox.style.cssText = 'display:none;margin-left:6px;';
        var sprev = mkBtn('◀', 'Étape précédente'), snext = mkBtn('▶', 'Étape suivante'), stxt = document.createElement('span');
        stxt.style.cssText = 'margin:0 6px;font-weight:600;';
        var srad = document.createElement('select'); srad.title = 'Distance maximale entre deux photos d’une même étape'; srad.style.marginLeft = '6px';
        var gpxOpt = document.createElement('option'); gpxOpt.value = 'gpx'; gpxOpt.textContent = 'étapes du tracé (rayons définis)'; gpxOpt.disabled = true; gpxOpt.hidden = true; srad.appendChild(gpxOpt);
        var userRad = false;
        [[500, '500 m'], [1000, '1 km'], [2000, '2 km'], [5000, '5 km'], [10000, '10 km'], [25000, '25 km']].forEach(function (x) { var o = document.createElement('option'); o.value = x[0]; o.textContent = 'rayon ' + x[1]; if (x[0] === 2000) o.selected = true; srad.appendChild(o); });
        sbox.appendChild(sprev); sbox.appendChild(stxt); sbox.appendChild(snext); sbox.appendChild(srad);
        wrap.appendChild(slab); wrap.appendChild(sbox);

        var dist = function(la1, lo1, la2, lo2) { var r = Math.PI / 180, x = Math.sin((la2 - la1) * r / 2), y = Math.sin((lo2 - lo1) * r / 2); return 12742017.6 * Math.asin(Math.sqrt(x * x + Math.cos(la1 * r) * Math.cos(la2 * r) * y * y)); };
        var buildStages = function () {
          var R = +srad.value || 2000, cur = null; stages = [];
          if (srad.value === 'gpx' && curG && G.stagesOf(curG).length) {      // étapes définies à la création du tracé
            stages = G.assignStages(curG, allPhotos, true).map(function (x) { return { name: x.name, lat: x.lat, lng: x.lng, r: x.r, note: x.note, photos: x.photos }; });
            if (window.OSM_GPX_MANUAL) stages.forEach(function (x) { x.photos.sort(function (a, b) { return a[3] - b[3]; }); });      // album en ordre manuel : les vignettes de l'étape suivent cet ordre
            return;
          }
          allPhotos.forEach(function (p) {
            if (cur && dist(cur.lat, cur.lng, p[1], p[2]) <= R) {
              cur.photos.push(p); var n = cur.photos.length; cur.lat += (p[1] - cur.lat) / n; cur.lng += (p[2] - cur.lng) / n;
            } else { cur = { lat: p[1], lng: p[2], photos: [p] }; stages.push(cur); }
          });
        };
        // Texte du carnet de route affiché pour l'étape i : à la première étape, le résumé de toutes les étapes (une par ligne) ; sinon la note de l'étape
        var carnetText = function (i) {
          if (!isSt() || !stages[i]) return '';
          var lbl = function (x, k) { return (x.name || ('Étape ' + (k + 1))); };
          if (i === 0) { var ls = []; stages.forEach(function (x, k) { if (x.note) ls.push(lbl(x, k) + ' : ' + x.note); }); return ls.length ? 'Carnet de route\n' + ls.join('\n') : ''; }
          return stages[i].note ? 'Carnet de route \u2014 ' + lbl(stages[i], i) + ' : ' + stages[i].note : '';
        };
        if (!document.getElementById('osmgpx-tip-css')) {
          var tcss = document.createElement('style'); tcss.id = 'osmgpx-tip-css';
          tcss.textContent = '.osmgpx-tip{background:#fff;color:#000;border:1px solid #999;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.4);font:13px/1.4 system-ui,sans-serif;white-space:pre-wrap;width:max-content;min-width:280px;max-width:460px;padding:8px 12px;}';
          document.head.appendChild(tcss);
        }
        var drawBadges = function () {
          badges.clearLayers();
          var cs = stages[sIdx];
          if (cs && window.OSM_GPX_EDIT) badges.addLayer(L.circle([cs.lat, cs.lng], { renderer: G.circleRenderer(map), radius: cs.r || +srad.value || 2000, color: '#d32f2f', weight: 3, fillColor: '#d32f2f', fillOpacity: 0.08, interactive: false }));   // périmètre de l'étape courante
          stages.forEach(function (st, i) {
            if (stages.length > 300 && i !== sIdx) return;
            var on = i === sIdx;
            var mk = L.marker([st.lat, st.lng], { zIndexOffset: on ? 5000 : 2000, icon: L.divIcon({ className: 'osmgpx-stage',
              html: '<div style="min-width:22px;height:22px;line-height:20px;text-align:center;border-radius:11px;border:2px solid #fff;font:700 11px system-ui,sans-serif;color:#fff;background:' + (on ? '#d32f2f' : '#1a73e8') + ';box-shadow:0 1px 4px rgba(0,0,0,.5);padding:0 3px;box-sizing:border-box;">' + (i + 1) + '</div>', iconSize: [26, 22], iconAnchor: [13, 11] }) });
            mk.on('click', function () { goStage(i); });
            mk.bindPopup('…', { minWidth: 150 });
            mk.on('popupopen', function () {      // bulle d'information : nom, nombre de photos et premières vignettes
              var box = document.createElement('div'), ids = st.photos.slice(0, 6).map(function (p) { return p[0]; });
              var h = document.createElement('b'); h.textContent = (isSt() && st.name ? st.name : wordOf(i)); box.appendChild(h);
              if (isSt() && st.note) { var nt = document.createElement('div'); nt.textContent = st.note; nt.style.cssText = 'margin:4px 0;white-space:pre-wrap;max-width:230px;max-height:140px;overflow:auto;'; box.appendChild(nt); }
              var c = document.createElement('div'); c.textContent = st.photos.length + ' photo' + (st.photos.length > 1 ? 's' : '') + (st.r ? ' — rayon ' + (st.r >= 1000 ? (st.r / 1000) + ' km' : st.r + ' m') : ''); box.appendChild(c);
              var row = document.createElement('div'); row.style.cssText = 'display:flex;gap:3px;flex-wrap:wrap;margin-top:4px;max-width:210px;'; box.appendChild(row);
              mk.setPopupContent(box);
              loadThumbs(ids, function () { ids.forEach(function (id) { var ph = thumbs[id]; if (!ph || !ph.thumbnail_url) return; var im = document.createElement('img'); im.src = ph.thumbnail_url; im.alt = ph.name || ''; im.title = ph.name || ''; im.style.cssText = 'width:64px;height:64px;object-fit:cover;border-radius:3px;'; row.appendChild(im); }); });
            });
            var tt = (isSt() && st.name ? st.name : wordOf(i)) + ' \u2014 ' + st.photos.length + ' photo' + (st.photos.length > 1 ? 's' : ''), cn = carnetText(i);
            mk.bindTooltip(cn || tt, { className: 'osmgpx-tip', direction: 'top', offset: [0, -12], opacity: 1 });      // bulle blanche au survol : carnet de route (résumé de toutes les étapes à la 1re) ; à défaut l'intitulé
            badges.addLayer(mk);
          });
        };
        // ── Vignettes de Piwigo : remplacées par celles de l'étape (le vrai balisage du thème est repris des pages de l'album) ──
        var perPage = window.OSM_GPX_PER_PAGE || 0, grid = document.querySelector('#thumbnails'), gridSave = null, gToken = 0, pageDocs = {};
        var liId = function (li) {
          var as = li.querySelectorAll('a[href]');
          for (var i = 0; i < as.length; i++) {
            var h = as[i].getAttribute('href') || '', m = h.match(/picture\.php\?\/(\d+)/) || h.match(/\/picture\/(\d+)/) || h.match(/[?&]image_id=(\d+)/) || h.match(/\/(\d+)(?:-[^\/?#]*)?\/category\//);
            if (m) return +m[1];
          }
          return 0;
        };
        var pageUrl = function (n) {      // adresse de la page n (0, 1, 2…) de vignettes de l'album
          var u = location.href.replace(/#.*$/, ''), base = u.replace(/\/start-\d+/, '');
          return n > 0 ? base.replace(/([?&][^\/]*)?$/, function (q) { return '/start-' + (n * perPage) + (q || ''); }) : base;
        };
        var getPageLis = function (n, cb) {      // { id: <li> } pour la page n
          if (pageDocs[n]) { cb(pageDocs[n]); return; }
          fetch(pageUrl(n), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (txt) {
            var d = new DOMParser().parseFromString(txt, 'text/html'), g = d.querySelector('#thumbnails'), res = { pos: [], ids: {} };
            if (g) Array.prototype.forEach.call(g.querySelectorAll(':scope > li'), function (li) { res.pos.push(li); var id = liId(li); if (id) res.ids[id] = li; });
            pageDocs[n] = res; cb(res);
          }).catch(function () { pageDocs[n] = { pos: [], ids: {} }; cb(pageDocs[n]); });
        };
        var gbar = null, gprev = null, gnext = null, zoom = 1.5, baseW = 0;
        try { var zs = parseFloat(sessionStorage.getItem('osmgpx_zoom')); if (zs >= 1 && zs <= 3) zoom = zs; } catch (e) {}
        var zst = document.createElement('style'); zst.textContent = '#thumbnails.osmgpx-zoom li{height:auto!important;max-height:none!important;float:none;display:inline-block;vertical-align:top}#thumbnails.osmgpx-zoom li *{max-height:none!important}#thumbnails.osmgpx-zoom li img{width:100%!important;height:auto!important;max-width:none!important}'; document.head.appendChild(zst);
        var applyZoom = function () {
          if (!grid) return; grid.classList.add('osmgpx-zoom');
          Array.prototype.forEach.call(grid.querySelectorAll(':scope > li'), function (li) { li.style.width = Math.round(Math.min(baseW * zoom, (grid.clientWidth || 9999) - 8)) + 'px'; });
          // vignettes nettes : à partir de 1,25× on charge la version « moyenne » (-me) de Piwigo à la place de la miniature ; repli sur l'originale en cas d'erreur
          Array.prototype.forEach.call(grid.querySelectorAll(':scope > li img'), function (im) {
            if (!im.hasAttribute('data-osmgpx-src')) { im.setAttribute('data-osmgpx-src', im.getAttribute('src') || ''); im.setAttribute('data-osmgpx-srcset', im.getAttribute('srcset') || ''); }
            var o = im.getAttribute('data-osmgpx-src'), os = im.getAttribute('data-osmgpx-srcset');
            if (zoom >= 1.25 && /-(sq|th|2s|xs|sm)\.[a-z0-9]+(\?.*)?$/i.test(o)) {
              var big = o.replace(/-(sq|th|2s|xs|sm)(\.[a-z0-9]+(\?.*)?)$/i, '-me$2');
              im.removeAttribute('srcset'); im.onerror = function () { im.onerror = null; im.src = o; };
              if (im.getAttribute('src') !== big) im.src = big;
            } else { if (im.getAttribute('src') !== o) im.src = o; if (os) im.setAttribute('srcset', os); }
          });
        };
        var setZoom = function (z) { zoom = Math.max(1, Math.min(3, z)); try { sessionStorage.setItem('osmgpx_zoom', String(zoom)); } catch (e) {} applyZoom(); };
        // Mode « Réorganiser » : vignettes déplaçables (glisser-déposer) + flèches ‹ › pour les écrans tactiles ; l'ordre est lu dans la grille à l'enregistrement
        var decorateReorder = function () {
          var lis = Array.prototype.slice.call(grid.querySelectorAll(':scope > li[data-osmid]')), dragEl = null;
          lis.forEach(function (li) {
            li.draggable = true; li.style.cursor = 'grab'; li.style.outline = '2px dashed #ef6c00'; li.style.outlineOffset = '-2px';
            Array.prototype.forEach.call(li.querySelectorAll('a'), function (a) { a.draggable = false; a.addEventListener('click', function (e) { e.preventDefault(); }); });
            var ec = li.querySelector('.osmgpx-cap button'); if (ec) ec.style.display = 'none';
            var mv = document.createElement('div'); mv.className = 'osmgpx-mv'; mv.style.cssText = 'text-align:center;padding:2px;';
            var mk = function (t, d) { var b = document.createElement('button'); b.type = 'button'; b.textContent = t; b.style.cssText = 'margin:0 3px;padding:0 8px;cursor:pointer;'; b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); var sib = d < 0 ? li.previousElementSibling : li.nextElementSibling; if (!sib || !sib.hasAttribute('data-osmid')) return; if (d < 0) grid.insertBefore(li, sib); else grid.insertBefore(sib, li); }); return b; };
            mv.appendChild(mk('\u2039', -1)); mv.appendChild(mk('\u203A', 1)); li.appendChild(mv);
            li.addEventListener('dragstart', function (e) { dragEl = li; li.style.opacity = '.4'; try { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', li.getAttribute('data-osmid')); } catch (x) {} });
            li.addEventListener('dragend', function () { li.style.opacity = ''; dragEl = null; });
            li.addEventListener('dragover', function (e) { if (!dragEl || dragEl === li) return; e.preventDefault(); });
            li.addEventListener('drop', function (e) {
              if (!dragEl || dragEl === li) return; e.preventDefault();
              var kids = Array.prototype.slice.call(grid.children), a = kids.indexOf(dragEl), b = kids.indexOf(li);
              if (a < b) grid.insertBefore(dragEl, li.nextSibling); else grid.insertBefore(dragEl, li);
            });
          });
        };
        var fillGrid = function () {
          if (!grid || !perPage) return false;
          var st = stages[sIdx]; if (!st) return true;
          if (!gbar) {      // bandeau au-dessus des vignettes : rappelle qu'elles sont celles de l'étape, et permet de revenir à la page
            gbar = document.createElement('div'); gbar.style.cssText = 'margin:8px auto;padding:6px 12px;border:1px solid #ef6c00;border-radius:6px;background:rgba(255,183,77,.18);text-align:center;font-size:0.95em;';
            var mkb = function (t, title, fn) { var b = document.createElement('button'); b.type = 'button'; b.textContent = t; b.title = title || ''; b.style.margin = '0 4px'; b.addEventListener('click', fn); return b; };
            var gt = document.createElement('span'); gt.className = 'osmgpx-gtxt';
            var gb = mkb('\u21A9', 'Retour aux vignettes de la page de l\u2019album', function () { scb.checked = false; scb.dispatchEvent(new Event('change')); }); gb.className = 'osmgpx-gb'; gb.style.marginLeft = '4px'; gb.setAttribute('aria-label', 'Retour aux vignettes de la page de l\u2019album');
            gprev = mkb('\u25C0', 'Étape précédente', function () { goStage(sIdx - 1); }); gnext = mkb('\u25B6', 'Étape suivante', function () { goStage(sIdx + 1); });
            var gm = mkb('\u2212', 'Vignettes plus petites', function () { setZoom(zoom - 0.25); }), gp = mkb('+', 'Vignettes plus grandes', function () { setZoom(zoom + 0.25); });
            var gz = document.createElement('span'); gz.style.marginLeft = '10px'; gz.className = 'osmgpx-gz'; gz.appendChild(document.createTextNode('Taille')); gz.appendChild(gm); gz.appendChild(gp);
            gbar.appendChild(gprev); gbar.appendChild(gt); gbar.appendChild(gnext); gss = mkb('\u25B6 Diaporama étape', 'Diaporama plein écran des photos de cette étape', function () { var c = stages[sIdx]; if (c) slideshow(c, (isSt() && c.name ? c.name : wordOf(sIdx)) + ' \u2014 ' + c.photos.length + ' photo' + (c.photos.length > 1 ? 's' : '')); }); gsa = mkb('\u25B6 Diaporama itinéraire', 'Diaporama plein écran de toutes les photos, étape après étape', function () {
              var all = [], tg = [], items = [], prevK = -1, withMaps = !!(curG && curG.lines && curG.lines.length && window.L);
              if (withMaps) { items.push({ all: true }); tg.push('Carte'); }
              stages.forEach(function (c, k) {
                if (!c.photos.length) return;
                var lab = (isSt() && c.name ? c.name : wordOf(k));
                if (withMaps && prevK >= 0) { items.push({ from: prevK, to: k }); tg.push('Carte'); }
                c.photos.forEach(function (ph) { all.push(ph); items.push(ph[0]); tg.push(lab); }); prevK = k;
              });
              if (all.length) slideshow({ photos: all }, 'Itinéraire \u2014 ' + all.length + ' photo' + (all.length > 1 ? 's' : ''), tg, withMaps ? { items: items } : null); });
            gsa.className = 'osmgpx-gsa'; gbar.appendChild(gz); gbar.appendChild(gss); gbar.appendChild(gsa); gbar.appendChild(gb); grid.parentNode.insertBefore(gbar, grid);
          }
          if (!baseW) { var l0 = grid.querySelector(':scope > li'); baseW = l0 ? l0.getBoundingClientRect().width : 0; if (!baseW) baseW = 220; }
          gprev.disabled = sIdx <= 0; gnext.disabled = sIdx >= stages.length - 1;
          if (!gnoteBtn && window.OSM_GPX_EDIT && window.OSM_GPX_EDIT.stages && isSt()) {      // administrateurs : édition du carnet de route de l'étape affichée
            gnoteBtn = document.createElement('button'); gnoteBtn.type = 'button'; gnoteBtn.textContent = '\u270F\uFE0F Carnet de route'; gnoteBtn.title = 'Écrire ou modifier le carnet de route de cette étape'; gnoteBtn.style.margin = '0 4px 0 10px';
            gnoteBtn.addEventListener('click', function () { editNote(sIdx); }); gbar.insertBefore(gnoteBtn, gbar.querySelector('.osmgpx-gtxt').nextSibling.nextSibling);
          }
          if (!gupBtn && window.OSM_GPX_EDIT && window.OSM_GPX_EDIT.stages && window.OSM_GPX_PAGE_CAT) {      // administrateurs : ajoute à l'album les photos arrivées depuis sa création
            gupBtn = document.createElement('button'); gupBtn.type = 'button'; gupBtn.textContent = '\uD83D\uDD04'; gupBtn.setAttribute('aria-label', 'Mettre à jour l\'album'); gupBtn.title = 'Mettre à jour l\'album : ajouter à cet album les photos proches du tracé arrivées depuis sa création';
            gupBtn.style.margin = '0 4px';
            gupBtn.addEventListener('click', function () {
              var E = window.OSM_GPX_EDIT;
              var ov = document.createElement('div'); ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:100000;display:flex;align-items:center;justify-content:center;padding:12px;';
              var box = document.createElement('div'); box.style.cssText = 'background:#444;color:#eee;border:2px solid #ddd;border-radius:4px;padding:16px;width:min(520px,100%);max-height:100%;overflow:auto;font:14px system-ui,sans-serif;box-shadow:0 6px 30px rgba(0,0,0,.6);';
              box.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;"><b style="font-size:1.15em;">🔄 Mettre à jour l\'album</b><button type="button" data-x style="font-size:16px;cursor:pointer;">✕</button></div>' +
                '<p style="margin:0 0 10px;">Les photos proches du tracé qui ne sont pas encore dans cet album y seront ajoutées ; aucune photo n\'est retirée.</p>' +
                '<label style="display:block;margin-bottom:8px;"><input type="checkbox" data-all checked> Mettre à jour quelle que soit la date de capture ou d\'ajout</label>' +
                '<div data-per style="display:none;margin-bottom:8px;">' +
                '<div style="margin-bottom:6px;"><select data-t style="width:100%;padding:4px;"><option value="added">Date d\'ajout dans la photothèque</option><option value="taken">Date de capture (prise de vue)</option></select></div>' +
                '<div>Entre le <input type="text" data-f placeholder="jj/mm/aaaa" maxlength="10" inputmode="numeric" size="10"> et le <input type="text" data-e placeholder="jj/mm/aaaa" maxlength="10" inputmode="numeric" size="10"></div></div>' +
                '<div data-m style="min-height:1.3em;margin:6px 0;"></div>' +
                '<div style="display:flex;gap:12px;"><button type="button" data-s style="background:#e07b22;color:#fff;border:0;padding:8px 16px;font-size:15px;cursor:pointer;">✓ Mettre à jour</button><button type="button" data-x style="padding:8px 14px;cursor:pointer;">Annuler</button></div>';
              ov.appendChild(box); document.body.appendChild(ov);
              var q = function (x) { return box.querySelector(x); }, close = function () { if (ov.parentNode) ov.parentNode.removeChild(ov); };
              Array.prototype.forEach.call(box.querySelectorAll('[data-x]'), function (b) { b.addEventListener('click', close); });
              ov.addEventListener('mousedown', function (e) { if (e.target === ov) close(); });
              q('[data-all]').addEventListener('change', function () { q('[data-per]').style.display = q('[data-all]').checked ? 'none' : ''; });
              q('[data-s]').addEventListener('click', function () {
                var pd = function (v) { var m = /^\s*(\d{1,2})[\/.\-\s](\d{1,2})[\/.\-\s](\d{4})\s*$/.exec(v || ''); if (!m) return null; var d = +m[1], mo = +m[2], y = +m[3], t = new Date(y, mo - 1, d); if (t.getFullYear() !== y || t.getMonth() !== mo - 1 || t.getDate() !== d) return null; return y + '-' + (mo < 10 ? '0' : '') + mo + '-' + (d < 10 ? '0' : '') + d; }, all = q('[data-all]').checked, rf = q('[data-f]').value.trim(), re2 = q('[data-e]').value.trim(), f = all || !rf ? '' : pd(rf), e2 = all || !re2 ? '' : pd(re2), msg = q('[data-m]');
                if (!all && ((rf && !f) || (re2 && !e2))) { msg.textContent = '\u2717 Date invalide : utilisez le format jj/mm/aaaa.'; return; }
                if (!all && !f && !e2) { msg.textContent = '✗ Indiquez au moins une date.'; return; }
                if (!all && f && e2 && f > e2) { msg.textContent = '✗ La date de début est postérieure à la date de fin.'; return; }
                msg.textContent = 'Mise à jour en cours…'; q('[data-s]').disabled = true; gupBtn.disabled = true; gupBtn.textContent = '⏳';
                var fd = new FormData(); fd.append('pwg_token', E.token); fd.append('gpx', E.gid); fd.append('update_cat', window.OSM_GPX_PAGE_CAT);
                if (!all) { fd.append('dtype', q('[data-t]').value); fd.append('dfrom', f); fd.append('dto', e2); }
                fetch(E.album, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
                  if (!j || !j.ok) throw new Error((j && j.error) || 'échec');
                  gupBtn.disabled = false; gupBtn.textContent = '🔄';
                  if (j.added > 0) { window.alert(j.added + ' photo' + (j.added > 1 ? 's' : '') + ' ajoutée' + (j.added > 1 ? 's' : '') + ' (' + j.already + ' déjà présente' + (j.already > 1 ? 's' : '') + ').'); window.location.reload(); }
                  else { msg.textContent = '✓ Aucune photo à ajouter (' + j.already + ' déjà présente' + (j.already > 1 ? 's' : '') + ').'; q('[data-s]').disabled = false; }
                }).catch(function (er) { gupBtn.disabled = false; gupBtn.textContent = '🔄'; q('[data-s]').disabled = false; msg.textContent = '✗ Erreur : ' + er.message; });
              });
            });
            gbar.appendChild(gupBtn);
          }
          if (!gro && window.OSM_GPX_EDIT && window.OSM_GPX_EDIT.gid && window.OSM_GPX_PAGE_CAT) {      // administrateurs : change l'ordre des photos de l'étape (ordre manuel de l'album)
            gro = document.createElement('button'); gro.type = 'button'; gro.style.margin = '0 4px'; gro.className = 'osmgpx-gro';
            groC = document.createElement('button'); groC.type = 'button'; groC.textContent = '\u2715 Annuler'; groC.style.margin = '0 4px'; groC.style.display = 'none';
            gro.addEventListener('click', function () {
              var E = window.OSM_GPX_EDIT;
              if (!reorder) {
                if (stages[sIdx] && stages[sIdx].photos.length < 2) { window.alert('Il faut au moins deux photos dans l\'étape pour changer leur ordre.'); return; }
                reorder = true; reorderIdx = sIdx; fillGrid(); return;
              }
              var ids = Array.prototype.map.call(grid.querySelectorAll(':scope > li[data-osmid]'), function (li) { return li.getAttribute('data-osmid'); });
              var send = function (manual) {
                gro.disabled = true; gro.textContent = '\u23F3 Enregistrement…';
                var fd = new FormData(); fd.append('pwg_token', E.token); fd.append('gpx', E.gid); fd.append('reorder_cat', window.OSM_GPX_PAGE_CAT); fd.append('ids', ids.join(','));
                if (manual) fd.append('set_manual', '1');
                fetch(E.album, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.text().then(function (t) { try { return JSON.parse(t); } catch (x) { throw new Error('réponse inattendue du serveur (' + r.status + ') : ' + t.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200)); } }); }).then(function (j) {
                  if (j && !j.ok && j.error === 'manual_required') {
                    gro.disabled = false; gro.textContent = '\u2713 Enregistrer l\'ordre';
                    if (window.confirm('Cet album n\'est pas trié en « Ordre manuel » : l\'ordre enregistré serait ignoré par Piwigo.\nPasser l\'album en ordre manuel (Gérer l\'album → Ordre des photos) et enregistrer ?')) send(true);
                    return;
                  }
                  if (!j || !j.ok) throw new Error((j && j.error) || 'échec');
                  window.location.reload();
                }).catch(function (e) { gro.disabled = false; gro.textContent = '\u2713 Enregistrer l\'ordre'; window.alert('Enregistrement impossible : ' + e.message); });
              };
              send(false);
            });
            groC.addEventListener('click', function () { reorder = false; fillGrid(); });
          }
          if (gro) { gro.style.display = (stages[sIdx] && stages[sIdx].photos.length > 1) ? '' : 'none'; gro.textContent = reorder ? '\u2713 Enregistrer l\'ordre' : '\u2195 Réorganiser'; gro.title = reorder ? 'Enregistrer le nouvel ordre des photos de cette étape dans l\'album' : 'Changer l\'ordre des photos de cette étape (glisser-déposer) : ordre manuel de l\'album'; groC.style.display = reorder ? '' : 'none'; if (reorder && reorderIdx !== sIdx) { reorder = false; gro.textContent = '\u2195 Réorganiser'; groC.style.display = 'none'; } }
          if (gnoteBtn) gnoteBtn.style.display = isSt() ? '' : 'none';
          if (!gnote) { gnote = document.createElement('div'); gnote.className = 'osmgpx-note'; gnote.style.cssText = 'margin-top:6px;padding-top:6px;border-top:1px dashed #ef6c00;text-align:left;white-space:pre-wrap;font-style:normal;'; gbar.appendChild(gnote); }
          [gnoteBtn, gprev, gbar.querySelector('.osmgpx-gtxt'), gnext, gbar.querySelector('.osmgpx-gz'), gss, gbar.querySelector('.osmgpx-gsa'), gro, groC, gupBtn, gbar.querySelector('.osmgpx-gb'), gnote].forEach(function (x) { if (x) gbar.appendChild(x); });      // ordre : Carnet de route, vignettes étape n/N, Taille, Diaporama, mise à jour, retour, texte du carnet
          if (gss) gss.textContent = isSt() ? '\u25B6 Diaporama étape' : '\u25B6 Diaporama point';
          var gl = carnetText(sIdx);
          gnote.textContent = gl; gnote.style.display = gnote.textContent ? '' : 'none';      // carnet de route de l'étape
          gbar.style.display = ''; gbar.querySelector('.osmgpx-gtxt').textContent = (isSt() ? 'Vignettes étape ' : 'Vignettes point photos ') + (sIdx + 1) + '/' + stages.length + ' \u2014 ' + st.photos.length + ' photo' + (st.photos.length > 1 ? 's' : '');
          if (!st.photos.length) { gToken++; grid.innerHTML = '<li style="list-style:none;padding:16px;opacity:.8;">Aucune photo dans le périmètre de cette étape (rayon ' + (st.r >= 1000 ? (st.r / 1000) + ' km' : st.r + ' m') + ').</li>'; grid.style.opacity = ''; return true; }
          var t = ++gToken, pages = {};
          st.photos.forEach(function (p) { pages[Math.floor((p[3] || 0) / perPage)] = 1; });
          var keys = Object.keys(pages), left = keys.length, merged = {}, byPos = {};
          grid.style.opacity = '.5';
          keys.forEach(function (n) { getPageLis(+n, function (m2) {
            for (var k in m2.ids) merged[k] = m2.ids[k];
            m2.pos.forEach(function (li, i) { byPos[(+n) * perPage + i] = li; });   // position dans l'album : indépendant du format des liens du thème
            if (--left > 0 || t !== gToken) return;
            // vignette du thème : par numéro de photo si le lien est reconnu, sinon par position dans l'album
            var pick = function (p) { var li = merged[p[0]]; if (li) return li; li = byPos[p[3]]; var id = li ? liId(li) : 0; return (li && (!id || id === p[0])) ? li : null; };
            var miss = st.photos.map(function (p) { return p[0]; });   // toutes : on a aussi besoin du titre et du descriptif
            loadThumbs(miss, function () {
            if (t !== gToken) return;
            var frag = document.createDocumentFragment();
            st.photos.forEach(function (p) {
              var li = pick(p);
              if (li) { li = document.importNode(li, true); }
              else {      // repli : vignette simple construite avec les données de la carte
                var ph = thumbs[p[0]]; if (!ph) return;
                li = document.createElement('li'); li.style.cssText = 'list-style:none;display:inline-block;margin:4px;vertical-align:top;'; var a = document.createElement('a'); a.href = ph.page_url || '#'; var im = document.createElement('img');
                im.src = ph.thumbnail_url || ''; im.alt = ph.name || ''; im.style.maxWidth = '100%'; a.appendChild(im); li.appendChild(a);
              }
              // titre et descriptif sous la vignette (sans doublon si le thème les affiche déjà)
              var phc = thumbs[p[0]];
              if (window.OSM_GPX_EDIT) {      // administrateurs : petit bouton « modifier » sous la vignette
                var ecap = document.createElement('div'); ecap.className = 'osmgpx-cap'; ecap.style.cssText = 'text-align:left;padding:2px 6px;';
                var eb = document.createElement('button'); eb.type = 'button'; eb.textContent = '\u270F\uFE0F Éditer'; eb.title = 'Éditer le titre et le descriptif de la photo'; eb.style.cssText = 'font-size:.75em;padding:1px 6px;cursor:pointer;';
                eb.addEventListener('click', function (ev) { ev.preventDefault(); ev.stopPropagation(); editPhoto(p[0], li); });
                ecap.appendChild(eb); li.appendChild(ecap);
              }
              if (phc && (phc.name || phc.comment)) {
                var txt = (li.textContent || '').replace(/\s+/g, ' '), un = function (h) { return new DOMParser().parseFromString(String(h), 'text/html').body.textContent; };      // analyse inerte : aucun script ni gestionnaire d'événement exécuté
                var tn = un(phc.name || ''), tc = un(phc.comment || '');
                var cap = document.createElement('div'); cap.className = 'osmgpx-cap'; cap.style.cssText = 'padding:4px 6px;font-size:.85em;line-height:1.3;text-align:left;word-break:break-word;';
                if (tn && txt.indexOf(tn) < 0) { var b = document.createElement('div'); b.style.fontWeight = '600'; b.textContent = tn; cap.appendChild(b); }
                if (tc && txt.indexOf(tc) < 0) { var d2 = document.createElement('div'); d2.style.opacity = '.85'; d2.textContent = tc; cap.appendChild(d2); }
                if (cap.firstChild) li.appendChild(cap);
              }
              li.setAttribute('data-osmid', p[0]);
              Array.prototype.forEach.call(li.querySelectorAll('img[data-src]'), function (im) { im.src = im.getAttribute('data-src'); });
              Array.prototype.forEach.call(li.querySelectorAll('img[data-srcset]'), function (im) { im.srcset = im.getAttribute('data-srcset'); });
              frag.appendChild(li);
            });
            grid.innerHTML = ''; grid.appendChild(frag); grid.style.opacity = ''; applyZoom();
            if (reorder && reorderIdx === sIdx) decorateReorder();
            });
          }); });
          return true;
        };
        var renderStrip = function () {
          if (!strip || (grid && perPage)) return;
          strip.innerHTML = '';
          var st = stages[sIdx]; if (!st) return;
          var my = st, cells = {};
          st.photos.forEach(function (p) {
            var c = document.createElement('a'); c.style.cssText = 'flex:0 0 auto;width:96px;height:96px;border-radius:4px;background:#ddd center/cover no-repeat;border:2px solid #ef6c00;box-sizing:border-box;';
            strip.appendChild(c); cells[p[0]] = c;
          });
          loadThumbs(st.photos.map(function (p) { return p[0]; }), function () {
            if (stages[sIdx] !== my) return;
            my.photos.forEach(function (p) { var ph = thumbs[p[0]], c = cells[p[0]]; if (!ph || !c) return;
              if (ph.page_url) c.href = ph.page_url; c.title = ph.name || '';
              if (ph.thumbnail_url) c.style.backgroundImage = 'url("' + String(ph.thumbnail_url).replace(/["\\\n]/g, '') + '")'; });
          });
        };
        var upd = function () {
          if (!stageMode) return;
          var st = stages[sIdx];
          stxt.textContent = (isSt() ? 'Étape ' : 'Point photos ') + (sIdx + 1) + '/' + stages.length + (st ? ' (' + st.photos.length + ' photo' + (st.photos.length > 1 ? 's' : '') + ')' : '');
          sprev.disabled = sIdx <= 0; snext.disabled = sIdx >= stages.length - 1;
          drawBadges(); renderStrip(); fillGrid();
        };
        var skey = 'osmgpx_stage_' + (window.OSM_GPX_PAGE_CAT || 0);
        var saveState = function () { try { if (stageMode && stages[sIdx]) sessionStorage.setItem(skey, JSON.stringify({ r: srad.value, u: userRad ? 1 : 0, first: stages[sIdx].photos.length ? stages[sIdx].photos[0][0] : 0, idx: sIdx, href: location.href.replace(/#.*$/, '') })); } catch (e) {} };
        var upd0 = upd; upd = function () { upd0(); saveState(); };
        zUpd = upd;
        var goStage = function (i) { if (i < 0 || i >= stages.length) return; sIdx = i; refresh(true); };
        sprev.addEventListener('click', function () { goStage(sIdx - 1); });
        snext.addEventListener('click', function () { goStage(sIdx + 1); });
        srad.addEventListener('change', function () { userRad = true; slabT.nodeValue = isSt() ? 'Par étapes' : 'Par points photos'; buildStages(); sIdx = 0; refresh(true); });
        // Un tracé créé avec des étapes (rayon propre à chacune) : ces étapes remplacent le regroupement par proximité
        onGpxLoaded = function () {
          var has = !!(curG && G.stagesOf(curG).length);
          gpxOpt.disabled = !has; gpxOpt.hidden = !has;
          if (!has) { if (srad.value === 'gpx') srad.value = '2000'; }
          else if (!userRad) srad.value = 'gpx';
          slabT.nodeValue = isSt() ? 'Par étapes' : 'Par points photos';
          if (curG && !stageMode && !autoDone && window.OSM_GPX_ALBUM_PHOTOS && window.OSM_GPX_ALBUM_PHOTOS.length) {      // album lié à un tracé : « par étapes » ou « par points photos » (tracé sans étapes) coché d emblée
            autoDone = true; var off = false; try { off = sessionStorage.getItem(skey + '_off') === '1'; } catch (e) {}
            if (!off) { scb.checked = true; scb.dispatchEvent(new Event('change')); return; }
          }
          if (stageMode) {
            var keep = stages[sIdx] && stages[sIdx].photos.length ? stages[sIdx].photos[0][0] : 0;
            buildStages(); sIdx = 0;
            stages.forEach(function (st, i) { if (st.photos.some(function (p) { return p[0] === keep; })) sIdx = i; });
            refresh(true);
          }
        };
        scb.addEventListener('change', function () {
          stageMode = scb.checked; if (!stageMode) { try { sessionStorage.removeItem(skey); sessionStorage.setItem(skey + '_off', '1'); } catch (e) {} } else { try { sessionStorage.removeItem(skey + '_off'); } catch (e) {} } sbox.style.display = stageMode ? 'inline' : 'none';
          if (stageMode) {
            if (grid && perPage && gridSave === null) gridSave = grid.innerHTML;
            if (!strip && !(grid && perPage)) {
              strip = document.createElement('div'); strip.id = 'osmgpx-strip';
              strip.style.cssText = 'display:flex;gap:6px;overflow-x:auto;padding:8px 10px;background:#f5f7f9;border-top:1px solid #ddd;';
              var cont = document.getElementById('osm-map-container'); if (cont) cont.appendChild(strip);
            }
            if (strip) strip.style.display = 'flex';
            buildStages();
            var wasRestored = !!restoreFirst || restoreIdx >= 0;
            var first = restoreFirst || (hasPages ? pagePhotos[0][0] : (allPhotos[0] || [0])[0]);   // étape précédemment affichée, sinon celle de la page
            restoreFirst = 0;
            sIdx = 0; stages.forEach(function (st, i) { if (st.photos.some(function (p) { return p[0] === first; })) sIdx = i; });
            if (restoreIdx >= 0 && restoreIdx < stages.length) sIdx = restoreIdx; restoreIdx = -1;
            // première page de l'album (ou album d'une seule page) et pas de retour sur une étape mémorisée : on commence à la première étape du parcours,
            // même si l'album est trié autrement (par date décroissante, par exemple, la première vignette serait celle de la dernière étape)
            if (!wasRestored && (!hasPages || (+pagePhotos[0][3] || 0) === 0)) sIdx = 0;
            if (!map.hasLayer(zone)) zone.addTo(map);
            badges.addTo(map);
            refresh(true);
          } else {
            if (strip) strip.style.display = 'none';
            if (gbar) gbar.style.display = 'none';
            gToken++; if (grid && gridSave !== null) { grid.innerHTML = gridSave; grid.style.opacity = ''; grid.classList.remove('osmgpx-zoom'); gridSave = null; }
            map.removeLayer(badges); badges.clearLayers();
            refresh(false);
            if (!zoneOn) map.removeLayer(zone);
            if (zoneBounds) fitZone();
          }
        });
      }
      if (hasPages) { zone.addTo(map); refresh(false); }
      // Le mode « Par étapes » est mémorisé (par album, le temps de la session) : il survit au rechargement de la page
      // (clic sur une vignette puis retour, pagination…).
      try {
        var sv = allPhotos.length > 1 && JSON.parse(sessionStorage.getItem('osmgpx_stage_' + (window.OSM_GPX_PAGE_CAT || 0)) || 'null');
        var navT = 'navigate'; try { navT = (performance.getEntriesByType('navigation')[0] || {}).type || 'navigate'; } catch (e) {}
        var keepStage = navT === 'reload' || navT === 'back_forward';      // une ouverture « neuve » de l'album repart de la première étape
        if (sv && (sv.first || sv.idx >= 0)) { restoreFirst = keepStage && (sv.href === location.href.replace(/#.*$/, '') || !hasPages) ? sv.first : 0; restoreIdx = keepStage && !sv.first ? (sv.idx | 0) : -1; if (sv.u && sv.r) { srad.value = String(sv.r); userRad = true; } scb.checked = true; scb.dispatchEvent(new Event('change')); }
      } catch (e) {}
    }

    // Placé avant le choix du fond de carte (sinon à la fin des contrôles)
    var anchor = document.querySelector('.osm-basemap-group'), box = document.querySelector('.osm-controls');
    if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(wrap, anchor);
    else if (box) box.appendChild(wrap);
    else return;

    sel.addEventListener('change', function () {
      var id = sel.value, t = ++token;
      document.body.classList.toggle('osmgpx-a', !!id);   // « Créer album » de la carte générale masqué (il prendrait toute la carte) ; utiliser la carte GPX
      group.clearLayers(); info.textContent = ''; curG = null; onGpxLoaded();
      if (!id) return;
      var item = list.filter(function (x) { return x.id === id; })[0];
      if (!item) return;
      info.textContent = '…';
      fetch(item.url, { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function (txt) {
          if (t !== token) return;
          var g = G.parse(txt);
          if (!g.lines.length && !g.wpts.length) throw new Error('GPX vide');
          curG = g; onGpxLoaded();
          var b = G.drawInto(group, g, map), s = G.stats(g), parts = [];
          if (s.dist > 0) parts.push(G.fmt(s.dist / 1000, 1) + ' km');
          if (s.asc > 0) parts.push('D+ ' + G.fmt(s.asc, 0) + ' m');
          info.textContent = parts.join(' · ');
          trackBounds = b.isValid() ? b : null;
          if (zoneBounds) { fitZone(); } else if (b.isValid()) { if (OSMMap.setExtraBounds) OSMMap.setExtraBounds(b); map.fitBounds(b, { padding: [30, 30], maxZoom: 16 }); }
        })
        .catch(function (e) { if (t === token) info.textContent = 'Erreur : ' + e.message; });
    });
    // Ajout d'un tracé créé sur la carte (outil « Itinéraire » des administrateurs) : il devient le tracé affiché
    window.OSMGPXOverlay = { add: function (item) {
      list.push(item);
      var o = document.createElement('option'); o.value = item.id; o.textContent = item.title; sel.appendChild(o);
      sel.value = item.id; sel.dispatchEvent(new Event('change'));
    } };
    // Carte d'un album lié à un tracé : carte plus haute d'office (70 % de la fenêtre) + bouton « Agrandir »
    if (window.OSM_GPX_AUTO) {
      var mapEl = document.getElementById('osm-map'), big = true;   // grande taille par défaut
      // Largeur / centrage : par défaut inchangés ; en mode « Agrandir », la carte est centrée sur la grille de vignettes
      // (à défaut sur la fenêtre) et peut déborder de la colonne du thème (94 % de la fenêtre, 1200 px au maximum).
      var place = function (wr) {
        wr.style.position = ''; wr.style.left = ''; wr.style.transform = ''; wr.style.width = ''; wr.style.maxWidth = ''; wr.style.boxSizing = '';
        if (!big) return;
        var vw = document.documentElement.clientWidth, w = Math.min(Math.round(vw * 0.94), 1200);
        wr.style.width = w + 'px'; wr.style.maxWidth = 'none'; wr.style.boxSizing = 'border-box'; wr.style.position = 'relative';
        var th = document.querySelector('#thumbnails, ul.thumbnails, #content .thumbnails');
        var cx = vw / 2;
        if (th) { var tr = th.getBoundingClientRect(); if (tr.width > 100) cx = tr.left + tr.width / 2; }
        var r = wr.getBoundingClientRect();            // position actuelle (sans décalage)
        wr.style.left = Math.round(cx - w / 2 - r.left) + 'px';
      };
      window.addEventListener('resize', function () { if (big) setH(); });
      var setH = function () {
        if (!mapEl) return;
        var h = big ? Math.max(600, Math.round(window.innerHeight * 0.85)) + 'px' : Math.max(520, Math.round(window.innerHeight * 0.7)) + 'px';
        mapEl.style.height = h;
        if (mapEl.parentNode && mapEl.parentNode.classList.contains('osm-body')) mapEl.parentNode.style.height = h;   // map.js fixe aussi la hauteur du conteneur
        var pn = document.getElementById('osm-panel'); if (pn) pn.style.maxHeight = h;
        // Largeur : inchangée par défaut ; en mode « Agrandir », la carte sort de la colonne du thème (94 % de la fenêtre, 1200 px au maximum)
        var wr = document.getElementById('osm-map-container');
        if (wr) { place(wr); }
        map.invalidateSize();
        if (zoneBounds) fitZone();
      };
      var hb = document.createElement('button'); hb.type = 'button'; hb.style.marginLeft = '6px';
      var lab = function () { hb.textContent = big ? '\u2922 Réduire' : '\u2922 Agrandir'; hb.title = 'Agrandir / réduire la hauteur de la carte'; };
      lab(); wrap.appendChild(hb);
      hb.addEventListener('click', function () {
        big = !big; lab(); setH();
        if (big && mapEl.scrollIntoView) mapEl.scrollIntoView({ block: 'start', behavior: 'smooth' });
      });
      setH();
    }
    // Carte d'un album lié à un tracé : le tracé est affiché d'office
    if (window.OSM_GPX_AUTO && list.some(function (x) { return x.id === window.OSM_GPX_AUTO; })) {
      sel.value = window.OSM_GPX_AUTO;
      sel.dispatchEvent(new Event('change'));
    }
  });
})();
