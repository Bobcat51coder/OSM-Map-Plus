<?php
/*
 * This file is part of OSM Map Plus (GPL-2.0-or-later).
 * Onglet « Affichage par album » : état et réglage de l'affichage de la carte pour chaque album.
 */
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');
check_status(ACCESS_ADMINISTRATOR);
include_once(dirname(__FILE__) . '/../include/admin_tabs.inc.php');
global $conf, $template;

$page['title'] = 'OSM Map Plus';
if (!headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate'); header('Pragma: no-cache'); }

// Réglages généraux utilisés par le bloc (mêmes valeurs que sur la page Paramètres)
$osm_position      = (isset($conf['osm_map_position']) && in_array($conf['osm_map_position'], array('top', 'bottom', 'none'), true)) ? $conf['osm_map_position'] : 'bottom';
$osm_position_home = (isset($conf['osm_map_position_home']) && in_array($conf['osm_map_position_home'], array('top', 'bottom', 'none'), true)) ? $conf['osm_map_position_home'] : '';
$osm_native_active = isset($GLOBALS['pwg_loaded_plugins']['piwigo-openstreetmap']);

ob_start();
?>

<div class="titrePage">
  <h2>OSM Map Plus &mdash; Affichage par album <span style="font-size:0.6em;font-weight:normal;color:#888;margin-left:12px;">v<?= OSM_MAP_VERSION ?></span></h2>
</div>
<?= osmme_admin_tabs('albums') ?>

<style>
#osm-admin-wrap { max-width:860px; margin:0 auto; padding:0 20px 40px 20px; box-sizing:border-box; }
.osm-admin-section { background:#fff; border:1px solid #d0d0d0; border-radius:4px; margin-bottom:20px; padding:0; }
.osm-admin-section h3 { margin:0; padding:10px 16px; background:#f5f5f5; border-bottom:1px solid #d0d0d0; font-size:1rem; border-radius:4px 4px 0 0; }
</style>

<div id="osm-admin-wrap">
<?php
// ── État de l'affichage de la carte par album ───────────────────────────
$osmme_cats = array();   // id => nom complet (« Parent / Enfant »)
$osmme_q = pwg_query('SELECT id, name, uppercats FROM ' . CATEGORIES_TABLE);
$osmme_raw = array();
while ($r = pwg_db_fetch_assoc($osmme_q)) { $osmme_raw[(int)$r['id']] = $r; }
foreach ($osmme_raw as $id => $r) {
    $parts = array();
    foreach (explode(',', $r['uppercats']) as $u) { $u = (int)$u; if (isset($osmme_raw[$u])) $parts[] = $osmme_raw[$u]['name']; }
    $osmme_cats[$id] = implode(' / ', $parts);
}
asort($osmme_cats, SORT_NATURAL | SORT_FLAG_CASE);
$osmme_over = osmme_album_positions();
$osmme_sub  = osmme_album_subflags();
// tri par nom d'album (les albums supprimés à la fin)
uksort($osmme_over, function ($a, $b) use ($osmme_cats) {
    $na = isset($osmme_cats[(int)$a]) ? $osmme_cats[(int)$a] : "\xff" . $a;
    $nb = isset($osmme_cats[(int)$b]) ? $osmme_cats[(int)$b] : "\xff" . $b;
    return strnatcasecmp($na, $nb);
});
$osmme_lbl  = array('top' => 'En haut', 'bottom' => 'En bas', 'none' => 'Pas d\'affichage');
$osmme_cnt  = array('top' => 0, 'bottom' => 0, 'none' => 0);
foreach ($osmme_over as $cid => $v) { if (isset($osmme_cnt[$v]) && isset($osmme_cats[(int)$cid])) $osmme_cnt[$v]++; }
$osmme_nb_over = array_sum($osmme_cnt);
// Albums sans réglage propre qui héritent d'un parent dont la case « sous-albums » est cochée : id => id du parent
$osmme_inh = array();
foreach ($osmme_raw as $id => $r) {
    if (isset($osmme_over[$id]) && in_array($osmme_over[$id], array('top','bottom','none','general'), true)) continue;
    foreach (array_reverse(array_map('intval', explode(',', $r['uppercats']))) as $aid) {
        if ($aid === $id || $aid <= 0) continue;
        if (!empty($osmme_sub[$aid]) && isset($osmme_over[$aid]) && in_array($osmme_over[$aid], array('top','bottom','none'), true)) { $osmme_inh[$id] = $aid; break; }
    }
}
$osmme_inhcnt = array();   // id parent => nombre d'albums qui en héritent
foreach ($osmme_inh as $aid) { $osmme_inhcnt[$aid] = (isset($osmme_inhcnt[$aid]) ? $osmme_inhcnt[$aid] : 0) + 1; }
uksort($osmme_inh, function ($a, $b) use ($osmme_cats) { return strnatcasecmp($osmme_cats[$a], $osmme_cats[$b]); });
$osmme_nb_follow = max(0, count($osmme_cats) - $osmme_nb_over - count($osmme_inh));
$osmme_tok = get_pwg_token();
$osmme_ep  = get_root_url() . 'plugins/osm_map/osmme-albumpos.php';
?>
<div class="osm-admin-section" id="osmme-albstate">
  <h3>🗂️ Affichage de la carte par album</h3>
  <div style="padding:14px 16px;">
    <p style="margin:0 0 10px;">
      Réglage général : <strong><?= $osmme_lbl[$osm_position] ?></strong><?= ($osm_native_active && $osm_position === 'top') ? ' <em>(traité comme « En bas » : piwigo-openstreetmap est actif)</em>' : '' ?>.
      <?php if ($osm_position_home !== ''): ?>Page d'accueil : <strong><?= $osmme_lbl[$osm_position_home] ?></strong>. <?php endif ?>
      <strong><?= $osmme_nb_follow ?></strong> album(s) le suivent.
      <?php if ($osmme_inh): ?><strong><?= count($osmme_inh) ?></strong> album(s) héritent du réglage d'un parent.<?php endif ?>
      <strong><?= $osmme_nb_over ?></strong> album(s) ont un réglage propre :
      <?= $osmme_cnt['top'] ?> en haut · <?= $osmme_cnt['bottom'] ?> en bas · <?= $osmme_cnt['none'] ?> sans carte.
    </p>

    <table class="osmme-albtbl" style="width:100%;border-collapse:collapse;">
      <thead><tr><th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Album</th><th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;width:230px;">Affichage</th><th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Appliquer aux sous-albums</th><th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Supprimer le réglage</th></tr></thead>
      <tbody id="osmme-albrows">
      <?php foreach ($osmme_over as $cid => $v): if (!in_array($v, array('top','bottom','none','general'), true)) continue; if ($v === 'general' && !isset($osmme_cats[(int)$cid])) continue; ?>
        <tr data-cid="<?= (int)$cid ?>">
          <td style="padding:6px;border-bottom:1px solid #eee;">
            <?php if (isset($osmme_cats[(int)$cid])): ?>
              <a href="<?= get_root_url() ?>admin.php?page=album-<?= (int)$cid ?>-properties"><?= htmlspecialchars($osmme_cats[(int)$cid]) ?></a>
            <?php else: ?><em>(album supprimé #<?= (int)$cid ?>)</em><?php endif ?>
          </td>
          <td style="padding:6px;border-bottom:1px solid #eee;">
            <select class="osmme-albsel">
              <?php if ($v === 'general'): ?><option value="general" selected>Général (<?= $osmme_lbl[$osm_position] ?>) — sans héritage</option><?php else: ?><option value="">Réglage général</option><?php endif ?>
              <?php foreach ($osmme_lbl as $k => $l): ?><option value="<?= $k ?>" <?= $v === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
            </select> <span class="osmme-albmsg" style="color:#2e7d32;"></span>
          </td>
          <td style="padding:6px;border-bottom:1px solid #eee;text-align:center;">
            <input type="checkbox" class="osmme-albsub" <?= !empty($osmme_sub[$cid]) ? 'checked' : '' ?> <?= $v === 'general' ? 'disabled' : '' ?> title="Appliquer aussi aux sous-albums">
            <?php if (!empty($osmme_sub[$cid]) && !empty($osmme_inhcnt[$cid])): ?><br><small style="color:#777;"><?= (int)$osmme_inhcnt[$cid] ?> album(s) en héritent</small><?php endif ?>
          </td>
          <td style="padding:6px;border-bottom:1px solid #eee;text-align:center;">
            <input type="checkbox" class="osmme-albdel" title="<?= $v === 'general' ? 'Supprimer ce réglage : l\'album hérite de nouveau de son parent' : 'Supprimer le réglage de cet album (il suivra le réglage général)' ?>">
          </td>
        </tr>
      <?php endforeach ?>
      <?php foreach ($osmme_inh as $cid => $aid): $pv = $osmme_over[$aid]; ?>
        <tr data-cid="<?= (int)$cid ?>" data-inh="1">
          <td style="padding:6px;border-bottom:1px solid #eee;">
            <a href="<?= get_root_url() ?>admin.php?page=album-<?= (int)$cid ?>-properties"><?= htmlspecialchars($osmme_cats[(int)$cid]) ?></a>
          </td>
          <td style="padding:6px;border-bottom:1px solid #eee;">
            <select class="osmme-albsel">
              <option value="" selected>Hérité de « <?= htmlspecialchars($osmme_raw[$aid]['name']) ?> » (<?= $osmme_lbl[$pv] ?>)</option>
              <?php foreach ($osmme_lbl as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach ?>
            </select> <span class="osmme-albmsg" style="color:#2e7d32;"></span>
          </td>
          <td style="padding:6px;border-bottom:1px solid #eee;text-align:center;color:#999;">—</td>
          <td style="padding:6px;border-bottom:1px solid #eee;text-align:center;">
            <input type="checkbox" class="osmme-albdel-inh" title="Supprimer le réglage hérité : l'album suivra le réglage général">
          </td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
    <?php if (!$osmme_nb_over && !$osmme_inh): ?><p style="color:#666;margin:8px 0 0;"><em>Aucun album n'a de réglage propre : tous suivent le réglage général.</em></p><?php endif ?>

    <p style="margin:14px 0 0;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <select id="osmme-albadd">
        <option value="">+ Ajouter un album…</option>
        <?php foreach ($osmme_cats as $cid => $nm): if (isset($osmme_over[$cid])) continue; ?>
          <option value="<?= (int)$cid ?>"><?= htmlspecialchars($nm) ?></option>
        <?php endforeach ?>
      </select>
      <select id="osmme-albaddpos">
        <?php foreach ($osmme_lbl as $k => $l): ?><option value="<?= $k ?>" <?= $k === 'none' ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
      </select>
      <label><input type="checkbox" id="osmme-albaddsub"> appliquer aux sous-albums</label>
      <button type="button" id="osmme-albaddbtn" class="submit">Ajouter</button>
    </p>
    <p style="color:#777;font-size:0.85em;margin:8px 0 0;">Chaque changement est enregistré immédiatement. Ce réglage peut aussi être modifié dans la page « Propriétés » de chaque album. Un réglage s'applique à l'album lui-même ; cochez « Appliquer aux sous-albums » pour qu'il s'applique aussi à ses sous-albums (un sous-album ayant son propre réglage garde le sien).</p>
  </div>
</div>
<script>
(function () {
  var EP = <?= osmme_js($osmme_ep) ?>, TOKEN = <?= osmme_js($osmme_tok) ?>;
  // Mise à jour en place du bloc (sans recharger la page) : on relit la page et on remplace le contenu du bloc
  function osmmeRefresh() {
    fetch(window.location.pathname + window.location.search, {credentials: 'same-origin', cache: 'no-store'}).then(function (r) { return r.text(); }).then(function (h) {
      var n = new DOMParser().parseFromString(h, 'text/html').getElementById('osmme-albstate'), o = document.getElementById('osmme-albstate');
      if (n && o) o.innerHTML = n.innerHTML;
    }).catch(function () {});
  }
  function save(cid, pos, msg, done, sub) {
    var fd = new FormData(); fd.append('cat_id', cid); fd.append('pos', pos); fd.append('pwg_token', TOKEN);
    if (sub !== undefined) fd.append('sub', sub ? '1' : '0');
    if (msg) { msg.style.color = '#777'; msg.textContent = '…'; }
    fetch(EP, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (d) {
      if (d && d.ok) { if (msg) { msg.style.color = '#2e7d32'; msg.textContent = '✓ Enregistré'; } if (done) done(); }
      else if (msg) { msg.style.color = '#c62828'; msg.textContent = '✗ Erreur'; }
    }).catch(function () { if (msg) { msg.style.color = '#c62828'; msg.textContent = '✗ Erreur'; } });
  }
  // Délégation sur le bloc entier : il reste en place quand son contenu est remplacé
  // Synchronisation avec la page « Propriétés » d'un album (modifiée dans un autre onglet ou page précédente) :
  // on relit l'état à l'ouverture (retour arrière / cache du navigateur), au retour sur l'onglet et au retour de focus.
  var osmmeLast = Date.now();
  function osmmeSync() { if (Date.now() - osmmeLast < 1500) return; osmmeLast = Date.now(); osmmeRefresh(); }
  window.addEventListener('pageshow', function (e) { if (e.persisted) { osmmeLast = 0; osmmeSync(); } });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) osmmeSync(); });
  window.addEventListener('focus', osmmeSync);
  osmmeRefresh(); // et une fois à l'ouverture, au cas où la page vienne du cache
  var box = document.getElementById('osmme-albstate');
  box.addEventListener('change', function (e) {
    var t = e.target, tr = t.closest ? t.closest('tr') : null, msg = tr && tr.querySelector('.osmme-albmsg');
    if (!tr || !tr.parentNode || tr.parentNode.id !== 'osmme-albrows') return;
    var cid = tr.getAttribute('data-cid'), sel = tr.querySelector('.osmme-albsel');
    if (t.classList.contains('osmme-albsub')) { save(cid, sel.value, msg, osmmeRefresh, t.checked); return; }
    if (t.classList.contains('osmme-albdel')) { if (t.checked) save(cid, '', msg, osmmeRefresh); return; }
    if (t.classList.contains('osmme-albdel-inh')) { if (t.checked) save(cid, 'general', msg, osmmeRefresh); return; }
    if (!t.classList.contains('osmme-albsel')) return;
    if (tr.getAttribute('data-inh') === '1' && t.value === '') return;
    save(cid, t.value, msg, osmmeRefresh);
  });
  box.addEventListener('click', function (e) {
    if (e.target.id !== 'osmme-albaddbtn') return;
    var cid = document.getElementById('osmme-albadd').value, pos = document.getElementById('osmme-albaddpos').value;
    if (!cid) return;
    save(cid, pos, null, osmmeRefresh, document.getElementById('osmme-albaddsub').checked);
  });
})();
</script>


</div><!-- /osm-admin-wrap -->
<?php
$_admin_content = ob_get_clean();
$template->assign('OSM_ADMIN_HTML', $_admin_content);
$template->set_filenames(array('plugin_admin_content' => dirname(__FILE__) . '/../template/admin.tpl'));
$template->assign_var_from_handle('ADMIN_CONTENT', 'plugin_admin_content');
