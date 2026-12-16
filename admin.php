<?php
// +-----------------------------------------------------------------------+
// | This file is part of Piwigo.                                          |
// | This file is part of OSM Map Plus.                                                                     |
// | For copyright and license information, please view the COPYING.txt    |
// | file that was distributed with this source code.                      |
// +-----------------------------------------------------------------------+

// OSM Map Enhanced - Page d'administration
// Inclus par Piwigo via get_admin_plugin_menu_links → admin.php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');
check_status(ACCESS_ADMINISTRATOR);
include_once(dirname(__FILE__) . '/include/admin_tabs.inc.php');

$page['title'] = 'OSM Map Plus';
$errors = array();
$infos  = array();

// ── Sauvegarde ────────────────────────────────────────────────────────────
$tile_options = array(
    'carto_voyager'  => 'CartoDB Voyager (défaut)',
    'osm_standard'   => 'OpenStreetMap Standard',
    'esri_satellite' => 'Satellite (Esri)',
    'opentopo'       => 'Topographique (OpenTopo)',
    'osm_france'     => 'OpenStreetMap France',
);
// Fonds proposés pour la galerie : + fonds vectoriels (WebGL), le visiteur peut en changer sur la carte
$tile_options_gallery = $tile_options + array(
    'openfreemap'    => 'OpenFreeMap',
    'sat_labels'     => 'Satellite + noms (OpenFreeMap)',
);

