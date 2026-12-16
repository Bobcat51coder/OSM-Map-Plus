<?php
/**
 * OSM Map Plus — Sauvegarde : télécharge tous les fichiers GPX dans une archive ZIP (administrateurs).
 * osmme-gpxzip.php?pwg_token=...
 */
if (!defined('PHPWG_ROOT_PATH'))
    define('PHPWG_ROOT_PATH', '../../');

ob_start();
include_once(PHPWG_ROOT_PATH . 'include/common.inc.php');
ob_end_clean();
include_once(dirname(__FILE__) . '/include/gpx.inc.php');

if (!is_admin()) { http_response_code(403); exit; }
if (!isset($_GET['pwg_token']) || !hash_equals(get_pwg_token(), (string)$_GET['pwg_token'])) { http_response_code(403); exit('Jeton de sécurité invalide'); }
if (!class_exists('ZipArchive')) { http_response_code(500); exit('Extension PHP zip absente : téléchargez les fichiers un par un.'); }

$list = osmme_gpx_list();
if (!$list) { http_response_code(404); exit('Aucun fichier GPX.'); }

$tmp = tempnam(sys_get_temp_dir(), 'osmgpx');
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) { http_response_code(500); exit('Archive impossible à créer.'); }
$used = array(); $index = "Sauvegarde des fichiers GPX d'OSM Map Plus (" . date('Y-m-d H:i') . ")\n\n";
foreach ($list as $id => $g) {
    $base = osmme_gpx_safe_filename($g['title']);
    if ($base === '') { $base = 'trace'; }
    $name = $base; $n = 2;
    while (isset($used[strtolower($name)])) { $name = $base . '_' . $n++; }
    $used[strtolower($name)] = true;
    $zip->addFile(osmme_gpx_dir() . $id . '.gpx', $name . '.gpx');
    $index .= $name . '.gpx  ←  ' . $g['title'] . '  (fichier d\'origine : ' . $g['name'] . ', ' . $g['points'] . " points)\n";
}
$zip->addFromString('LISEZMOI.txt', $index);
$zip->close();

header('Content-Type: application/zip');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Content-Length: ' . filesize($tmp));
header('Content-Disposition: attachment; filename="osm_map_gpx_' . date('Y-m-d') . '.zip"');
readfile($tmp);
@unlink($tmp);
exit;
