<?php
/*
Plugin Name: OSM Map Plus
Version: 1.2.0
Description: Carte OpenStreetMap pour Piwigo : clustering, 7 fonds de carte, vue 3D, vignettes, diaporama, géotaggage par lot et unitaire, lieux favoris, audit GPS/EXIF, affichage haut/bas/masqué par album. Compatible tous thèmes.
Plugin URI: https://piwigo.org/ext/extension_view.php?eid=1073
Author: Bobcat-Fr
Author URI: 
Has Settings: true
*/
// +-----------------------------------------------------------------------+
// | OSM Map Plus - Plugin for Piwigo                                      |                                                       |
// +-----------------------------------------------------------------------+
// | Conception, cahier des charges et tests : Bobcat-Fr                  |
// | Développement : Claude (Anthropic) — https://claude.ai               |
// | Librairies    : Leaflet, MarkerCluster, MapLibre GL, OpenStreetMap   |
// | Licence       : GPL 2                                               |
// +-----------------------------------------------------------------------+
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
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');
// --- Définition du plugin ---
define('OSM_MAP_PATH', PHPWG_PLUGINS_PATH . 'osm_map/');
define('OSM_MAP_VERSION', '1.2.0');
// Paramètre anti-cache des fichiers JS/CSS (change à chaque mise à jour des fichiers)
// Version des ressources (?v=…) : date de modification la plus récente de main.inc.php, des scripts et des feuilles de style,
// pour que le navigateur recharge les fichiers JS/CSS modifiés (main.inc.php seul ne change pas toujours lors d'une mise à jour)
$osmme_mt = (int)@filemtime(__FILE__);
foreach ((array)@glob(dirname(__FILE__) . '/{js,css}/*.{js,css}', GLOB_BRACE) as $osmme_f) { $osmme_mt = max($osmme_mt, (int)@filemtime($osmme_f)); }
define('OSM_MAP_ASSET_V', OSM_MAP_VERSION . '.' . $osmme_mt);
unset($osmme_mt, $osmme_f);

// --- Métadonnées du plugin (pour Piwigo) ---
$plugin_info = array(
    'name'        => 'OSM-Map-Plus',  // Nom affiché dans l'interface
    'version'     => OSM_MAP_VERSION, // Version uniformisée
    'description' => 'Plugin Piwigo pour cartes OpenStreetMap enrichies : clustering, géocodeur, filtres par album, panneau liste et création d\'album depuis la carte. Chargement AJAX sans limite, compatible tous thèmes.',
    'author'      => 'Bobcat51',
    'url'         => 'https://github.com/Bobcat51coder/OSM-Map-Plus', // URL correcte du dépôt
    'state'       => 'stable',
);

// --- Initialisation des paramètres par défaut ---
add_event_handler('init', 'osmme_init_conf');
function osmme_init_conf() {
    global $conf;
    // Fichiers de langue du plugin (language/<code>/plugin.lang.php)
    load_language('plugin.lang', OSM_MAP_PATH);
    $defaults = array(
        'osm_map_public'      => '0',
        'osm_map_height'      => '500',
        'osm_map_max_photos'  => '5000',
        'osm_map_zoom'        => '5',
        'osm_map_tile'        => 'carto_voyager',
        'osm_map_tile_geotag' => 'carto_voyager',
        'osm_map_tile_edit'   => 'carto_voyager',
        'osm_map_edit_height' => '400',
        'osm_map_unit_height' => '280',
        'osm_map_tile_photo'  => 'carto_voyager',
        'osm_map_photo_height' => '220',
        'osm_map_hide_if_osm' => '0',
        'osm_map_position'    => 'bottom',
        'osm_map_position_home' => '',
        'osm_map_carto_api_key' => '',
    );
    foreach ($defaults as $key => $val) {
        if (!isset($conf[$key])) {
            conf_update_param($key, $val);
            $conf[$key] = $val;
        }
    }
    // Migration : si l'ancienne valeur par défaut 2000 est encore en base, la passer à 5000
    if (isset($conf['osm_map_max_photos']) && (int)$conf['osm_map_max_photos'] === 2000) {
        conf_update_param('osm_map_max_photos', '5000');
        $conf['osm_map_max_photos'] = '5000';
    }
}
// ── Résout la clé API CartoDB à utiliser, indépendamment du plugin qui l'a
// configurée : priorité à la clé propre d'OSM Map Plus si elle est renseignée,
// sinon repli automatique sur celle de Geo Album (si ce plugin est installé et
// que sa clé est renseignée) — sans se soucier de savoir lequel des deux
// plugins est actuellement actif, seule la présence d'une valeur compte.
// Nettoie aussi les caractères Unicode invisibles (U+2028 etc.) qu'un simple
// trim() PHP ne retire pas et qu'un copier-coller peut introduire.
function osmme_clean_key($key) {
    return trim(preg_replace('/[\x{2028}\x{2029}\x{200B}\x{FEFF}]/u', '', (string)$key));
}
function osmme_resolve_carto_key() {
    global $conf;
    $own = osmme_clean_key($conf['osm_map_carto_api_key'] ?? '');
    if ($own !== '') return $own;
    return osmme_clean_key($conf['geoalbum_carto_api_key'] ?? '');
}

// ── Ajoute la clé API CartoDB (si configurée) à une URL de tuile Carto ───
// Depuis le 26/08/2026, les tuiles raster basemaps.cartocdn.com nécessitent
// une clé API gratuite (https://carto.com/basemaps/apikey/), ajoutée en
// paramètre ?key=VOTRE_CLE. Cf. https://docs.carto.com/faqs/carto-basemaps
function osmme_carto_tile_url($url) {
    $key = osmme_resolve_carto_key();
    if ($key === '') return $url;
    $sep = (strpos($url, '?') === false) ? '?' : '&';
    return $url . $sep . 'key=' . urlencode($key);
}

// ── Lien vers la page d'administration ───────────────────────────────────
add_event_handler('get_admin_plugin_menu_links', 'osmme_admin_menu');
function osmme_admin_menu($menu) {
    array_push($menu, array(
        'NAME' => 'OSM Map Plus',
        'URL'  => get_root_url() . 'admin.php?page=plugin&amp;section=osm_map/admin.php',
    ));
    return $menu;
}

add_event_handler('loc_end_page_header', 'osmme_inject_assets');
add_event_handler('loc_end_page_header',  'osmme_add_menu_entry');
add_event_handler('loc_end_index',        'osmme_inject_map_block');
add_event_handler('loc_end_picture',      'osmme_inject_on_photo_page');

// Hooks admin uniquement — pattern identique à piwigo-openstreetmap
if (defined('IN_ADMIN')) {
    include_once(dirname(__FILE__).'/admin/admin_boot.php');
}


// ── Chargeur Leaflet unique ──────────────────────────────────────────────
// Évite les conflits avec d'autres plugins de cartes (ex. piwigo-openstreetmap) : on n'injecte plus
// notre propre Leaflet dans <head>. Une fois la page chargée, on réutilise le L global s'il existe,
// sinon on charge Leaflet (et MarkerCluster si besoin) ; il n'y a ainsi qu'une seule instance de Leaflet.
function osmme_loader_js() {
    return "window.osmmeLeaflet=window.osmmeLeaflet||function(nc,cb){"
        . "var LJS='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js',"
        . "MJS='https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js';"
        . "function ld(s,n){var e=document.createElement('script');e.src=s;e.onload=n;e.onerror=n;document.head.appendChild(e);}"
        . "function st2(){if(nc&&window.L&&!window.L.markerClusterGroup){ld(MJS,cb);}else{cb();}}"
        . "function go(){if(window.L&&window.L.map){st2();}else{ld(LJS,st2);}}"
        . "if(document.readyState==='complete'){go();}else{window.addEventListener('load',go);}};";
}

