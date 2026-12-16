<?php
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
 
// OSM Map Enhanced — admin_boot.php
// Chargé uniquement en admin (IN_ADMIN), pattern identique à piwigo-openstreetmap
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

// Hook batch manager mode unitaire
add_event_handler('loc_end_element_set_unit', 'osmme_loc_end_element_set_unit');

// Hook batch manager mode global : action « OSM Map Plus » (carte + recherche pour la sélection)
add_event_handler('loc_end_element_set_global', 'osmme_loc_end_element_set_global');
add_event_handler('element_set_global_action', 'osmme_element_set_global_action', EVENT_HANDLER_PRIORITY_NEUTRAL, 2);

// Page « Propriétés » d'un album : option d'affichage de la carte (prend la main sur le réglage général)
add_event_handler('loc_begin_cat_modify', 'osmme_cat_modify');

// Injection Leaflet sur batch_manager (modes unit et global)
add_event_handler('loc_end_page_header', 'osmme_inject_leaflet_admin');

// Onglet OpenStreetMap sur la page d'édition photo
add_event_handler('tabsheet_before_select', 'osmme_photo_add_tab', 50, 2);
function osmme_photo_add_tab($sheets, $id)
{
    if ($id == 'photo') {
        $image_id = isset($_GET['image_id']) ? (int)$_GET['image_id'] : 0;
        $base = get_root_url() . 'admin.php?page=photo-' . $image_id;

        // Corriger les URLs natives mal construites (commencent par '-')
        foreach ($sheets as $key => &$sheet) {
            if (isset($sheet['url']) && substr($sheet['url'], 0, 1) === '-') {
                $sheet['url'] = $base . $sheet['url'];
            }
        }
        unset($sheet);

        $sheets['osmme_enhanced'] = array(
            'caption' => '&#127760; OSM Map Plus',
            'url'     => get_root_url() . 'admin.php?page=plugin&amp;section=osm_map/admin/photo_edit.php&amp;image_id=' . $image_id,
        );
    }
    return $sheets;
}

// ── Gestion des albums : pastille « 🥾 GPX » sur les albums liés à un tracé GPX (comme « Geo Album » pour ses albums) ──
add_event_handler('loc_begin_admin_page', 'osmme_admin_albums_gpx_badges');
function osmme_admin_albums_gpx_badges() {
    global $page, $template;
    if (empty($page['page']) || $page['page'] !== 'albums') return;
    if (!isset($template) || !is_object($template)) return;
    include_once(dirname(__FILE__) . '/../include/gpx.inc.php');
    $links = osmme_gpx_links();
    if (!$links) return;
    $list = osmme_gpx_list();
    $map = array();
    foreach ($links as $cat => $gid) { $map[(string)$cat] = isset($list[$gid]) ? $list[$gid]['title'] : 'GPX'; }
    $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
    $js = <<<'JSEOF'
(function () {
  var M = window.OSM_GPX_ALBUMS || {};
  var st = document.createElement('style');
  st.textContent = '.osmme-gpx-badge{display:inline-flex;align-items:center;align-self:center;margin-left:12px;padding:3px 10px;border-radius:12px;background:#e8f5e9;color:#2e7d32;font-size:12px;font-weight:600;white-space:nowrap;cursor:default}';
  document.head.appendChild(st);
  function mark() {
    Object.keys(M).forEach(function (id) {
      var li = document.getElementById('cat-' + id); if (!li) return;
      var c = li.querySelector('.move-cat-title-container');
      if (!c || !c.parentNode || c.parentNode.querySelector('.osmme-gpx-badge')) return;
      var b = document.createElement('span');
      b.className = 'osmme-gpx-badge'; b.textContent = '🥾 GPX';
      b.title = 'La carte de cet album affiche le tracé : ' + M[id];
      c.parentNode.insertBefore(b, c.nextSibling);
    });
  }
  new MutationObserver(mark).observe(document.documentElement, { childList: true, subtree: true });
  document.addEventListener('DOMContentLoaded', mark); mark();
})();
JSEOF;
    $template->append('head_elements', '<script>window.OSM_GPX_ALBUMS=' . json_encode((object)$map, $flags) . ';' . $js . '</script>');
}
