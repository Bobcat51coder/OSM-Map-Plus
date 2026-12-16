<?php
// OSM Map Plus — Page « Carte GPX » autonome (tracé + points de passage d'un fichier GPX, photos proches)
/*
 * This file is part of OSM Map Plus.
 *
 * OSM Map Plus is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * OSM Map Plus is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with OSM Map Plus.  If not, see <https://www.gnu.org/licenses/>.
 */
if (!defined('PHPWG_ROOT_PATH'))
    define('PHPWG_ROOT_PATH', '../../');

define('OSMME_WORLDMAP_PAGE', true);
include_once(PHPWG_ROOT_PATH . 'include/common.inc.php');
include_once(dirname(__FILE__) . '/include/gpx.inc.php');

// Même règle que la carte générale : utilisateurs connectés (visiteurs seulement si la carte est publique)
$is_guest = empty($user) || !isset($user['status']) || $user['status'] === 'guest';
if ($is_guest && empty($conf['osm_map_public'])) {
    redirect(make_index_url());
}

$root   = get_root_url();
$list   = osmme_gpx_visible_list();
$cur    = isset($_GET['id']) ? (string)$_GET['id'] : '';
$cat_id = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;       // album choisi sur la carte générale à la création du tracé (filtre des photos proches)
// Albums proposés pour filtrer les photos proches (mêmes règles que le filtre de la carte générale : albums contenant des photos GPS accessibles)
$gpx_forbidden = empty($user['forbidden_categories']) ? array() : array_map('intval', explode(',', $user['forbidden_categories']));
$gpx_filter_albums = array();
$qa = pwg_query('SELECT c.id, c.name, COUNT(DISTINCT i.id) AS nb_gps,
        (SELECT p.name FROM ' . CATEGORIES_TABLE . ' p WHERE p.id = c.id_uppercat) AS parent_name
     FROM ' . CATEGORIES_TABLE . ' c
     INNER JOIN ' . IMAGE_CATEGORY_TABLE . ' ic ON ic.category_id = c.id
     INNER JOIN ' . IMAGES_TABLE . ' i ON i.id = ic.image_id AND i.latitude IS NOT NULL AND i.latitude != 0'
    . ($gpx_forbidden ? ' AND ic.category_id NOT IN (' . implode(',', $gpx_forbidden) . ')' : '') .
    ' GROUP BY c.id, c.name, c.id_uppercat ORDER BY c.name, c.id');
while ($a = pwg_db_fetch_assoc($qa)) {
    $lab = (string)$a['name']; if (!empty($a['parent_name'])) { $lab .= ' (' . $a['parent_name'] . ')'; }
    $gpx_filter_albums[] = array('id' => (int)$a['id'], 'label' => $lab . ' — ' . $a['nb_gps']);
}
if (!isset($list[$cur])) { $cur = $list ? key($list) : ''; }

$items = array();
foreach ($list as $id => $g) {
    $items[] = array('id' => $id, 'title' => $g['title'], 'url' => $root . 'plugins/osm_map/osmme-gpxfile.php?id=' . $id);
}