function osmme_inject_assets() {
    if (defined('OSMME_WORLDMAP_PAGE')) return;
    global $template, $conf;
    $url = get_root_url() . 'plugins/osm_map/';
    // Forcer le menu Piwigo au-dessus des cartes Leaflet
    // Ne PAS toucher aux z-index internes de Leaflet (marker, tile, etc.)
    $template->append('head_elements',
        '<style>' .
        '.leaflet-container { z-index: 0 !important; }' .
        '.leaflet-container .leaflet-tile{opacity:1!important;visibility:visible!important;max-width:none!important;max-height:none!important;}.leaflet-tile-pane{opacity:1!important;visibility:visible!important;}' .
        '</style>'
    );
    // Marges et couleur du cadre de la carte de la galerie (réglages du plugin ; vide = automatique)
    $osmme_box_css = '';
    foreach (array('top', 'right', 'bottom', 'left') as $side) {
        if (isset($conf['osm_map_margin_' . $side]) && $conf['osm_map_margin_' . $side] !== '') {
            $osmme_box_css .= 'margin-' . $side . ':' . max(0, min(300, (int)$conf['osm_map_margin_' . $side])) . 'px!important;';
        }
    }
    $osmme_bstyle = (isset($conf['osm_map_border_style']) && in_array($conf['osm_map_border_style'], array('outset', 'inset'), true)) ? $conf['osm_map_border_style'] : 'solid';
    foreach (array('top', 'right', 'bottom', 'left') as $side) {
        if (isset($conf['osm_map_border_' . $side]) && $conf['osm_map_border_' . $side] !== '') {
            $bw = max(0, min(100, (int)$conf['osm_map_border_' . $side]));
            $osmme_box_css .= 'border-' . $side . '-width:' . $bw . 'px!important;border-' . $side . '-style:' . ($bw > 0 ? 'solid' : 'none') . '!important;';
        }
    }
    if (!empty($conf['osm_map_border_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $conf['osm_map_border_color'])) {
        $osmme_box_css .= 'border-color:' . $conf['osm_map_border_color'] . '!important;';
    }
    if ($osmme_bstyle !== 'solid') {
        // Biseau : côtés clairs / sombres calculés depuis la couleur du cadre (color-mix ; ignoré par un vieux navigateur → cadre plat)
        $base = (!empty($conf['osm_map_border_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $conf['osm_map_border_color'])) ? $conf['osm_map_border_color'] : '#dddddd';
        $lt = 'color-mix(in srgb,' . $base . ',#fff 65%)';  // haut
        $ll = 'color-mix(in srgb,' . $base . ',#fff 35%)';  // gauche
        $dr = 'color-mix(in srgb,' . $base . ',#000 14%)';  // droite
        $db = 'color-mix(in srgb,' . $base . ',#000 28%)';  // bas
        $c = ($osmme_bstyle === 'outset') ? array($lt, $dr, $db, $ll) : array($db, $ll, $lt, $dr); // haut, droite, bas, gauche
        $osmme_box_css .= 'border-top-color:' . $c[0] . '!important;border-right-color:' . $c[1] . '!important;border-bottom-color:' . $c[2] . '!important;border-left-color:' . $c[3] . '!important;'
                        . 'box-shadow:0 4px 12px rgba(0,0,0,.30)!important;';
    }
    $osmme_shadows = array(
        'none'   => 'none',
        'soft'   => '0 2px 8px rgba(0,0,0,.15)',
        'medium' => '0 6px 18px rgba(0,0,0,.30)',
        'strong' => '0 16px 32px rgba(0,0,0,.45)',
    );
    if (!empty($conf['osm_map_shadow']) && isset($osmme_shadows[$conf['osm_map_shadow']])) {
        $osmme_box_css .= 'box-shadow:' . $osmme_shadows[$conf['osm_map_shadow']] . '!important;'; // après le relief : l'ombre choisie l'emporte
    }
    if ($osmme_box_css !== '') {
        $template->append('head_elements', '<style>#osm-map-container{' . $osmme_box_css . '}</style>');
    }
    // Clé API CartoDB (basemaps.cartocdn.com), lue par map.js / geotag.js
    $carto_key = osmme_resolve_carto_key();
    $template->append('head_elements',
        '<script>window.OSM_CARTO_API_KEY=' . osmme_js($carto_key) . ';</script>'
    );
    // jsDelivr = CDN plus rapide et fiable qu'unpkg pour les assets Leaflet
    $template->append('head_elements',
        '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css" />' . "\n" .
        '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />' . "\n" .
        '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />' . "\n" .
        '<link rel="stylesheet" href="' . $url . 'css/map.css?v=' . OSM_MAP_ASSET_V . '" />' . "\n" .
        // Leaflet n'est plus chargé ici : osmmeLeaflet() réutilise le Leaflet déjà présent (autre plugin) ou charge le sien,
        // pour qu'une seule instance de Leaflet existe sur la page (conflit avec piwigo-openstreetmap)
        '<script>' . osmme_ready_js() . osmme_loader_js() . '</script>'
    );
}

// Chargement des classes Piwigo pour les derivatives
function osmme_load_derivative_classes() {
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    $root = PHPWG_ROOT_PATH;
    if (file_exists($root . "include/derivative_params.inc.php"))
        include_once($root . "include/derivative_params.inc.php");
    if (file_exists($root . "include/derivative_std_params.inc.php"))
        include_once($root . "include/derivative_std_params.inc.php");
    if (file_exists($root . "include/functions_picture.inc.php"))
        include_once($root . "include/functions_picture.inc.php");
}

function osmme_get_image_columns() {
    static $cols = null;
    if ($cols !== null) return $cols;
    $cols = array();
    $res  = pwg_query('DESCRIBE ' . IMAGES_TABLE);
    while ($row = pwg_db_fetch_assoc($res)) {
        $cols[] = $row['Field'];
    }
    return $cols;
}

// Construction URL miniature
// Piwigo stocke les derivatives dans _data/i/upload/YYYY/MM/DD/<hash>-th.jpg
// Le champ path contient : "./upload/YYYY/MM/DD/<hash>.jpg"
// => On remplace "./upload/" par "_data/i/upload/" et on insere "-th" avant lextension
function osmme_build_thumb_url($row, $root) {
    if (empty($row['path'])) return '';
    osmme_load_derivative_classes();
    try {
        $src   = new SrcImage($row);
        $deriv = new DerivativeImage(ImageStdParams::get_by_type(IMG_THUMB), $src);
        $url   = $deriv->get_url();
        // get_url() retourne un chemin relatif type "_data/i/upload/.../hash-th.jpg"
        // On le transforme en URL absolue
        if (strpos($url, 'http') === 0) return $url;
        return $root . ltrim($url, './');
    } catch (Exception $e) {
        // Fallback : reconstruction manuelle
        $path     = preg_replace('/^\.\//', '', $row['path']); // retire "./"
        $dir      = pathinfo($path, PATHINFO_DIRNAME);
        $basename = pathinfo($path, PATHINFO_FILENAME);
        $ext      = pathinfo($path, PATHINFO_EXTENSION);
        return $root . '_data/i/' . $dir . '/' . $basename . '-th.' . $ext;
    }
}

// JSON sûr pour être inséré dans un bloc <script> : « < > & \' " » sont échappés, donc un nom de lieu ou
// une valeur contenant « </script> » ne peut pas sortir du script (XSS)
function osmme_js($v) {
    return json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

// piwigo-openstreetmap est-il actif ? (dans ce cas notre carte reste en bas de page)
function osmme_native_osm_active() {
    global $pwg_loaded_plugins;
    return isset($pwg_loaded_plugins['piwigo-openstreetmap']);
}

// JS : déplace la carte en haut du contenu de la page (repli : reste en bas si aucun conteneur reconnu)
function osmme_move_to_top_js() {
    return '(function(){var w=document.getElementById("osm-map-container");if(!w)return;'
        . 'var s=["#content","#main-content","main",".content"],h=null,i;'
        . 'for(i=0;i<s.length&&!h;i++){h=document.querySelector(s[i]);}'
        . 'if(h&&!h.contains(w)){h.insertBefore(w,h.firstChild);w.style.marginTop="10px";}})();';
}

// ── Compatibilité thèmes : certains thèmes (ex. Macadamia, Piwigo 17) n'affichent pas
// la variable de template « footer_elements » dans leur footer.tpl : la carte, qui y était
// injectée, n'apparaissait donc jamais. On vérifie le footer.tpl réellement utilisé (thème,
// puis thème parent, puis default) et, s'il ne la contient pas, on injecte via le script de pied
// de page de Piwigo (get_combined_scripts), que tous les thèmes affichent.
function osmme_theme_prints_footer_elements() {
    static $r = null;
    if ($r !== null) return $r;
    global $template;
    $r = true; // en cas de doute : comportement historique
    if (!is_object($template) || !isset($template->smarty)) return $r;
    $dirs = (array)$template->smarty->getTemplateDir();
    foreach ($dirs as $d) {
        $f = rtrim($d, '/\\') . '/footer.tpl';
        if (is_file($f)) {
            $r = (strpos((string)@file_get_contents($f), 'footer_elements') !== false);
            break;
        }
    }
    return $r;
}

// Émet un bloc HTML (balisage + <script>) en pied de page, quel que soit le thème
function osmme_emit_footer($html) {
    global $template;
    if (osmme_theme_prints_footer_elements() || !isset($template->scriptLoader)) {
        $template->append('footer_elements', $html);
        return;
    }
    $js = <<<'JSEOF'
(function(){
  var H = __HTML__;
  var host = document.getElementById('the_page') || document.body;
  var tpl = document.createElement('template');
  tpl.innerHTML = H;
  // innerHTML n'exécute pas les <script> : on les retire puis on les rejoue dans l'ordre (src = attente du chargement)
  var scripts = Array.prototype.slice.call(tpl.content.querySelectorAll('script'));
  scripts.forEach(function(s){ s.parentNode.removeChild(s); });
  host.appendChild(tpl.content);
  (function next(){
    var o = scripts.shift(); if (!o) return;
    var n = document.createElement('script');
    if (o.src) { n.onload = n.onerror = next; n.src = o.src; document.body.appendChild(n); }
    else { n.text = o.textContent; document.body.appendChild(n); next(); }
  })();
})();
JSEOF;
    $template->scriptLoader->add_inline(str_replace('__HTML__', osmme_js($html), $js) . "\n", array());
}

// Exécute f dès que le DOM est prêt (tout de suite s'il l'est déjà : cas du pied de page)
function osmme_ready_js() {
    return 'window.osmmeReady=window.osmmeReady||function(f){if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",f);}else{f();}};';
}

// Positions possibles de la grande carte : en haut, en bas, ou pas d'affichage
function osmme_valid_pos($v) { return in_array($v, array('top', 'bottom', 'none'), true); }

// Réglages par album (JSON {id_album: position}) ; absent = suit le réglage général
function osmme_album_positions() {
    global $conf;
    $j = json_decode(isset($conf['osm_map_album_pos']) ? $conf['osm_map_album_pos'] : '{}', true);
    return is_array($j) ? $j : array();
}

// Position effective de la grande carte pour un album : le réglage de l'album l'emporte sur le réglage
// général ; « en haut » devient « en bas » si piwigo-openstreetmap est actif (il affiche déjà sa carte en haut).
// Albums dont le réglage s'applique aussi aux sous-albums (JSON {id_album: 1})
function osmme_album_subflags() {
    global $conf;
    $j = json_decode(isset($conf['osm_map_album_sub']) ? $conf['osm_map_album_sub'] : '{}', true);
    return is_array($j) ? $j : array();
}

function osmme_map_position($cat_id = 0, $is_home = false, $uppercats = '') {
    global $conf;
    $pos = (isset($conf['osm_map_position']) && osmme_valid_pos($conf['osm_map_position'])) ? $conf['osm_map_position'] : 'bottom';
    // Page d'accueil : réglage propre (vide = suit le réglage général)
    if ($is_home && isset($conf['osm_map_position_home']) && osmme_valid_pos($conf['osm_map_position_home'])) {
        $pos = $conf['osm_map_position_home'];
    }
    if ($cat_id > 0) {
        $a = osmme_album_positions();
        if (isset($a[$cat_id]) && osmme_valid_pos($a[$cat_id])) {
            $pos = $a[$cat_id];
        } elseif ((!isset($a[$cat_id]) || $a[$cat_id] !== 'general') && $uppercats !== '') {
            // « general » = l'album a choisi de suivre le réglage général (pas d'héritage). Sinon : réglage du parent le plus proche dont la case « sous-albums » est cochée
            $sf = osmme_album_subflags();
            $anc = array_reverse(array_map('intval', explode(',', $uppercats)));
            foreach ($anc as $aid) {
                if ($aid === $cat_id || $aid <= 0) continue;
                if (!empty($sf[$aid]) && isset($a[$aid]) && osmme_valid_pos($a[$aid])) { $pos = $a[$aid]; break; }
            }
        }
    }
    if ($pos === 'top' && osmme_native_osm_active()) $pos = 'bottom';
    return $pos;
}

function osmme_inject_map_block() {
    if (defined('OSMME_WORLDMAP_PAGE')) return;
    global $template, $conf, $page, $pwg_loaded_plugins;

    // Option : masquer notre carte si piwigo-openstreetmap est actif
    if (!empty($conf['osm_map_hide_if_osm'])
        && $conf['osm_map_hide_if_osm'] == '1'
        && isset($pwg_loaded_plugins['piwigo-openstreetmap'])) {
        return;
    }

    // ── Restriction de page ───────────────────────────────────────────────
    // Autoriser categories, category, flat, et aussi absence de section (page d'accueil)
    $section = isset($page['section']) ? $page['section'] : 'categories';
    if (!in_array($section, array('categories', 'category', 'flat', ''))) {
        return;
    }

    // Position (ou absence d'affichage) : réglage de l'album, sinon réglage général
    $osmme_cat = !empty($page['category']['id']) ? (int)$page['category']['id'] : 0;
    // Page d'accueil = liste des albums racine : ni album, ni vue « à plat »
    $osmme_home = ($osmme_cat === 0 && empty($page['flat']) && in_array($section, array('categories', ''), true));
    $osmme_upper = !empty($page['category']['uppercats']) ? (string)$page['category']['uppercats'] : '';
    $osmme_pos = osmme_map_position($osmme_cat, $osmme_home, $osmme_upper);
    if ($osmme_pos === 'none' && $osmme_cat > 0) {
        // Album lié à un tracé GPX : sa carte s'affiche même si le réglage (général ou d'un album parent) la masque
        include_once(dirname(__FILE__) . '/include/gpx.inc.php');
        $osmme_gl = osmme_gpx_links();
        if (isset($osmme_gl[$osmme_cat])) { $osmme_pos = 'bottom'; }
    }
    if ($osmme_pos === 'none') return;

    $root   = get_root_url();
    $height = isset($conf['osm_map_height']) ? (int)$conf['osm_map_height'] : 500;

    // ── Option : affichage public autorisé ────────────────────────────────
    // Par défaut : carte masquée si non connecté.
    // Mettre $conf['osm_map_public'] = true dans local/config/config.inc.php pour l'activer.
    $allow_public = !empty($conf['osm_map_public']);
    // Détection connexion sans déclencher les vérifications fichiers de Piwigo
    $is_logged    = (isset($_SESSION['pwg_uid']) && (int)$_SESSION['pwg_uid'] > 0);

    if (!$is_logged && !$allow_public) {
        return; // Non connecté et mode public désactivé → on n'affiche rien
    }

    $cols        = osmme_get_image_columns();
    $select_cols = 'i.id, i.name, i.file, i.latitude, i.longitude, i.date_creation';
    if (in_array('path', $cols)) $select_cols .= ', i.path';

    // ── Filtre de visibilité ──────────────────────────────────────────────
    // Si non connecté (mode public), on restreint aux photos dans des albums publics.
    // Si connecté, on affiche tout (selon les droits Piwigo habituels).
    $visibility_join   = '';
    $visibility_where  = '';
    $visibility_join2  = '';
    $visibility_where2 = '';

    if (!$is_logged) {
        // Rejoindre les catégories et filtrer sur status = 'public'
        $visibility_join  = ' INNER JOIN ' . IMAGE_CATEGORY_TABLE . ' AS ic_pub ON ic_pub.image_id = i.id'
                          . ' INNER JOIN ' . CATEGORIES_TABLE . ' AS c_pub ON c_pub.id = ic_pub.category_id';
        $visibility_where = " AND c_pub.status = 'public'";

        $visibility_join2  = ' INNER JOIN ' . IMAGE_CATEGORY_TABLE . ' AS ic_pub2 ON ic_pub2.image_id = i.id'
                           . ' INNER JOIN ' . CATEGORIES_TABLE . ' AS c_pub2 ON c_pub2.id = ic_pub2.category_id';
        $visibility_where2 = " AND c_pub2.status = 'public'";
    }

    // ── Albums avec photos GPS ─────────────────────────────────────────────
    // Si on est dans un album précis, le sélecteur est inutile → on le masque
    $in_single_category = !empty($page['category']['id']);
    $albums = array();
    if (!$in_single_category) {
        $rAlbums = pwg_query('
            SELECT c.id, c.name, c.status,
                COUNT(DISTINCT i.id) AS nb_images,
                (SELECT p.name FROM ' . CATEGORIES_TABLE . ' p WHERE p.id = c.id_uppercat) AS parent_name
            FROM ' . CATEGORIES_TABLE . ' AS c
            INNER JOIN ' . IMAGE_CATEGORY_TABLE . ' AS ic ON ic.category_id = c.id
            INNER JOIN ' . IMAGES_TABLE . ' AS i ON i.id = ic.image_id
            WHERE i.latitude IS NOT NULL AND i.longitude IS NOT NULL
              AND i.latitude <> 0 AND i.longitude <> 0'
              . ($is_logged ? '' : " AND c.status = 'public'") . '
            GROUP BY c.id, c.name, c.status, c.id_uppercat
            HAVING COUNT(DISTINCT i.id) > 0
            ORDER BY c.name ASC, c.id ASC');
        while ($row = pwg_db_fetch_assoc($rAlbums)) {
            $label = $row['name'];
            if (!empty($row['parent_name'])) $label .= ' (' . $row['parent_name'] . ')';
            $label .= ' — ' . $row['nb_images'];
            $row['display_name'] = $label;
            $albums[] = $row;
        }
    }

    // ── Si mode public : vérifier qu'il existe au moins un album public ───
    // (hors album seulement : dans un album, $albums n'est pas rempli ; le comptage ci-dessous,
    // limité aux albums publics pour un visiteur, décide alors de l'affichage)
    if (!$is_logged && !$in_single_category && empty($albums)) {
        return; // Aucun album public avec photos GPS → rien à afficher
    }

    // ── Filtre catégorie courante ─────────────────────────────────────────
    // Si on est dans un album précis ($page['category']), on ne montre que ses photos
    // et celles de ses sous-albums (un album qui ne contient que des sous-albums a aussi sa carte)
    $cat_join  = '';
    $cat_where = '';
    if (!empty($page['category']['id'])) {
        $cat_id   = (int)$page['category']['id'];
        $cat_ids  = array_map('intval', get_subcat_ids(array($cat_id)));
        if (empty($cat_ids)) $cat_ids = array($cat_id);
        $cat_join  = ' INNER JOIN ' . IMAGE_CATEGORY_TABLE . ' AS ic_cat ON ic_cat.image_id = i.id';
        $cat_where = ' AND ic_cat.category_id IN (' . implode(',', $cat_ids) . ')';
    }

    // ── Compter les photos GPS (pour décider d'afficher ou non la carte) ──
    $count_q = 'SELECT COUNT(DISTINCT i.id) AS nb
        FROM ' . IMAGES_TABLE . ' AS i
        LEFT JOIN ' . IMAGE_CATEGORY_TABLE . ' AS ic2 ON ic2.image_id = i.id'
        . $visibility_join2
        . $cat_join . '
        WHERE i.latitude IS NOT NULL AND i.longitude IS NOT NULL
          AND i.latitude <> 0 AND i.longitude <> 0'
        . $visibility_where2
        . $cat_where;
    $count_r = pwg_query($count_q);
    $count_row = pwg_db_fetch_assoc($count_r);
    $total = (int)$count_row['nb'];
    if ($total === 0) return;
    // Les photos sont chargées via osmme-points.php (AJAX) — pas de JSON inline
    $photos = array();

    $js_url = $root . 'plugins/osm_map/js/map.js?v=' . OSM_MAP_ASSET_V;

    // Bouton "Créer album" uniquement pour les utilisateurs connectés
    // « Créer album » : administrateurs uniquement (les autres utilisateurs ne voient que la carte et la liste)
    $btn_album = (function_exists('is_admin') && is_admin())
        ? '&nbsp;<button id="osm-btn-album" title="Créer un album avec les photos visibles">&#128194; Créer album</button>'
        : '';

    $albums_html = '';
    foreach ($albums as $a) {
        $albums_html .= '<option value="' . (int)$a['id'] . '">'
            . htmlspecialchars(isset($a['display_name']) ? $a['display_name'] : $a['name'], ENT_QUOTES)
            . ' (' . (int)$a['nb_images'] . ')</option>';
    }

    $api_url     = $root . 'ws.php';
    $cat_id = !empty($page['category']['id']) ? (int)$page['category']['id'] : 0;

    // Album lié à un tracé GPX (créé depuis la carte GPX) : la carte de l'album affiche ce tracé
    $osmme_gpx_js = '';
    if ($cat_id > 0) {
        include_once(dirname(__FILE__) . '/include/gpx.inc.php');
        $gl = osmme_gpx_links();
        if (isset($gl[$cat_id])) {
            $gall = osmme_gpx_list();
            $gid  = $gl[$cat_id];
            $gjs  = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
            // Photos de la page de vignettes affichée (pour mettre en évidence leur zone sur la carte quand l'album a plusieurs pages)
            $pp = array(); $pp_total = 0;
            if (!empty($page['items']) && is_array($page['items'])) {
                $pp_total = count($page['items']);
                $per = !empty($page['nb_image_page']) ? (int)$page['nb_image_page'] : $pp_total;
                $slice = array_map('intval', array_slice($page['items'], isset($page['start']) ? (int)$page['start'] : 0, $per));
                if ($slice) {
                    $qp = pwg_query('SELECT id, latitude, longitude FROM ' . IMAGES_TABLE . ' WHERE id IN (' . implode(',', $slice) . ')
                        AND latitude IS NOT NULL AND longitude IS NOT NULL AND latitude <> 0 AND longitude <> 0');
                    while ($rp = pwg_db_fetch_assoc($qp)) { $pp[] = array((int)$rp['id'], (float)$rp['latitude'], (float)$rp['longitude']); }
                }
            }
            // Toutes les photos géolocalisées de l'album, dans l'ordre de l'album (navigation par « étapes » de la carte)
            $ap = array();
            if (!empty($page['items']) && is_array($page['items'])) {
                $order = array_slice(array_map('intval', $page['items']), 0, 5000);
                $coords = array();
                foreach (array_chunk($order, 1000) as $ch) {
                    $qa = pwg_query('SELECT id, latitude, longitude FROM ' . IMAGES_TABLE . ' WHERE id IN (' . implode(',', $ch) . ')
                        AND latitude IS NOT NULL AND longitude IS NOT NULL AND latitude <> 0 AND longitude <> 0');
                    while ($ra = pwg_db_fetch_assoc($qa)) { $coords[(int)$ra['id']] = array(round((float)$ra['latitude'], 6), round((float)$ra['longitude'], 6)); }
                }
                foreach ($order as $k => $oid) { if (isset($coords[$oid])) { $ap[] = array($oid, $coords[$oid][0], $coords[$oid][1], $k); } }
            }
            $osmme_manual = 0;
            if ($osmme_cat > 0) { $qm = pwg_query('SELECT image_order FROM ' . CATEGORIES_TABLE . ' WHERE id = ' . (int)$osmme_cat); $rm = pwg_db_fetch_assoc($qm); $osmme_manual = ($rm && stripos((string)$rm['image_order'], 'rank') !== false) ? 1 : 0; }
            $osmme_gpx_js = '<script>window.OSM_GPX_ALBUM_PHOTOS=' . json_encode($ap) . ';window.OSM_GPX_PAGE_PHOTOS=' . json_encode($pp) . ';window.OSM_GPX_PAGE_TOTAL=' . (int)$pp_total . ';window.OSM_GPX_PER_PAGE=' . (int)(!empty($page['nb_image_page']) ? $page['nb_image_page'] : 0) . ';window.OSM_GPX_PAGE_CAT=' . (int)$osmme_cat . ';window.OSM_GPX_MANUAL=' . (int)$osmme_manual . ';'
                . ((function_exists('is_admin') && is_admin()) ? 'window.OSM_GPX_EDIT=' . json_encode(array('ws' => get_root_url() . 'ws.php?format=json', 'token' => get_pwg_token(), 'stages' => $root . 'plugins/osm_map/osmme-gpxstages.php', 'album' => $root . 'plugins/osm_map/osmme-gpxalbum.php', 'gid' => $gid), $gjs) . ';' : '')
                . '</script>'
                . '<script>window.OSM_GPX_LIST=' . json_encode(array(array('id' => $gid, 'title' => $gall[$gid]['title'], 'url' => $root . 'plugins/osm_map/osmme-gpxfile.php?id=' . $gid)), $gjs)
                . ';window.OSM_GPX_AUTO=' . json_encode($gid) . ';</script>'
                . '<script src="' . $root . 'plugins/osm_map/js/gpx-lib.js?v=' . OSM_MAP_ASSET_V . '"></script>'
                . '<script src="' . $root . 'plugins/osm_map/js/gpx-overlay.js?v=' . OSM_MAP_ASSET_V . '"></script>';
        }
    }

    $html = '<div id="osm-map-container">'

        . '<div class="osm-header">'
        . '<span class="osm-title">&#128506; Carte des photos</span>'
        . '<div class="osm-controls">'
        . ($in_single_category ? '' :
             '<label for="osm-album-filter">Votre choix &nbsp;:&nbsp;</label>'
           . '<select id="osm-album-filter">'
           . '<option value="">&#8212; Tous les albums &#8212;</option>'
           . $albums_html
           . '</select>'
           . '&nbsp;')
        . '&nbsp;<span style="font-size:13px;color:#555;white-space:nowrap">Lieu'
        . '<div class="osm-geocoder-wrapper">'
        . '<input type="text" id="osm-geocoder" placeholder="Rechercher&#8230;" autocomplete="off" />'
        . '<div id="osm-geocoder-results" class="osm-geocoder-dropdown"></div>'
        . '</div></span>'
        . '&nbsp;<button id="osm-btn-panel">&#9776; Liste</button>'
        . $btn_album
        . '</div></div>'

        . '<div class="osm-body">'
        . '<div id="osm-map" style="height:' . $height . 'px;"></div>'
        . '<div id="osm-panel" class="osm-panel">'
        . '<div class="osm-panel-header">'
        . '<span id="osm-panel-count">0 photos</span>'
        . '<button id="osm-panel-close" title="Fermer">&#x2715;</button>'
        . '</div>'
        . '<div id="osm-panel-list" class="osm-panel-list"></div>'
        . '</div>'
        . '</div>'

        . '<div class="osm-footer">'
        . '<span class="osm-stats">'
        . '<span id="osm-count-visible">' . $total . '</span>&nbsp;photos affich&eacute;es&nbsp;/&nbsp;'
        . '<span id="osm-count-total">' . $total . '</span>&nbsp;total'
        . '</span></div>'
        . '</div>'

        . '<script>'
        . 'window.OSM_FAV_PLACES=' . osmme_js((function_exists('is_admin') && is_admin()) ? osmme_places_for_batch() : array()) . ';'
        . 'window.OSM_POINTS_URL="' . $root . 'plugins/osm_map/osmme-points.php' . ($cat_id > 0 ? '?cat_id=' . $cat_id : '') . '";'
        . 'window.OSM_PHOTO_URL="' . $root . 'plugins/osm_map/osmme-photo.php";'
        . 'window.OSM_ROOT="' . $root . '";'
        . 'window.OSM_IS_ADMIN=' . ((function_exists('is_admin') && is_admin()) ? 'true' : 'false') . ';'
        . 'window.OSM_API_URL="' . $api_url . '";'
        . '</script>'
        . '<script src="' . $js_url . '"></script>'
        . $osmme_gpx_js
        . '<script>osmmeReady(function(){'
        . ($osmme_pos === 'top' ? osmme_move_to_top_js() : '')
        . 'OSMMap.init({mapHeight:' . $height . ',apiUrl:window.OSM_API_URL,initZoom:' . (int)$conf['osm_map_zoom'] . ',tile:"' . ($conf['osm_map_tile'] ?? 'carto_voyager') . '"});'
        . '});</script>';

    osmme_emit_footer($html);
}

function osmme_inject_on_photo_page() {
    global $template, $picture;

    if (empty($picture['current']['latitude']) || empty($picture['current']['longitude'])) {
        return;
    }

    $lat   = (float)$picture['current']['latitude'];
    $lon   = (float)$picture['current']['longitude'];
    $title = htmlspecialchars(isset($picture['current']['name']) ? $picture['current']['name'] : '', ENT_QUOTES);

    // Réglages : fond par défaut et hauteur (Paramètres du plugin)
    global $conf;
    $photo_height = isset($conf['osm_map_photo_height']) ? max(150, min(800, (int)$conf['osm_map_photo_height'])) : 220;
    $photo_tile   = isset($conf['osm_map_tile_photo']) ? $conf['osm_map_tile_photo'] : 'carto_voyager';
    $plugin_url   = get_root_url() . 'plugins/osm_map/';

    // Vignette de la photo utilisée comme repère sur la carte (repli : repère standard)
    $thumb = '';
    try { $thumb = osmme_build_thumb_url($picture['current'], get_root_url()); } catch (Throwable $e) { $thumb = ''; }

    $cfg = array(
        'lat'    => $lat,
        'lon'    => $lon,
        'title'  => isset($picture['current']['name']) ? (string)$picture['current']['name'] : '',
        'thumb'  => $thumb,
        'tile'   => $photo_tile,
        'pid'    => (int)$picture['current']['id'],
        'root'   => get_root_url(),
        'inPanel' => !osmme_native_osm_active(),
        'cartoUrl' => osmme_carto_tile_url('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png'),
    );
    $label_title = l10n('Photo location');
    $label_osm   = l10n('View in OpenStreetMap');

    $html = '<style>'
        . '.osmme-pin{background:none;border:none;}'
        . '.osmme-pin img{width:60px;height:60px;object-fit:cover;display:block;border:2px solid #fff;border-radius:3px;box-shadow:0 1px 6px rgba(0,0,0,.55);}'
        . '#osmme-pm.osmme-in-panel{width:100%;box-sizing:border-box;flex:0 0 100%;min-width:0;}'
        . '#osmme-pm.osmme-in-panel #osm-photo-map{width:100%!important;margin:0!important;}'
        . '#osmme-pm{margin:10px 0 14px;}'
        . '#osmme-pm .osmme-pm-head{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:0 0 6px;}'
        . '#osmme-pm .osmme-pm-title{font-weight:700;}'
        . '#osmme-pm .osmme-pm-tools select,#osmme-pm .osmme-pm-tools button{font-size:0.8rem;padding:2px 6px;border:1px solid #ccc;border-radius:4px;background:#fff;color:#333;cursor:pointer;}'
        . '#osmme-pm .osmme-pm-link{display:block;margin-top:4px;opacity:.75;}'
        . '</style>'
        . '<div id="osmme-pm" class="osm-photo-map-wrapper">'
        . '<div class="osmme-pm-head"><span class="osmme-pm-title">' . htmlspecialchars($label_title) . '</span>'
        . '<span class="osmme-pm-tools"><select id="osm-photo-basemap" title="Fond de carte"></select> '
        . '<button type="button" id="osm-photo-3d" title="Ouvrir la carte en relief 3D dans un nouvel onglet">&#127956;&#65039; 3D</button></span></div>'
        . '<div id="osm-photo-map" style="height:' . $photo_height . 'px;width:calc(100% - 60px);margin:0 30px;box-sizing:border-box;"></div>'
        . '<a class="osmme-pm-link" href="https://www.openstreetmap.org/?mlat=' . $lat . '&amp;mlon=' . $lon . '#map=15/' . $lat . '/' . $lon . '"'
        . ' target="_blank" rel="noopener">' . htmlspecialchars($label_osm) . '</a>'
        . '<div class="osm-photo-coords">' . htmlspecialchars($label_title) . ' : ' . $lat . ', ' . $lon . '</div></div>'
        . '<script src="' . $plugin_url . 'js/basemaps.js?v=' . OSM_MAP_ASSET_V . '"></script>';

    $js = <<<'JSEOF'
(function(){
  var C = __CFG__;
  var wrap = document.getElementById('osmme-pm');
  if (!wrap) return;

  // Place la carte dans le panneau « Information » du thème (sinon elle reste en bas de page)
  function place() {
    if (!C.inPanel) return true; // piwigo-openstreetmap actif : sa carte occupe le panneau, la nôtre reste en bas
    if (wrap.getAttribute('data-placed')) return true;
    var sels = ['.macadam-info-list', '.imageInfoTable', '#infoTable', '#info-tab .card-body', '#theImageInfos .card-body', '#theImageInfos', '#info-content', '#Information', '.card-info'];
    var host = null, i;
    for (i = 0; i < sels.length && !host; i++) { host = document.querySelector(sels[i]); }
    if (host && !host.contains(wrap)) {
      // Liste de rubriques (dl / tableau d'infos) : on se place AVANT elle plutôt qu'à l'intérieur,
      // sinon certains thèmes (modus…) la traitent comme une colonne et écrasent la carte
      if (/^(DL|TABLE|UL)$/.test(host.tagName) || host.classList.contains('imageInfoTable')) { host.parentNode.insertBefore(wrap, host); }
      else { host.insertBefore(wrap, host.firstChild); }
    } else if (!host) {
      var labs = document.querySelectorAll('dt, .imageInfoLabel, .imageInfo .name, .imageInfo > span');
      for (i = 0; i < labs.length; i++) {
        if (/^\s*(Créée le|Created on|Albums?|Visites|Visits|Date de création)\s*:?\s*$/i.test(labs[i].textContent)) {
          var row = labs[i].closest('.imageInfo') || labs[i].parentElement;
          if (row && row.parentNode) { row.parentNode.insertBefore(wrap, row); host = row.parentNode; }
          break;
        }
      }
    }
    if (host) { wrap.classList.add('osmme-in-panel'); wrap.setAttribute('data-placed', '1'); return true; }
    return false;
  }
  // Garde-fou : si le thème écrase la carte dans le panneau (largeur < 220 px), on la place sous la photo, pleine largeur
  function rescue() {
    if (!wrap.getAttribute('data-placed') || wrap.getBoundingClientRect().width >= 220) return;
    var t = document.getElementById('comments'), r = document.getElementById('theImageAndInfos');
    if (t && t.parentNode) { t.parentNode.insertBefore(wrap, t); }
    else if (r && r.parentNode) { r.parentNode.insertBefore(wrap, r.nextSibling); }
    else { return; }
    wrap.classList.remove('osmme-in-panel');
  }
  [700, 1800].forEach(function(t) { setTimeout(rescue, t); });
  var tries = 0;
  (function again() { if (!place() && tries++ < 5) setTimeout(again, 400); })();

  function init() {
    var L = window.L; if (!L) return;
    var el = document.getElementById('osm-photo-map');
    var m = L.map(el, {fadeAnimation:false, zoomAnimation:false, markerZoomAnimation:false}).setView([C.lat, C.lon], 14);
    if (window.OSMBasemaps) {
      OSMBasemaps.attach(m, {key:C.tile, select:document.getElementById('osm-photo-basemap'), button:document.getElementById('osm-photo-3d'), root:C.root, pid:C.pid, storageKey:'osmme_basemap_photo'});
    } else {
      var b3 = document.getElementById('osm-photo-3d'); if (b3) b3.style.display = 'none';
      var bs = document.getElementById('osm-photo-basemap'); if (bs) bs.style.display = 'none';
      L.tileLayer(C.cartoUrl, {attribution:'&copy; OpenStreetMap &copy; CARTO', maxZoom:19}).addTo(m);
    }
    var mk = L.marker([C.lat, C.lon]);
    if (C.thumb) {
      var img = new Image();
      img.onload = function() {
        mk.setIcon(L.divIcon({className:'osmme-pin', html:'<img src="' + C.thumb.replace(/"/g, '&quot;') + '" alt="">', iconSize:[64, 64], iconAnchor:[32, 32]}));
      };
      img.src = C.thumb;
    }
    mk.addTo(m);
    if (C.title) { mk.bindPopup('<strong></strong>'); mk.on('popupopen', function(e) { e.popup.getElement().querySelector('strong').textContent = C.title; }); }
    [150, 500, 1200, 3000].forEach(function(t) { setTimeout(function() { m.invalidateSize(); }, t); });
    if (window.ResizeObserver) new ResizeObserver(function() { m.invalidateSize(); }).observe(el);
    if (window.IntersectionObserver) new IntersectionObserver(function(en) { if (en[0].isIntersecting) m.invalidateSize(); }).observe(el);
  }
  (window.osmmeLeaflet || function(n, c) { c(); })(false, init);
})();
JSEOF;
    $html .= '<script>' . str_replace('__CFG__', json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), $js) . '</script>';

    osmme_emit_footer($html);
}




// ============================================================================
// GÉOTAGGAGE — Mode unitaire batch manager (hook natif Piwigo)
// ============================================================================
function osmme_places_for_batch() {
    include_once(OSM_MAP_PATH . 'include/places.inc.php');
    try { return osmme_pl_list(); } catch (Throwable $e) { return array(); }
}

// Variables JS partagées par le mode unitaire et l'action par lot (fond, lieux favoris, clé Carto…)
function osmme_batch_head_script() {
    global $conf;
    // Relire depuis DB pour avoir la valeur la plus fraîche
    $res_tk = pwg_query("SELECT value FROM " . CONFIG_TABLE . " WHERE param = 'osm_map_tile_geotag'");
    $row_tk = pwg_db_fetch_assoc($res_tk);
    $tile_key = $row_tk ? $row_tk['value'] : (isset($conf['osm_map_tile_geotag']) ? $conf['osm_map_tile_geotag'] : 'carto_voyager');
    $tiles_map = array(
        'carto_voyager'  => array(osmme_carto_tile_url('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png'), '&copy; OpenStreetMap &copy; CARTO', 19),
        'osm_standard'   => array('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', '&copy; OpenStreetMap contributors', 19),
        'esri_satellite' => array('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', 'Tiles &copy; Esri', 18),
        'opentopo'       => array('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', '&copy; OpenStreetMap &copy; OpenTopoMap', 17),
        'osm_france'     => array('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', '&copy; OpenStreetMap France | &copy; OpenStreetMap contributors', 20),
    );
    $t = isset($tiles_map[$tile_key]) ? $tiles_map[$tile_key] : $tiles_map['carto_voyager'];
    return '<script src="' . get_root_url() . 'plugins/osm_map/js/basemaps.js?v=' . OSM_MAP_ASSET_V . '"></script>'
         . '<script>window.OSM_BATCH_TILE_KEY=' . osmme_js($tile_key) . ';'
         . 'window.OSM_BATCH_ROOT=' . osmme_js(get_root_url()) . ';'
         . 'window.OSM_PLACES=' . osmme_js(osmme_places_for_batch()) . ';'
         . 'window.OSM_CARTO_API_KEY=' . osmme_js(osmme_resolve_carto_key()) . ';'
         . 'window.OSM_BATCH_TOKEN=' . osmme_js(get_pwg_token()) . ';'
         . 'window.OSM_BATCH_TILE_URL="' . addslashes($t[0]) . '";'
         . 'window.OSM_BATCH_TILE_ATTR="' . addslashes($t[1]) . '";'
         . 'window.OSM_BATCH_TILE_MAXZOOM=' . (int)$t[2] . ';</script>';
}

function osmme_loc_end_element_set_unit() {
    global $template, $conf;

    // Sécurité : ne s'exécute que si la variable template existe
    if (!isset($template) || !is_object($template)) return;

    $height = isset($conf['osm_map_unit_height']) ? (int)$conf['osm_map_unit_height'] : 280;
    $tpl    = realpath(dirname(__FILE__) . '/template/batch_unit.tpl');
    if (!$tpl) return;

    $template->append('head_elements', osmme_batch_head_script());

    $template->assign(array(
        'OSM_UNIT_HEIGHT'  => $height,
    ));
    $template->append('PLUGINS_BATCH_MANAGER_UNIT_ELEMENT_SUBTEMPLATE', $tpl);
}



// ============================================================================
// GÉOTAGGAGE — Mode global de la gestion par lot : action « OSM Map Plus »
// (grande carte, recherche de lieu, lieux favoris, fonds de carte ; une même
// position est appliquée à toutes les photos sélectionnées)
// ============================================================================
function osmme_loc_end_element_set_global() {
    global $template, $conf;
    if (!isset($template) || !is_object($template)) return;
    $tpl = realpath(dirname(__FILE__) . '/template/batch_global.tpl');
    if (!$tpl) return;

    $height = isset($conf['osm_map_edit_height']) ? (int)$conf['osm_map_edit_height'] : 400;
    $height = max(300, min(640, $height));

    $template->append('head_elements', osmme_batch_head_script());
    $template->set_filename('osmme_batch_global', $tpl);
    $template->assign(array('OSMME_G_HEIGHT' => $height, 'OSMME_G_TOKEN' => get_pwg_token()));
    $template->append('element_set_global_plugins_actions', array(
        'ID'      => 'osmmap_plus',
        'NAME'    => '&#127760; OSM Map Plus',
        'CONTENT' => $template->parse('osmme_batch_global', true),
    ));
}

function osmme_element_set_global_action($action, $collection) {
    global $page;
    if ($action !== 'osmmap_plus') return;
    if (!function_exists('is_admin') || !is_admin()) return;
    check_pwg_token();
    $ids = array_values(array_filter(array_map('intval', (array)$collection)));
    if (!$ids) { $page['warnings'][] = 'OSM Map Plus : aucune photo sélectionnée.'; return; }
    $in = implode(',', $ids);
    $lat = isset($_POST['osmme_g_lat']) ? trim($_POST['osmme_g_lat']) : '';
    $lon = isset($_POST['osmme_g_lon']) ? trim($_POST['osmme_g_lon']) : '';

    if (!empty($_POST['osmme_g_clear'])) {
        pwg_query('UPDATE ' . IMAGES_TABLE . ' SET latitude=NULL, longitude=NULL WHERE id IN (' . $in . ')');
        $page['infos'][] = 'OSM Map Plus : GPS effacé pour ' . count($ids) . ' photo(s).';
        return;
    }
    $lat = str_replace(',', '.', $lat);
    $lon = str_replace(',', '.', $lon);
    if ($lat === '' || $lon === '') {
        $page['errors'][] = 'OSM Map Plus : choisissez une position sur la carte (latitude/longitude vides).';
        return;
    }
    if (!is_numeric($lat) || !is_numeric($lon)
        || (float)$lat < -90 || (float)$lat > 90 || (float)$lon < -180 || (float)$lon > 180) {
        $page['errors'][] = 'OSM Map Plus : valeurs invalides (latitude -90→90, longitude -180→180).';
        return;
    }
    pwg_query('UPDATE ' . IMAGES_TABLE . ' SET latitude=' . (float)$lat . ', longitude=' . (float)$lon . ' WHERE id IN (' . $in . ')');
    $page['infos'][] = 'OSM Map Plus : position ' . (float)$lat . ', ' . (float)$lon . ' enregistrée pour ' . count($ids) . ' photo(s).';
}

// ============================================================================
// Injection Leaflet en admin (batch manager mode unitaire uniquement)
// ============================================================================
function osmme_inject_leaflet_admin() {
    // Uniquement sur batch_manager mode unit
    if (!isset($_GET['page']) || $_GET['page'] !== 'batch_manager') return;
    // mode unitaire, ou mode global (par défaut quand « mode » est absent) pour l'action « OSM Map Plus »
    $mode = isset($_GET['mode']) ? $_GET['mode'] : 'global';
    if ($mode !== 'unit' && $mode !== 'global') return;

    global $template;
    $template->append('head_elements',
        '<script>window.OSM_CARTO_API_KEY=' . osmme_js(osmme_resolve_carto_key()) . ';</script>' .
        '<style>.leaflet-container .leaflet-tile{opacity:1!important;visibility:visible!important;max-width:none!important;max-height:none!important;}.leaflet-tile-pane{opacity:1!important;visibility:visible!important;}</style>' .
        '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />' . "\n" .
        '<script>' . osmme_loader_js() . '</script>'
    );
}

// ============================================================================
// Onglet OpenStreetMap sur la page d'édition photo (comme OSM Geotag)




// ============================================================================
// Ajouter entrée de menu dans la galerie via loc_end_page_header
// ============================================================================
function osmme_add_menu_entry() {
    if (defined('OSMME_WORLDMAP_PAGE')) return;
    global $user, $template;
    if (empty($user) || !isset($user['status'])) return;
    if ($user['status'] === 'guest') return;
    $url = get_root_url() . 'plugins/osm_map/osmmap_plus.php';
    // Dans l'administration (menu « Configuration » à gauche), l'entrée mène aux réglages du plugin, pas à la carte
    if (defined('IN_ADMIN')) {
        if (!function_exists('is_admin') || !is_admin()) return;
        $url = get_root_url() . 'admin.php?page=plugin-osm_map';
    }
    $selected = isset($_GET['osm_worldmap']) ? 'true' : 'false';
    // Injecté via JS (menus très différents selon les thèmes : modus/default = « dd ul », Bootstrap = menu déroulant « Explorer »)
    $inner = '&#127760; OSM Map Plus';
    $js = <<<'JSEOF'
document.addEventListener('DOMContentLoaded', function () {
  var href = __HREF__, label = __LABEL__;
  if (document.querySelector('a[data-osmme-menu]')) return;
  function mk(tag, cls, inner) { var e = document.createElement(tag); if (cls) e.className = cls; e.innerHTML = inner; return e; }
  var keys = 'a[href*="search.php"],a[href*="about.php"],a[href*="tags.php"],a[href*="random.php"],a[href*="comments.php"],a[href*="notification.php"],a[href*="/most_visited"],a[href*="/recent_pics"],a[href*="/recent_cats"],a[href*="/favorites"],a[href*="calendar"]';

  // 1) Thèmes classiques (modus, default, elegant…) : liste « dd ul » du menu
  var lists = document.querySelectorAll('dd ul'), mn = null, i;
  for (i = 0; i < lists.length; i++) {
    if (lists[i].querySelector('a[href*=search],a[href*=about],a[href*=recent]')) { mn = lists[i]; break; }
  }
  if (mn) {
    var li = mk('li', '', '<a href="' + href + '" data-osmme-menu="1">' + label + '</a>');
    mn.appendChild(li);
    return;
  }

  // 1b) Thème Macadam : panneau latéral « Explorer » (ul.album-dropdown-list > li > div.tag-item-row > a)
  var panels = document.querySelectorAll('.sidebar-dropdown-menu'), mac = null;
  for (i = 0; i < panels.length && !mac; i++) {
    var ttl = panels[i].querySelector('.dropdown-menu-title');
    if (ttl && /d[e\u00e9]couvrir|explor|discover/i.test(ttl.textContent)) { mac = panels[i].querySelector('ul'); }
  }
  if (!mac) {   // sinon le panneau qui contient les liens de navigation habituels
    for (i = 0; i < panels.length && !mac; i++) {
      if (panels[i].querySelectorAll(keys).length >= 3) { mac = panels[i].querySelector('ul'); }
    }
  }
  if (mac) {
    var mli = mk('li', '', '<div class="tag-item-row"><a href="' + href + '" data-osmme-menu="1">' + label + '</a></div>');
    var geo = mac.querySelector('a[href*="geoalbum"]'), gli = geo ? geo.closest('li') : null;
    if (gli && gli.parentNode === mac) { mac.insertBefore(mli, gli.nextSibling); }   // juste après « Albums géo »
    else { mac.appendChild(mli); }
    return;
  }

  // 2) Thèmes Bootstrap (Bootstrap Darkroom, Bootstrap Default…) : menu déroulant « Explorer »
  var drops = document.querySelectorAll('.navbar .dropdown-menu, nav .dropdown-menu, .dropdown-menu'), best = null, bestN = 0;
  // a) menu dont le titre est « Découvrir / Explorer / Explore / Discover »
  for (i = 0; i < drops.length && !best; i++) {
    var tg = drops[i].parentNode && drops[i].parentNode.querySelector('.dropdown-toggle');
    if (tg && /d[e\u00e9]couvrir|explor|discover/i.test(tg.textContent)) { best = drops[i]; }
  }
  // b) sinon le menu qui contient le plus de liens « de navigation » (recherche, à propos, favoris, au hasard…)
  if (!best) {
    for (i = 0; i < drops.length; i++) {
      var n = drops[i].querySelectorAll(keys).length;
      if (n > bestN) { best = drops[i]; bestN = n; }
    }
    if (bestN < 3) { best = null; }
  }
  if (best) {
    var sample = best.querySelector('a.dropdown-item') || best.querySelector('a');
    var isList = best.tagName === 'UL' || best.tagName === 'OL';
    var a = mk('a', sample ? sample.className : 'dropdown-item', label);
    a.href = href; a.setAttribute('data-osmme-menu', '1');
    if (isList) { var l2 = mk('li', '', ''); l2.appendChild(a); best.appendChild(l2); }
    else { best.appendChild(a); }
    return;
  }

  // 3) Dernier recours : entrée dans la barre de navigation Bootstrap
  var nav = document.querySelector('.navbar-nav');
  if (nav) {
    var item = mk('li', 'nav-item', '<a class="nav-link" href="' + href + '" data-osmme-menu="1">' + label + '</a>');
    nav.appendChild(item);
    return;
  }
  // 4) Aucun menu reconnu : dernière liste « dd ul » si elle existe
  if (lists.length) { lists[lists.length - 1].appendChild(mk('li', '', '<a href="' + href + '" data-osmme-menu="1">' + label + '</a>')); }
});
JSEOF;
    $js = str_replace(array('__HREF__', '__LABEL__'), array(osmme_js($url), osmme_js($inner)), $js);
    $template->append('head_elements', '<script>' . $js . '</script>');
}


// ============================================================================
// Page « Propriétés » d'un album : option d'affichage de la carte (prend la main sur le réglage général)
// ============================================================================
function osmme_cat_modify() {
    global $template, $conf;
    if (!isset($template) || !is_object($template)) return;
    if (!function_exists('is_admin') || !is_admin()) return;
    $cat_id = isset($_GET['cat_id']) ? (int)$_GET['cat_id'] : 0;
    if ($cat_id <= 0) return;

    // Enregistrement (avant l'affichage de la valeur courante)
    if (isset($_POST['submit']) && isset($_POST['osmme_album_display'])
        && isset($_POST['pwg_token']) && $_POST['pwg_token'] === get_pwg_token()) {
        $v = !empty($_POST['osmme_album_del']) ? '' : $_POST['osmme_album_display'];
        $all = osmme_album_positions();
        if (osmme_valid_pos($v)) { $all[$cat_id] = $v; } else { unset($all[$cat_id]); }
        $json = json_encode((object)$all);
        conf_update_param('osm_map_album_pos', $json);
        $conf['osm_map_album_pos'] = $json;
        $sfl = osmme_album_subflags();
        if (osmme_valid_pos($v) && !empty($_POST['osmme_album_sub'])) { $sfl[$cat_id] = 1; } else { unset($sfl[$cat_id]); }
        $sjson = json_encode((object)$sfl);
        conf_update_param('osm_map_album_sub', $sjson);
        $conf['osm_map_album_sub'] = $sjson;
    }

    $all = osmme_album_positions();
    $cur = (isset($all[$cat_id]) && osmme_valid_pos($all[$cat_id])) ? $all[$cat_id] : '';
    $isGeneral = (isset($all[$cat_id]) && $all[$cat_id] === 'general');
    if ($isGeneral) $cur = 'general';
    $curSub = ($cur !== '' && !empty(osmme_album_subflags()[$cat_id])) ? true : false;
    $labels = array('top' => 'En haut', 'bottom' => 'En bas', 'none' => 'Pas d\'affichage');
    $gen = (isset($conf['osm_map_position']) && osmme_valid_pos($conf['osm_map_position'])) ? $conf['osm_map_position'] : 'bottom';

    // Sans réglage propre : l'album peut hériter du réglage d'un parent dont la case « sous-albums » est cochée
    $inhLabel = '';
    if ($cur === '' || $cur === 'general') {
        $r = pwg_db_fetch_assoc(pwg_query('SELECT uppercats FROM ' . CATEGORIES_TABLE . ' WHERE id = ' . $cat_id));
        if ($r && $r['uppercats'] !== '') {
            $sf = osmme_album_subflags();
            foreach (array_reverse(array_map('intval', explode(',', $r['uppercats']))) as $aid) {
                if ($aid === $cat_id || $aid <= 0) continue;
                if (!empty($sf[$aid]) && isset($all[$aid]) && osmme_valid_pos($all[$aid])) {
                    $n = pwg_db_fetch_assoc(pwg_query('SELECT name FROM ' . CATEGORIES_TABLE . ' WHERE id = ' . $aid));
                    $inhLabel = 'Hérité de « ' . strip_tags(trim(strip_tags(isset($n['name']) ? $n['name'] : '#' . $aid))) . ' » (' . $labels[$all[$aid]] . ')';
                    break;
                }
            }
        }
    }
    $opts = '<option value=""' . ($cur === '' ? ' selected' : '') . '>' . ($inhLabel !== '' ? $inhLabel : 'Général (' . $labels[$gen] . ')') . '</option>';
    // Album qui hériterait d'un parent : option pour suivre le réglage général à la place
    if ($inhLabel !== '' || $cur === 'general') {
        $opts .= '<option value="general"' . ($cur === 'general' ? ' selected' : '') . '>Général (' . $labels[$gen] . ') — sans héritage</option>';
    }
    foreach ($labels as $k => $l) {
        $opts .= '<option value="' . $k . '"' . ($cur === $k ? ' selected' : '') . '>' . $l . '</option>';
    }
    $note = osmme_native_osm_active() ? ' (piwigo-openstreetmap est actif : « En haut » est traité comme « En bas ».)' : '';
    $cfg = array(
        'catId' => $cat_id,
        'token' => get_pwg_token(),
        'url'   => get_root_url() . 'plugins/osm_map/osmme-albumpos.php',
        'title' => 'OSM Map Plus — carte de l\'album',
        'shortTitle' => 'OSM Map Plus',
        'help'  => 'Prend la main sur le réglage général d\'OSM Map Plus pour cet album.' . $note,
        'opts'  => $opts,
        'saved' => 'Enregistré',
        'sub'   => $curSub,
        'subLabel' => 'Appliquer aux sous-albums',
        'hasOwn' => ($cur !== ''),
        'delLabel' => 'Supprimer le réglage',
        'delHelp' => 'Supprime le réglage de cet album : il suivra de nouveau le réglage général.',
    );

    $js = <<<'JSEOF'
document.addEventListener('DOMContentLoaded', function () {
  if (document.getElementById('osmme-cat-row')) return;
  var C = __CFG__;
  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

  // Piwigo 16+ : page sans <form>, enregistrement en AJAX -> on enregistre le choix dès qu'il change
  var box = document.querySelector('.cat-modify-form');
  if (box) {
    var row = document.createElement('div');
    row.className = 'cat-modify-input-container';
    row.id = 'osmme-cat-row';
    var cbs = 'display:inline-flex;align-items:center;justify-content:flex-start;text-align:left;gap:6px;margin:0;font-weight:normal;font-size:0.95rem;color:inherit;text-transform:none;line-height:1.3;',
        cbi = 'width:auto;height:auto;margin:0;flex:none;position:static;';
    // Disposition compacte (3 lignes max) : [titre + menu] / [cases + message]
    row.innerHTML = '<div style="display:flex;align-items:center;gap:10px;">'
      + '<label for="osmme-album-display" title="' + esc(C.help) + '" style="margin:0;white-space:nowrap;">&#127760; ' + esc(C.shortTitle) + ' <span style="cursor:help;font-weight:normal;color:#777;">&#9432;</span></label>'
      + '<select id="osmme-album-display" style="flex:1;min-width:0;padding:10px 12px;border:none;background:#f3f3f3;font-size:1rem;color:inherit;">' + C.opts + '</select></div>'
      + '<div style="display:flex;align-items:center;flex-wrap:wrap;gap:6px 18px;margin-top:8px;">'
      + '<label title="Le réglage s\'applique aussi aux sous-albums (sauf ceux qui ont leur propre réglage)." style="' + cbs + '"><input type="checkbox" style="' + cbi + '" id="osmme-album-sub"' + (C.sub ? ' checked' : '') + '> ' + esc(C.subLabel) + '</label>'
      + '<label id="osmme-album-delrow" title="' + esc(C.delHelp) + '" style="' + cbs + 'display:' + (C.hasOwn ? 'inline-flex' : 'none') + ';"><input type="checkbox" style="' + cbi + '" id="osmme-album-del"> ' + esc(C.delLabel) + '</label>'
      + '</div>';
    // Placement : dans le formulaire, après le dernier interrupteur (comme en Piwigo 16)
    var sw = box.querySelectorAll('.cat-modify-switch-container'), last = sw.length ? sw[sw.length - 1] : null;
    if (last && last.parentNode === box) { box.insertBefore(row, last.nextSibling); } else { box.appendChild(row); }
    // Piwigo 17 : certains conteneurs ont une hauteur fixe et coupent le contenu (EditorPlus/CKEditor allongent aussi
    // la description). On lève la coupure sur les parents concernés : le bloc s'affiche en entier, la page défile.
    function osmmeUnclip() {
      for (var p = row.parentElement; p && p !== document.body && p.id !== 'the_page'; p = p.parentElement) {
        var cs = getComputedStyle(p), clips = /hidden|clip|auto|scroll/.test(cs.overflowY);
        var fixedH = cs.maxHeight !== 'none' || (clips && p.scrollHeight > p.clientHeight + 1);
        if (clips && fixedH) { p.style.overflow = 'visible'; p.style.overflowY = 'visible'; p.style.maxHeight = 'none'; p.style.height = 'auto'; }
      }
    }
    osmmeUnclip();
    [100, 400, 1000, 2000].forEach(function (t) { setTimeout(osmmeUnclip, t); });
    window.addEventListener('resize', osmmeUnclip);
    if (window.ResizeObserver) { new ResizeObserver(osmmeUnclip).observe(box); }
    var sel = document.getElementById('osmme-album-display');
    var subc = document.getElementById('osmme-album-sub');
    var delc = document.getElementById('osmme-album-del'), delrow = document.getElementById('osmme-album-delrow');
    function sync() {
      var noSub = (sel.value === '' || sel.value === 'general'); subc.disabled = noSub; if (noSub) subc.checked = false;
      delrow.style.display = (sel.value === '') ? 'none' : 'inline-flex'; if (sel.value === '') delc.checked = false;
    }
    sync();
    // Bulle de confirmation : affichée sur la ligne du menu « OSM Map Plus », à droite de celui-ci,
    // donc visible même quand la mise en page de Piwigo 17 coupe le contenu, et sans masquer le bouton d'enregistrement.
    var toastTimer = null;
    function toast(text, ok) {
      var t = document.getElementById('osmme-toast');
      if (!t) {
        t = document.createElement('div'); t.id = 'osmme-toast'; t.setAttribute('role', 'status'); t.setAttribute('aria-live', 'polite');
        t.style.cssText = 'position:absolute;z-index:2147483000;max-width:min(420px,calc(100vw - 32px));box-sizing:border-box;padding:7px 14px;border-radius:8px;'
          + 'color:#fff;font-size:14px;line-height:1.35;box-shadow:0 6px 20px rgba(0,0,0,.3);opacity:0;transform:translateY(6px);transition:opacity .2s,transform .2s;pointer-events:none;';
        document.body.appendChild(t);
      }
      t.style.background = ok ? '#2e7d32' : '#c62828';
      t.textContent = text;
      var r = row.getBoundingClientRect(), w = t.offsetWidth, h = t.offsetHeight;
      var sr = sel.getBoundingClientRect();
      // Sur la ligne du menu, à droite de celui-ci ; repli sous le menu si la place manque à droite
      var left = sr.right + 12, top = sr.top + (sr.height - h) / 2;
      if (left + w > window.innerWidth - 8) { left = Math.max(8, Math.min(r.right - w, window.innerWidth - w - 8)); top = sr.bottom + 3; }
      if (top < 8) top = 8; if (top > window.innerHeight - h - 8) top = window.innerHeight - h - 8;
      t.style.left = (left + window.pageXOffset) + 'px'; t.style.top = (top + window.pageYOffset) + 'px';
      void t.offsetWidth;
      t.style.opacity = '1'; t.style.transform = 'translateY(0)';
      clearTimeout(toastTimer);
      toastTimer = setTimeout(function () { t.style.opacity = '0'; t.style.transform = 'translateY(6px)'; }, ok ? 4500 : 7000);
    }
    function send() {
      sync();
      var fd = new FormData();
      fd.append('cat_id', C.catId); fd.append('pos', sel.value); fd.append('sub', subc.checked ? '1' : '0'); fd.append('pwg_token', C.token);
      fetch(C.url, {method: 'POST', body: fd, credentials: 'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d && d.ok) {
            var text = '✓ ' + C.saved;
            // Nombre de sous-albums concernés quand la case est cochée (réglage propre à l'album, pas « général »)
            if (subc.checked && !subc.disabled) {
              var n = (typeof d.subs === 'number') ? d.subs : null;
              if (n !== null) text += n > 0 ? ' — ' + n + (n > 1 ? ' sous-albums mis à jour' : ' sous-album mis à jour') : ' — aucun sous-album concerné';
            }
            toast(text, true);
          } else { toast('✗ Erreur : réglage non enregistré', false); }
        })
        .catch(function () { toast('✗ Erreur : réglage non enregistré', false); });
    }
    sel.addEventListener('change', send);
    delc.addEventListener('change', function () { if (delc.checked) { sel.value = ''; send(); } });
    subc.addEventListener('change', send);
    return;
  }

  // Anciennes versions de Piwigo : formulaire classique, enregistré avec le bouton « Valider »
  var f = document.getElementById('catModify') || document.querySelector('form[action*="cat_modify"], form[action*="album-"]');
  if (!f) { var b0 = document.querySelector('input[name="submit"]'); f = b0 && b0.form; }
  if (!f) return;
  var p = document.createElement('p');
  p.id = 'osmme-cat-row'; p.style.margin = '16px 0';
  p.innerHTML = '<strong>&#127760; ' + esc(C.title) + '</strong><br><select name="osmme_album_display" style="margin-top:4px;">' + C.opts + '</select><br><label><input type="checkbox" name="osmme_album_sub" value="1"' + (C.sub ? ' checked' : '') + '> ' + esc(C.subLabel) + '</label><br>' + (C.hasOwn ? '<label><input type="checkbox" name="osmme_album_del" value="1"> ' + esc(C.delLabel) + '</label><br>' : '') + '<span style="color:#777;font-size:0.9em;">' + esc(C.help) + '</span>';
  var btn = f.querySelector('input[name="submit"], button[name="submit"]');
  var anchor = btn ? (btn.closest('p, .formButtons, .buttons, div') || btn) : null;
  if (anchor && anchor.parentNode && f.contains(anchor)) { anchor.parentNode.insertBefore(p, anchor); } else { f.appendChild(p); }
});
JSEOF;
    $js = str_replace('__CFG__', json_encode($cfg, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE), $js);
    $template->append('head_elements', '<script>' . $js . '</script>');
}
