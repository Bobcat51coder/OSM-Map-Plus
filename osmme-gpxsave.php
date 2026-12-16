<?php
/**
 * OSM Map Plus — Enregistre un itinéraire tracé sur la carte générale (administrateurs) sous forme de fichier GPX.
 * POST : pwg_token, title, points (JSON [[lat,lon],...]) [, update=<id> : remplace l'itinéraire existant ; stages : [[lat,lon,rayon,note],…]]
 * POST : pwg_token, duplicate=<id> [, title] : copie d'un itinéraire existant (étapes et carnet inclus, sans les albums liés)
 * Réponse JSON : {ok, id, title, url} ou {ok:false, error}
 */
if (!defined('PHPWG_ROOT_PATH'))
    define('PHPWG_ROOT_PATH', '../../');

ob_start();
include_once(PHPWG_ROOT_PATH . 'include/common.inc.php');
ob_end_clean();
include_once(dirname(__FILE__) . '/include/gpx.inc.php');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function osmme_gs_fail($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(array('ok' => false, 'error' => $msg));
    exit;
}

if (!function_exists('is_admin') || !is_admin()) { osmme_gs_fail('réservé aux administrateurs', 403); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { osmme_gs_fail('méthode invalide', 405); }
if (empty($_POST['pwg_token']) || !hash_equals(get_pwg_token(), (string)$_POST['pwg_token'])) { osmme_gs_fail('jeton de sécurité invalide', 403); }

// Duplication : copie le fichier sous un nouvel identifiant (les albums liés ne sont pas copiés)
if (!empty($_POST['duplicate'])) {
    $did = (string)$_POST['duplicate']; $dl = osmme_gpx_list();
    if (!preg_match('/^[a-f0-9]{16}$/', $did) || !isset($dl[$did])) { osmme_gs_fail('itinéraire inconnu', 404); }
    $dt = osmme_gpx_clean_title(isset($_POST['title']) ? (string)$_POST['title'] : '');
    if ($dt === '') { $dt = osmme_gpx_clean_title($dl[$did]['title'] . ' (copie)'); }
    $dx = @file_get_contents(osmme_gpx_dir() . $did . '.gpx');
    if ($dx === false) { osmme_gs_fail('lecture impossible', 500); }
    if (stripos($dx, '<!DOCTYPE') !== false || stripos($dx, '<!ENTITY') !== false) { osmme_gs_fail('DTD/entités XML non acceptées'); }
    $dd = new DOMDocument(); $dprev = libxml_use_internal_errors(true);
    $dok = $dd->loadXML($dx, LIBXML_NONET | LIBXML_NOCDATA); libxml_clear_errors(); libxml_use_internal_errors($dprev);
    if ($dok && $dd->documentElement) {
        $xp = new DOMXPath($dd);
        foreach ($xp->query('//*[local-name()="metadata"]/*[local-name()="name"] | //*[local-name()="trk"]/*[local-name()="name"]') as $nn) { $nn->nodeValue = ''; $nn->appendChild($dd->createTextNode($dt)); }
        $dx = $dd->saveXML();
    }
    $dr = osmme_gpx_store_xml(osmme_gpx_safe_filename($dt) . '.gpx', $dx, $dt);
    if (empty($dr['ok'])) { osmme_gs_fail($dr['msg'], 500); }
    echo json_encode(array('ok' => true, 'id' => $dr['id'], 'title' => $dr['title'], 'url' => get_root_url() . 'plugins/osm_map/osmme-gpxfile.php?id=' . $dr['id']));
    exit;
}

$title = osmme_gpx_clean_title(isset($_POST['title']) ? (string)$_POST['title'] : '');
if ($title === '') { osmme_gs_fail('titre vide'); }

$pts = json_decode(isset($_POST['points']) ? (string)$_POST['points'] : '[]', true);
if (!is_array($pts) || count($pts) < 2) { osmme_gs_fail('il faut au moins deux points'); }
if (count($pts) > 50000) { osmme_gs_fail('itinéraire trop long (50 000 points maximum)'); }

$e = function ($s) { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
$out = array('<?xml version="1.0" encoding="UTF-8"?>',
    '<gpx version="1.1" creator="OSM Map Plus" xmlns="http://www.topografix.com/GPX/1/1" xmlns:osmme="urn:osm_map:gpx">',
    '<metadata><name>' . $e($title) . '</name><time>' . gmdate('Y-m-d\TH:i:s\Z') . '</time>'
    // distance de part et d'autre du tracé (itinéraire sans étapes), en mètres
    . ((isset($_POST['corridor']) && is_numeric($_POST['corridor']) && (int)$_POST['corridor'] >= 50) ? '<extensions><osmme:corridor>' . (int)min(50000, (int)$_POST['corridor']) . '</osmme:corridor></extensions>' : '')
    . '</metadata>');
// Étapes : chaque point posé par l'administrateur devient un point de passage « Étape n » avec son rayon (en mètres)
$stg = json_decode(isset($_POST['stages']) ? (string)$_POST['stages'] : '[]', true);
if (is_array($stg) && count($stg) <= 500) {
    foreach (array_values($stg) as $i => $s) {
        if (!is_array($s) || count($s) < 3 || !is_numeric($s[0]) || !is_numeric($s[1]) || !is_numeric($s[2])) { continue; }
        $la = (float)$s[0]; $lo = (float)$s[1]; $rd = (int)max(100, min(200000, (float)$s[2]));
        if (abs($la) > 90 || abs($lo) > 180) { continue; }
        // carnet de route de l'étape (4e valeur, facultative), 5000 caractères au plus
        $nt = isset($s[3]) && is_string($s[3]) ? trim(preg_replace('/[^\P{C}\n\t]+/u', '', $s[3])) : '';
        if ($nt !== '' && function_exists('mb_substr')) { $nt = mb_substr($nt, 0, 5000, 'UTF-8'); }
        $out[] = sprintf('<wpt lat="%.6F" lon="%.6F"><name>%s</name><desc>%s</desc><extensions><osmme:radius>%d</osmme:radius>%s</extensions></wpt>',
            $la, $lo, $e('Étape ' . ($i + 1)), $e('Rayon ' . ($rd >= 1000 ? ($rd / 1000) . ' km' : $rd . ' m')), $rd,
            $nt !== '' ? '<osmme:note>' . $e($nt) . '</osmme:note>' : '');
    }
}
$out = array_merge($out, array(
    '<trk><name>' . $e($title) . '</name><trkseg>'));
foreach ($pts as $p) {
    if (!is_array($p) || count($p) < 2 || !is_numeric($p[0]) || !is_numeric($p[1])) { osmme_gs_fail('point invalide'); }
    $la = (float)$p[0]; $lo = (float)$p[1];
    if (abs($la) > 90 || abs($lo) > 180) { osmme_gs_fail('coordonnées hors limites'); }
    $out[] = sprintf('<trkpt lat="%.6F" lon="%.6F"/>', $la, $lo);
}
$out[] = '</trkseg></trk></gpx>';
$xml = implode("\n", $out) . "\n";

if (!empty($_POST['update'])) {      // mise à jour d'un itinéraire existant : même identifiant, les albums liés le restent
    $r = osmme_gpx_replace((string)$_POST['update'], $xml, $title);
    if (empty($r['ok'])) { osmme_gs_fail($r['msg'], 500); }
    echo json_encode(array('ok' => true, 'id' => $r['id'], 'title' => $r['title'], 'updated' => true,
        'url' => get_root_url() . 'plugins/osm_map/osmme-gpxfile.php?id=' . $r['id']));
    exit;
}
$r = osmme_gpx_store_xml(osmme_gpx_safe_filename($title) . '.gpx', $xml, $title);
if (empty($r['ok'])) { osmme_gs_fail($r['msg'], 500); }
echo json_encode(array('ok' => true, 'id' => $r['id'], 'title' => $r['title'],
    'url' => get_root_url() . 'plugins/osm_map/osmme-gpxfile.php?id=' . $r['id']));
exit;
