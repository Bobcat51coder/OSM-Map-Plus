<?php
/**
 * OSM Map Plus — Sert un fichier GPX envoyé depuis l'administration (osmme-gpxfile.php?id=...[&dl=1])
 * Accès : utilisateurs connectés (visiteurs seulement si le réglage osm_map_public est activé).
 */
if (!defined('PHPWG_ROOT_PATH'))
    define('PHPWG_ROOT_PATH', '../../');

ob_start();
include_once(PHPWG_ROOT_PATH . 'include/common.inc.php');
ob_end_clean();
include_once(dirname(__FILE__) . '/include/gpx.inc.php');

$is_guest = empty($user) || !isset($user['status']) || $user['status'] === 'guest';
if ($is_guest && empty($conf['osm_map_public'])) {
    http_response_code(403);
    exit;
}

$id = isset($_GET['id']) ? (string)$_GET['id'] : '';
$list = osmme_gpx_visible_list();
if (!preg_match('/^[a-f0-9]{16}$/', $id) || !isset($list[$id])) {
    http_response_code(404);
    exit;
}

$file = osmme_gpx_dir() . $id . '.gpx';
$dl = !empty($_GET['dl']);
header('Content-Type: ' . ($dl ? 'application/gpx+xml' : 'application/xml') . '; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
header('Content-Length: ' . filesize($file));
if ($dl) {
    $fn = osmme_gpx_safe_filename($list[$id]['title']);
    $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', function_exists('iconv') ? (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $fn) : $fn);
    header('Content-Disposition: attachment; filename="' . ($ascii !== '' ? $ascii : 'trace') . '.gpx"; filename*=UTF-8\'\'' . rawurlencode($fn . '.gpx'));
}
readfile($file);
exit;