if (isset($_POST['submit_osm'])) {
    $public     = !empty($_POST['osm_map_public']) ? '1' : '0';
    $height     = max(200, min(1200, (int)$_POST['osm_map_height']));
    $max_photos = max(0, min(50000, (int)$_POST['osm_map_max_photos']));
    conf_update_param('osm_map_plus_full', !empty($_POST['osm_map_plus_full']) ? '1' : '0');
    if (isset($_POST['osm_map_plus_height'])) {
        conf_update_param('osm_map_plus_height', max(300, min(2000, (int)$_POST['osm_map_plus_height'])));
    }
    $zoom       = max(1,   min(18,   (int)$_POST['osm_map_zoom']));
    $tile       = isset($tile_options_gallery[$_POST['osm_map_tile']]) ? $_POST['osm_map_tile']        : 'carto_voyager';
    $tile_geotag= isset($tile_options_gallery[$_POST['osm_map_tile_geotag']]) ? $_POST['osm_map_tile_geotag'] : 'carto_voyager';

    // Marges extérieures de la carte (px) ; vide = automatique (valeur du thème / du plugin)
    foreach (array('top', 'right', 'bottom', 'left') as $side) {
        $raw = isset($_POST['osm_map_margin_' . $side]) ? trim($_POST['osm_map_margin_' . $side]) : '';
        conf_update_param('osm_map_margin_' . $side, $raw === '' ? '' : (string)max(0, min(300, (int)$raw)));
    }
    // Épaisseur des bandes du cadre (px) ; vide = valeur par défaut (haut/bas 1, côtés 14)
    foreach (array('top', 'right', 'bottom', 'left') as $side) {
        $raw = isset($_POST['osm_map_border_' . $side]) ? trim($_POST['osm_map_border_' . $side]) : '';
        conf_update_param('osm_map_border_' . $side, $raw === '' ? '' : (string)max(0, min(100, (int)$raw)));
    }
    // Aspect du cadre : plat (défaut) ou effet de relief
    $bs = isset($_POST['osm_map_border_style']) ? $_POST['osm_map_border_style'] : '';
    conf_update_param('osm_map_border_style', in_array($bs, array('outset', 'inset'), true) ? $bs : '');
    // Ombre portée de la carte
    $sh = isset($_POST['osm_map_shadow']) ? $_POST['osm_map_shadow'] : '';
    conf_update_param('osm_map_shadow', in_array($sh, array('none', 'soft', 'medium', 'strong'), true) ? $sh : '');
    // Couleur du cadre (bandes latérales + filets) ; vide = couleur par défaut
    $bc = isset($_POST['osm_map_border_color']) ? trim($_POST['osm_map_border_color']) : '';
    conf_update_param('osm_map_border_color', preg_match('/^#[0-9a-fA-F]{6}$/', $bc) ? strtolower($bc) : '');
    conf_update_param('osm_map_public',     $public);
    conf_update_param('osm_map_height',     $height);
    conf_update_param('osm_map_max_photos', $max_photos);
    conf_update_param('osm_map_zoom',       $zoom);
    conf_update_param('osm_map_tile',       $tile);
    conf_update_param('osm_map_tile_geotag',$tile_geotag);
    $tile_edit = isset($tile_options_gallery[$_POST['osm_map_tile_edit'] ?? '']) ? $_POST['osm_map_tile_edit'] : 'carto_voyager';
    conf_update_param('osm_map_tile_edit',  $tile_edit);
    conf_update_param('osm_map_edit_height', max(200, min(1000, (int)($_POST['osm_map_edit_height'] ?? 400))));
    $tile_photo = isset($tile_options_gallery[$_POST['osm_map_tile_photo'] ?? '']) ? $_POST['osm_map_tile_photo'] : 'carto_voyager';
    conf_update_param('osm_map_tile_photo', $tile_photo);
    conf_update_param('osm_map_photo_height', max(150, min(800, (int)($_POST['osm_map_photo_height'] ?? 220))));
    conf_update_param('osm_map_unit_height', max(150, min(800,  (int)($_POST['osm_map_unit_height'] ?? 280))));
    // champ désactivé (absent du POST) quand piwigo-openstreetmap est actif : on garde alors le choix enregistré
    if (isset($_POST['osm_map_position_home'])) {
        conf_update_param('osm_map_position_home', in_array($_POST['osm_map_position_home'], array('top', 'bottom', 'none'), true) ? $_POST['osm_map_position_home'] : '');
    }
    if (isset($_POST['osm_map_position'])) {
        conf_update_param('osm_map_position', in_array($_POST['osm_map_position'], array('top', 'bottom', 'none'), true) ? $_POST['osm_map_position'] : 'bottom');
    }
    conf_update_param('osm_map_hide_if_osm', !empty($_POST['osm_map_hide_if_osm']) ? '1' : '0');
    conf_update_param('osm_map_carto_api_key', trim($_POST['osm_map_carto_api_key'] ?? ''));

    // conf_update_param() n'actualise pas $conf en mémoire : on relit la base pour que le formulaire
    // réaffiche les valeurs qui viennent d'être enregistrées (sinon un 2e « Enregistrer » rétablirait les anciennes)
    if (function_exists('load_conf_from_db')) { load_conf_from_db(); }

    $infos[] = 'Options enregistrées.';
}