$tiles = array(
    'carto_voyager'  => array('label' => 'Carto Voyager',        'url' => osmme_carto_tile_url('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png'), 'attr' => '&copy; OpenStreetMap &copy; CARTO', 'max' => 19),
    'osm_standard'   => array('label' => 'OpenStreetMap',        'url' => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', 'attr' => '&copy; OpenStreetMap contributors', 'max' => 19),
    'osm_france'     => array('label' => 'OpenStreetMap France', 'url' => 'https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', 'attr' => '&copy; OpenStreetMap France | &copy; OpenStreetMap contributors', 'max' => 20),
    'opentopo'       => array('label' => 'Topographique',        'url' => 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', 'attr' => '&copy; OpenStreetMap &copy; OpenTopoMap', 'max' => 17),
    'esri_satellite' => array('label' => 'Satellite (Esri)',     'url' => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', 'attr' => 'Tiles &copy; Esri', 'max' => 18),
);
$tile = isset($conf['osm_map_tile']) && isset($tiles[$conf['osm_map_tile']]) ? $conf['osm_map_tile'] : 'carto_voyager';

// Albums existants (parent possible pour l'album créé) et jeton : administrateurs seulement
$albums = array();
if (function_exists('is_admin') && is_admin()) {
    $qa = pwg_query('SELECT id, name, uppercats, global_rank FROM ' . CATEGORIES_TABLE);
    $rows = array();
    while ($a = pwg_db_fetch_assoc($qa)) { $rows[] = $a; }
    usort($rows, function ($x, $y) { return strnatcmp((string)$x['global_rank'], (string)$y['global_rank']); });
    foreach ($rows as $a) { $albums[] = array('id' => (int)$a['id'], 'name' => (string)$a['name'], 'depth' => max(0, substr_count((string)$a['uppercats'], ','))); }
}

// Albums liés à chaque tracé (administrateurs) : sert au bouton « Mettre à jour l'album »
$linked = array();
if (function_exists('is_admin') && is_admin()) {
    $lk = osmme_gpx_links();
    if ($lk) {
        $qn = pwg_query('SELECT id, name FROM ' . CATEGORIES_TABLE . ' WHERE id IN (' . implode(',', array_map('intval', array_keys($lk))) . ')');
        $nm = array(); while ($a = pwg_db_fetch_assoc($qn)) { $nm[(int)$a['id']] = (string)$a['name']; }
        foreach ($lk as $cat => $gid) { if (isset($nm[(int)$cat])) { $linked[(string)$gid][] = array('id' => (int)$cat, 'name' => $nm[(int)$cat]); } }
    }
}
$cfg = array(
    'linked'    => (object)$linked,
    'filterAlbums' => $gpx_filter_albums,
    'cat'       => $cat_id,
    'list'      => $items,
    'current'   => $cur,
    'tiles'     => $tiles,
    'tile'      => $tile,
    'pointsUrl' => $root . 'plugins/osm_map/osmme-points.php',
    'photoUrl'  => $root . 'plugins/osm_map/osmme-photo.php',
    'dlUrl'     => $root . 'plugins/osm_map/osmme-gpxfile.php?dl=1&id=',
    'isAdmin'   => function_exists('is_admin') && is_admin(),
    'albums'    => $albums,
    'autoPhotos' => !empty($_GET['photos']),
    'token'     => (function_exists('is_admin') && is_admin()) ? get_pwg_token() : '',
    'albumUrl'  => $root . 'plugins/osm_map/osmme-gpxalbum.php',
    'stagesUrl' => $root . 'plugins/osm_map/osmme-gpxstages.php',
);
$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$title = (isset($conf['gallery_title']) ? $conf['gallery_title'] : 'Piwigo');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$ver = defined('OSM_MAP_ASSET_V') ? OSM_MAP_ASSET_V : OSM_MAP_VERSION;
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Carte GPX &mdash; <?= $e($title) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
<link rel="stylesheet" href="<?= $e($root) ?>plugins/osm_map/css/gpx.css?v=<?= $e($ver) ?>">
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
</head>
<body>
<div id="gpx-topbar">
  <a class="gpx-btn" id="gpx-back" href="<?= $e(make_index_url()) ?>">&#8592; Galerie</a>
  <strong>&#129406; Carte GPX</strong>
  <a class="gpx-btn" href="<?= $e($root) ?>plugins/osm_map/osmmap_plus.php">&#127760; Carte générale</a>
  <?php if ($items): ?>
  <select id="gpx-file" aria-label="Fichier GPX"></select>
  <select id="gpx-base" aria-label="Fond de carte"></select>
  <label class="gpx-chk"><input type="checkbox" id="gpx-photos"> &#128247; Photos proches</label>
  <select id="gpx-album" style="max-width:230px;" aria-label="Album des photos proches" title="Album dans lequel chercher les photos proches"><option value="0">Toute la photothèque</option></select>
  <label class="gpx-chk" id="gpx-mode-wrap" style="display:none;" title="Le tracé a été créé avec des étapes : chacune a son rayon">Sélection
    <select id="gpx-mode"><option value="stages">par étapes (rayon de chaque étape)</option><option value="dist">sans étapes : rayon variable sur tout le trajet</option></select></label>
  <label class="gpx-chk" id="gpx-dist-wrap" style="display:none;">à moins de
    <input type="range" id="gpx-dist" min="0" max="19" step="1" value="4" aria-label="Distance au tracé"> <b id="gpx-dist-val">250 m</b></label>
  <button type="button" id="gpx-btn-panel" style="display:none;">&#9776; Liste</button>
  <?php if ($cfg['isAdmin']): ?><span id="gpx-linked" style="display:none;font-size:13px;margin:0 8px;"></span><button type="button" id="gpx-btn-album" style="display:none;">&#128193; Créer album</button><button type="button" id="gpx-btn-update" style="display:none;" title="Ajouter à l'album lié les photos arrivées depuis sa création">&#128260; Mettre à jour l'album</button><button type="button" id="gpx-btn-stages" style="display:none;" title="Vérifier et modifier le périmètre de chaque étape">&#127919; Étapes</button><?php endif; ?>
  <span id="gpx-stats"></span>
  <a id="gpx-dl" href="#" style="display:none;">&#11015; GPX</a>
  <?php endif; ?>
</div>
<?php if (!$items): ?>
  <div id="gpx-empty">
    <p>Aucun fichier GPX n'est disponible pour le moment.</p>
    <?php if ($cfg['isAdmin']): ?>
      <p><a href="<?= $e($root) ?>admin.php?page=plugin&amp;section=osm_map/admin/gpx.php">Ajouter un fichier GPX dans l'administration</a></p>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div id="gpx-body">
    <div id="gpx-map"></div>
    <div id="gpx-panel">
      <div id="gpx-panel-head"><span id="gpx-panel-count">0 photo</span><button type="button" id="gpx-panel-close" title="Fermer">&#10005;</button></div>
      <div id="gpx-panel-list"></div>
    </div>
  </div>
  <div id="gpx-msg" role="status"></div>
  <script>window.OSMGPX = <?= json_encode($cfg, $flags) ?>;</script>
  <script>window.OSM_CARTO_API_KEY = <?= json_encode(function_exists('osmme_resolve_carto_key') ? osmme_resolve_carto_key() : (isset($conf['osm_map_carto_api_key']) ? $conf['osm_map_carto_api_key'] : ''), $flags) ?>;</script>
  <script src="<?= $e($root) ?>plugins/osm_map/js/map.js?v=<?= $e($ver) ?>"></script>
  <script src="<?= $e($root) ?>plugins/osm_map/js/gpx-lib.js?v=<?= $e($ver) ?>"></script>
  <script src="<?= $e($root) ?>plugins/osm_map/js/gpx.js?v=<?= $e($ver) ?>"></script>
  <?php if ($cfg['isAdmin']): ?><script src="<?= $e($root) ?>plugins/osm_map/js/gpx-stages.js?v=<?= $e($ver) ?>"></script><?php endif; ?>
<?php endif; ?>
</body>
</html>
