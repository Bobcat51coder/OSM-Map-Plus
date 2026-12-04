<?php
/**
 * OSM Map Plus — enregistrement du réglage d'affichage de la carte pour un album
 * (appelé par la page « Propriétés » de l'album, Piwigo 16+ : enregistrement en AJAX)
 *   POST cat_id, pos ('' = réglage général | top | bottom | none), sub (0|1, facultatif : s'applique aux sous-albums), pwg_token
 */
define('PHPWG_ROOT_PATH', '../../');
ob_start();
include_once(PHPWG_ROOT_PATH . 'include/common.inc.php');
ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!function_exists('is_admin') || !is_admin()) { echo json_encode(array('error' => 'forbidden')); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(array('error' => 'bad request')); exit; }
check_pwg_token();

$cat_id = isset($_POST['cat_id']) ? (int)$_POST['cat_id'] : 0;
$pos    = isset($_POST['pos']) ? (string)$_POST['pos'] : '';
if ($cat_id <= 0 || !in_array($pos, array('', 'top', 'bottom', 'none', 'general'), true)) { echo json_encode(array('error' => 'invalid')); exit; }

$all = json_decode(isset($conf['osm_map_album_pos']) ? $conf['osm_map_album_pos'] : '{}', true);
if (!is_array($all)) $all = array();
if ($pos === '') { unset($all[$cat_id]); } else { $all[$cat_id] = $pos; }
conf_update_param('osm_map_album_pos', json_encode((object)$all));

// Case « appliquer aux sous-albums » (facultative : sans paramètre, l'état est conservé)
$sf = json_decode(isset($conf['osm_map_album_sub']) ? $conf['osm_map_album_sub'] : '{}', true);
if (!is_array($sf)) $sf = array();
if ($pos === '' || $pos === 'general') { unset($sf[$cat_id]); }
elseif (isset($_POST['sub'])) { if ($_POST['sub'] === '1') { $sf[$cat_id] = 1; } else { unset($sf[$cat_id]); } }
// Un sous-album reçoit un réglage différent de celui de son parent coché : ce parent ne s'applique plus
// à l'ensemble de ses sous-albums -> sa case « Appliquer aux sous-albums » est décochée.
$unflagged = 0;
if ($pos !== '') {
    $r = pwg_db_fetch_assoc(pwg_query('SELECT uppercats FROM ' . CATEGORIES_TABLE . ' WHERE id = ' . $cat_id));
    if ($r && $r['uppercats'] !== '') {
        $gen = (isset($conf['osm_map_position']) && in_array($conf['osm_map_position'], array('top', 'bottom', 'none'), true)) ? $conf['osm_map_position'] : 'bottom';
        $mine = ($pos === 'general') ? $gen : $pos;
        foreach (array_reverse(array_map('intval', explode(',', $r['uppercats']))) as $aid) {
            if ($aid === $cat_id || $aid <= 0) continue;
            if (!empty($sf[$aid]) && isset($all[$aid]) && in_array($all[$aid], array('top', 'bottom', 'none'), true)) {
                if ($all[$aid] !== $mine) {
                    // La case reste cochée si d'autres sous-albums héritent encore de ce parent
                    $stillUsed = false;
                    $q = pwg_query('SELECT id, uppercats FROM ' . CATEGORIES_TABLE);
                    while (!$stillUsed && ($c = pwg_db_fetch_assoc($q))) {
                        $cid = (int)$c['id'];
                        if ($cid === $cat_id || $cid === $aid || isset($all[$cid])) continue;   // lui-même, le parent, ou albums ayant un réglage propre
                        $chain = array_reverse(array_map('intval', explode(',', $c['uppercats'])));
                        foreach ($chain as $x) {
                            if ($x === $cid || $x <= 0) continue;
                            if (!empty($sf[$x]) && isset($all[$x]) && in_array($all[$x], array('top', 'bottom', 'none'), true)) { if ($x === $aid) $stillUsed = true; break; }
                        }
                    }
                    if (!$stillUsed) { unset($sf[$aid]); $unflagged = $aid; }
                }
                break;
            }
        }
    }
}
conf_update_param('osm_map_album_sub', json_encode((object)$sf));

// Nombre de sous-albums qui suivent maintenant ce réglage (case « sous-albums » cochée) :
// descendants sans réglage propre dont l'ancêtre le plus proche ayant un réglage appliqué aux sous-albums est cet album.
$subs = 0; $subFlag = !empty($sf[$cat_id]) && in_array($pos, array('top', 'bottom', 'none'), true);
if ($subFlag) {
    $q = pwg_query('SELECT id, uppercats FROM ' . CATEGORIES_TABLE);
    while ($c = pwg_db_fetch_assoc($q)) {
        $cid = (int)$c['id'];
        if ($cid === $cat_id || isset($all[$cid])) continue;
        foreach (array_reverse(array_map('intval', explode(',', $c['uppercats']))) as $x) {
            if ($x === $cid || $x <= 0) continue;
            if (!empty($sf[$x]) && isset($all[$x]) && in_array($all[$x], array('top', 'bottom', 'none'), true)) { if ($x === $cat_id) $subs++; break; }
        }
    }
}
echo json_encode(array('ok' => true, 'pos' => $pos, 'unflagged' => $unflagged, 'sub' => $subFlag, 'subs' => $subs));