// ── Lecture config ────────────────────────────────────────────────────────
$osm_public      = (isset($conf['osm_map_public'])      && $conf['osm_map_public'] == '1');
$osm_height      = isset($conf['osm_map_height'])      ? (int)$conf['osm_map_height']      : 500;
$osm_margins = array();
foreach (array('top', 'right', 'bottom', 'left') as $side) {
    $osm_margins[$side] = (isset($conf['osm_map_margin_' . $side]) && $conf['osm_map_margin_' . $side] !== '') ? (int)$conf['osm_map_margin_' . $side] : '';
}
$osm_borders = array();
foreach (array('top', 'right', 'bottom', 'left') as $side) {
    $osm_borders[$side] = (isset($conf['osm_map_border_' . $side]) && $conf['osm_map_border_' . $side] !== '') ? (int)$conf['osm_map_border_' . $side] : '';
}
$osm_border_style = (isset($conf['osm_map_border_style']) && in_array($conf['osm_map_border_style'], array('outset', 'inset'), true)) ? $conf['osm_map_border_style'] : '';
$osm_shadow = (isset($conf['osm_map_shadow']) && in_array($conf['osm_map_shadow'], array('none', 'soft', 'medium', 'strong'), true)) ? $conf['osm_map_shadow'] : '';
$osm_border_color = (isset($conf['osm_map_border_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $conf['osm_map_border_color'])) ? $conf['osm_map_border_color'] : '';
$osm_max_photos  = isset($conf['osm_map_max_photos'])  ? (int)$conf['osm_map_max_photos']  : 5000;
$osm_plus_full   = !isset($conf['osm_map_plus_full']) || $conf['osm_map_plus_full'] !== '0';
$osm_plus_height = isset($conf['osm_map_plus_height']) ? (int)$conf['osm_map_plus_height'] : 600;
$osm_zoom        = isset($conf['osm_map_zoom'])        ? (int)$conf['osm_map_zoom']        : 5;
$osm_tile        = isset($conf['osm_map_tile'])        ? $conf['osm_map_tile']             : 'carto_voyager';
$osm_tile_geotag  = isset($conf['osm_map_tile_geotag']) ? $conf['osm_map_tile_geotag']      : 'carto_voyager';
$osm_tile_photo   = isset($conf['osm_map_tile_photo'])   ? $conf['osm_map_tile_photo']       : 'carto_voyager';
$osm_photo_height = isset($conf['osm_map_photo_height']) ? (int)$conf['osm_map_photo_height'] : 220;
$osm_tile_edit    = isset($conf['osm_map_tile_edit'])    ? $conf['osm_map_tile_edit']        : 'carto_voyager';
$osm_edit_height  = isset($conf['osm_map_edit_height'])  ? (int)$conf['osm_map_edit_height'] : 400;
$osm_unit_height  = isset($conf['osm_map_unit_height'])  ? (int)$conf['osm_map_unit_height'] : 280;
$osm_hide_if_osm  = isset($conf['osm_map_hide_if_osm'])  && $conf['osm_map_hide_if_osm'] == '1';
$osm_position     = (isset($conf['osm_map_position']) && in_array($conf['osm_map_position'], array('top', 'bottom', 'none'), true)) ? $conf['osm_map_position'] : 'bottom';
$osmme_lbl_home = array('top' => 'en haut', 'bottom' => 'en bas', 'none' => 'pas d\'affichage');
$osm_position_home = (isset($conf['osm_map_position_home']) && in_array($conf['osm_map_position_home'], array('top', 'bottom', 'none'), true)) ? $conf['osm_map_position_home'] : '';
$osm_native_active = isset($GLOBALS['pwg_loaded_plugins']['piwigo-openstreetmap']);
$osm_carto_api_key = isset($conf['osm_map_carto_api_key']) ? $conf['osm_map_carto_api_key'] : '';

// ── Stats ─────────────────────────────────────────────────────────────────
$res      = pwg_query('SELECT COUNT(*) AS nb FROM ' . IMAGES_TABLE . ' WHERE latitude IS NOT NULL AND latitude <> 0');
$nb_gps   = (int)pwg_db_fetch_assoc($res)['nb'];
$res2     = pwg_query('SELECT COUNT(*) AS nb FROM ' . IMAGES_TABLE);
$nb_total = (int)pwg_db_fetch_assoc($res2)['nb'];

ob_start();
?>

<div class="titrePage">
  <h2>OSM Map Plus &mdash; Configuration <span style="font-size:0.6em;font-weight:normal;color:#888;margin-left:12px;">v<?= OSM_MAP_VERSION ?></span></h2>
</div>
<?= osmme_admin_tabs('settings') ?>

<?php if (!empty($infos)): ?>
<div class="infos"><ul><?php foreach ($infos as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach ?></ul></div>
<?php endif ?>
<?php if (!empty($errors)): ?>
<div class="errors"><ul><?php foreach ($errors as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach ?></ul></div>
<?php endif ?>

<style>
#osm-admin-wrap { max-width:860px; margin:0 auto; padding:0 20px 40px 20px; box-sizing:border-box; }
.osm-admin-section { background:#fff; border:1px solid #d0d0d0; border-radius:4px; margin-bottom:20px; padding:0; }
.osm-admin-section h3 { margin:0; padding:10px 16px; background:#f5f5f5; border-bottom:1px solid #d0d0d0; font-size:1rem; border-radius:4px 4px 0 0; }
.osm-admin-row { display:flex; align-items:flex-start; padding:14px 16px; border-bottom:1px solid #ebebeb; gap:20px; }
.osm-admin-row:last-child { border-bottom:none; }
.osm-admin-label { flex:0 0 260px; min-width:0; }
.osm-admin-label strong { display:block; margin-bottom:4px; }
.osm-admin-label .description { color:#666; font-size:0.85em; line-height:1.4; margin:0; }
.osm-admin-field { flex:1; padding-top:2px; min-width:0; }
.osm-admin-field input[type=number] { width:90px; padding:4px 6px; border:1px solid #ccc; border-radius:3px; }
.osm-admin-stats { display:flex; gap:40px; padding:16px; flex-wrap:wrap; }
.osm-admin-stat { text-align:center; }
.osm-admin-stat .val { font-size:1.8em; font-weight:700; color:#1a73e8; line-height:1; }
.osm-admin-stat .lbl { font-size:0.82em; color:#666; margin-top:4px; }
</style>

<div id="osm-admin-wrap">
<!-- Stats -->
<div class="osm-admin-section">
  <h3>📊 Statistiques</h3>
  <div class="osm-admin-stats">
    <div class="osm-admin-stat">
      <div class="val"><?= $nb_total ?></div>
      <div class="lbl">Photos totales</div>
    </div>
    <div class="osm-admin-stat">
      <div class="val"><?= $nb_gps ?></div>
      <div class="lbl">Géolocalisées (GPS)</div>
    </div>
    <?php if ($nb_total > 0): ?>
    <div class="osm-admin-stat">
      <div class="val"><?= round($nb_gps / $nb_total * 100) ?>%</div>
      <div class="lbl">Taux GPS</div>
    </div>
    <?php endif ?>
  </div>
</div>

<!-- Options -->
<form method="post" action="">
<div class="osm-admin-section">
  <h3>⚙️ Options de la carte</h3>

  <!-- Affichage public -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Affichage public</strong>
      <p class="description">Si activé, la carte est visible par les visiteurs non connectés, uniquement avec les photos des albums publics.</p>
    </div>
    <div class="osm-admin-field">
      <input type="hidden" name="osm_map_public" value="0">
      <label>
        <input type="checkbox" name="osm_map_public" value="1" <?= $osm_public ? 'checked' : '' ?>>
        Autoriser l'affichage public
      </label>
    </div>
  </div>

  <!-- Hauteur -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Hauteur de la carte</strong>
      <p class="description">En pixels. Min : 200px, Max : 1200px.</p>
    </div>
    <div class="osm-admin-field">
      <input type="number" name="osm_map_height" value="<?= $osm_height ?>" min="200" max="1200" step="1"> px
    </div>
  </div>

  <!-- Marges + couleur du cadre -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Marges extérieures de la carte</strong>
      <p class="description">Espace vide en pixels AUTOUR de la carte de la galerie (haut, droite, bas, gauche), entre le cadre et le reste de la page. Laisser vide = automatique. Min : 0, Max : 300.</p>
    </div>
    <div class="osm-admin-field">
      <?php foreach (array('top' => 'Haut', 'right' => 'Droite', 'bottom' => 'Bas', 'left' => 'Gauche') as $side => $lab): ?>
        <label style="margin-right:10px;"><?= $lab ?> <input type="number" name="osm_map_margin_<?= $side ?>" value="<?= $osm_margins[$side] ?>" placeholder="auto" min="0" max="300" step="1" style="width:70px;"> px</label>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Épaisseur du cadre de la carte</strong>
      <p class="description">Largeur en pixels des bandes grises qui entourent la carte (haut, droite, bas, gauche). Laisser vide = valeur d'origine (haut/bas : 1, côtés : 14). Min : 0, Max : 100.</p>
    </div>
    <div class="osm-admin-field">
      <?php foreach (array('top' => 'Haut', 'right' => 'Droite', 'bottom' => 'Bas', 'left' => 'Gauche') as $side => $lab): ?>
        <label style="margin-right:10px;"><?= $lab ?> <input type="number" name="osm_map_border_<?= $side ?>" value="<?= $osm_borders[$side] ?>" placeholder="auto" min="0" max="100" step="1" style="width:70px;"> px</label>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Aspect du cadre de la carte</strong>
      <p class="description">Effet de relief appliqué aux bandes du cadre (le relief est mieux visible avec une épaisseur de 6 px ou plus).</p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_border_style">
        <?php foreach (array('' => 'Plat', 'outset' => 'En relief (bombé)', 'inset' => 'En creux') as $v => $lab): ?>
          <option value="<?= $v ?>"<?= $osm_border_style === $v ? ' selected' : '' ?>><?= $lab ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Ombre de la carte</strong>
      <p class="description">Ombre portée sous la carte, indépendante de l'aspect du cadre. « Automatique » : ombre légère (plat) ou moyenne (relief / creux).</p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_shadow">
        <?php foreach (array('' => 'Automatique', 'none' => 'Aucune', 'soft' => 'Légère', 'medium' => 'Moyenne', 'strong' => 'Forte (très marquée)') as $v => $lab): ?>
          <option value="<?= $v ?>"<?= $osm_shadow === $v ? ' selected' : '' ?>><?= $lab ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Couleur du cadre de la carte</strong>
      <p class="description">Couleur des bandes grises autour de la carte (côtés, haut et bas). Cochez « Par défaut » pour garder la couleur d'origine (#dddddd).</p>
    </div>
    <div class="osm-admin-field">
      <input type="color" id="osm_map_border_color_picker" value="<?= $osm_border_color !== '' ? htmlspecialchars($osm_border_color) : '#dddddd' ?>">
      <input type="hidden" name="osm_map_border_color" id="osm_map_border_color" value="<?= htmlspecialchars($osm_border_color) ?>">
      <label style="margin-left:10px;"><input type="checkbox" id="osm_map_border_default" <?= $osm_border_color === '' ? 'checked' : '' ?>> Par défaut</label>
      <script>
      (function(){
        var p=document.getElementById('osm_map_border_color_picker'), h=document.getElementById('osm_map_border_color'), c=document.getElementById('osm_map_border_default');
        p.addEventListener('input',function(){ c.checked=false; h.value=p.value; });
        c.addEventListener('change',function(){ h.value = c.checked ? '' : p.value; });
      })();
      </script>
    </div>
  </div>

  <!-- Max photos -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Carte générale (page OSM Map Plus) : hauteur</strong>
      <p class="description">Par défaut la carte occupe toute la hauteur de la fenêtre. Décochez « Plein écran » pour fixer sa hauteur en pixels (min : 300, max : 2000).</p>
    </div>
    <div class="osm-admin-field">
      <label><input type="checkbox" name="osm_map_plus_full" value="1" <?= $osm_plus_full ? 'checked' : '' ?>> Plein écran</label>
      &nbsp; ou hauteur fixe : <input type="number" name="osm_map_plus_height" value="<?= $osm_plus_height ?>" min="300" max="2000" step="1"> px
    </div>
  </div>

  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Nombre max de photos</strong>
      <p class="description">Limite de photos chargées sur la carte galerie (0 = illimité). La carte mondiale charge toujours tout via API.<?php if ($nb_gps > $osm_max_photos): ?><br><span style="color:#c00;">⚠ <?= $nb_gps ?> photos GPS dispo, seules <?= $osm_max_photos ?> affichées.</span><?php endif ?></p>
    </div>
    <div class="osm-admin-field">
      <input type="number" name="osm_map_max_photos" value="<?= $osm_max_photos ?>" min="0" max="50000" step="1"> photos
    </div>
  </div>

  <!-- Zoom -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Zoom initial</strong>
      <p class="description">Niveau de zoom au chargement (1 = monde entier, 18 = détail rue). La carte se recentre automatiquement sur les photos.</p>
    </div>
    <div class="osm-admin-field">
      <input type="number" id="osm_zoom" name="osm_map_zoom" value="<?= $osm_zoom ?>" min="1" max="18">
      <span id="osm-zoom-lbl" style="margin-left:8px;color:#555;font-style:italic;"></span>
      <script>
      (function(){
        var L={1:'Monde',4:'Continent',6:'Pays',8:'Région',10:'Ville',12:'Quartier',14:'Rue',16:'Bâtiment',18:'Détail'};
        var inp=document.getElementById('osm_zoom'), lbl=document.getElementById('osm-zoom-lbl');
        function u(){ var v=parseInt(inp.value),k=Object.keys(L).reverse().find(function(k){return v>=k;}); lbl.textContent=k?'← '+L[k]:''; }
        inp.addEventListener('input',u); u();
      })();
      </script>
    </div>
  </div>

  <!-- Position de la grande carte -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Affichage de la carte de la galerie</strong>
      <p class="description">Place la grande carte en haut ou en bas des pages d'albums, ou la masque. Chaque album peut avoir son propre choix (onglet « Affichage par album » ou page « Propriétés » de l'album), qui prend la main sur ce réglage. <?php if ($osm_native_active): ?><br><strong>piwigo-openstreetmap est actif :</strong> il affiche sa carte en haut, « En haut » est donc traité comme « En bas ». La petite carte des pages photo reste aussi en bas de page.<?php endif ?></p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_position">
        <option value="top" <?= $osm_position === 'top' ? 'selected' : '' ?>>En haut de la page</option>
        <option value="bottom" <?= $osm_position === 'bottom' ? 'selected' : '' ?>>En bas de la page</option>
        <option value="none" <?= $osm_position === 'none' ? 'selected' : '' ?>>Pas d'affichage</option>
      </select>
    </div>
  </div>

  <!-- Position sur la page d'accueil -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Affichage de la carte sur la page d'accueil</strong>
      <p class="description">Réglage propre à la page d'accueil de la galerie (liste des albums racine). « Identique à Affichage de la carte de la galerie » : la page d'accueil suit le réglage ci-dessus, comme toutes les pages d'albums. Un album peut toujours avoir son propre réglage.</p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_position_home">
        <option value="" <?= $osm_position_home === '' ? 'selected' : '' ?>>Identique à « Affichage de la carte de la galerie » (actuellement : <?= $osmme_lbl_home[$osm_position] ?>)</option>
        <option value="top" <?= $osm_position_home === 'top' ? 'selected' : '' ?>>En haut de la page</option>
        <option value="bottom" <?= $osm_position_home === 'bottom' ? 'selected' : '' ?>>En bas de la page</option>
        <option value="none" <?= $osm_position_home === 'none' ? 'selected' : '' ?>>Pas d'affichage</option>
      </select>
    </div>
  </div>

  <!-- Coexistence avec piwigo-openstreetmap -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Masquer si OSM natif actif</strong>
      <p class="description">Si le plugin piwigo-openstreetmap est actif, masquer notre carte sur la page d'accueil (évite d'avoir deux cartes).</p>
    </div>
    <div class="osm-admin-field">
      <input type="hidden" name="osm_map_hide_if_osm" value="0">
      <label>
        <input type="checkbox" name="osm_map_hide_if_osm" value="1" <?= $osm_hide_if_osm ? 'checked' : '' ?>>
        Masquer notre carte si piwigo-openstreetmap est actif
      </label>
    </div>
  </div>

  <!-- Clé API CartoDB -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Clé API CartoDB</strong>
      <p class="description">Depuis le 26/08/2026, les fonds de carte « CartoDB Voyager » nécessitent une clé API gratuite. Obtenez la vôtre sur <a href="https://carto.com/basemaps/apikey/" target="_blank" rel="noopener">carto.com/basemaps/apikey</a>, puis collez-la ici. Laissez vide pour les autres fonds de carte (OpenStreetMap, Satellite, OpenTopo), qui n'en ont pas besoin.</p>
    </div>
    <div class="osm-admin-field">
      <input type="text" name="osm_map_carto_api_key" value="<?= htmlspecialchars($osm_carto_api_key) ?>" placeholder="Votre clé CartoDB" style="width:320px;max-width:100%;padding:5px 8px;border:1px solid #ccc;border-radius:3px;">
    </div>
  </div>

  <!-- Fond de carte galerie -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Fond de carte — Galerie</strong>
      <p class="description">Fond par défaut de la carte affichée sur la galerie publique. Les visiteurs peuvent en changer via le menu « Fond » de la carte (leur choix est mémorisé dans leur navigateur).</p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_tile">
        <?php foreach ($tile_options_gallery as $k => $v): ?>
        <option value="<?= $k ?>" <?= $k === $osm_tile ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
      </select>
    </div>
  </div>

  <!-- Mini-carte des pages photo -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Fond de carte — Page d'une photo</strong>
      <p class="description">Fond par défaut de la mini-carte « Localisation » affichée sous chaque photo géolocalisée. Même liste que la galerie ; les visiteurs peuvent le changer avec le menu « Fond ».</p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_tile_photo">
        <?php foreach ($tile_options_gallery as $k => $v): ?>
        <option value="<?= $k ?>" <?= $k === $osm_tile_photo ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
      </select>
    </div>
  </div>

  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Hauteur de la carte — Page d'une photo</strong>
      <p class="description">En pixels. Min : 150, Max : 800.</p>
    </div>
    <div class="osm-admin-field">
      <input type="number" name="osm_map_photo_height" value="<?= $osm_photo_height ?>" min="150" max="800" step="1"> px
    </div>
  </div>

  <!-- Fond de carte géotaggage (gestion par lot) -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Fond de carte — Gestion par lot</strong>
      <p class="description">Fond par défaut des cartes du mode unitaire de la gestion par lot. Même liste que la galerie ; un menu « Fond » permet aussi de le changer sur chaque carte.</p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_tile_geotag">
        <?php foreach ($tile_options_gallery as $k => $v): ?>
        <option value="<?= $k ?>" <?= $k === $osm_tile_geotag ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
      </select>
    </div>
  </div>

  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Hauteur de la carte — Gestion par lot</strong>
      <p class="description">En pixels, pour chaque photo du mode unitaire. Min : 150, Max : 800.</p>
    </div>
    <div class="osm-admin-field">
      <input type="number" name="osm_map_unit_height" value="<?= $osm_unit_height ?>" min="150" max="800" step="1"> px
    </div>
  </div>

  <!-- Page d'édition d'une photo -->
  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Fond de carte — Édition d'une photo</strong>
      <p class="description">Fond par défaut de l'onglet « OSM Map Plus » de la page d'édition d'une photo. Même liste que la galerie ; un menu « Fond » permet aussi de le changer sur la carte.</p>
    </div>
    <div class="osm-admin-field">
      <select name="osm_map_tile_edit">
        <?php foreach ($tile_options_gallery as $k => $v): ?>
        <option value="<?= $k ?>" <?= $k === $osm_tile_edit ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
      </select>
    </div>
  </div>

  <div class="osm-admin-row">
    <div class="osm-admin-label">
      <strong>Hauteur de la carte — Édition d'une photo</strong>
      <p class="description">En pixels. Min : 200, Max : 1000.</p>
    </div>
    <div class="osm-admin-field">
      <input type="number" name="osm_map_edit_height" value="<?= $osm_edit_height ?>" min="200" max="1000" step="1"> px
    </div>
  </div>

</div>

<p><input type="hidden" name="submit_osm" value="1"><input class="submit" type="submit" value="💾 Enregistrer"></p>
</form>

</div><!-- /osm-admin-wrap -->
<?php
$_admin_content = ob_get_clean();
global $template;
$template->assign('OSM_ADMIN_HTML', $_admin_content);
$template->set_filenames(array('plugin_admin_content' => dirname(__FILE__).'/template/admin.tpl'));
$template->assign_var_from_handle('ADMIN_CONTENT', 'plugin_admin_content');
