<?php
/**
 * OSM Map Plus — Modifie le rayon des étapes d'un GPX existant (administrateurs).
 * POST : pwg_token, id (fichier GPX), radii (JSON [mètres, …] : un rayon par étape, dans l'ordre du fichier),
 *        notes (JSON optionnel [texte, …] : carnet de route de chaque étape, écrit dans <osmme:note>)
 * Les étapes sont les points de passage <wpt> portant <osmme:radius>. Réponse JSON : {ok} ou {ok:false, error}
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

function osmme_gst_fail($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(array('ok' => false, 'error' => $msg));
    exit;
}

if (!function_exists('is_admin') || !is_admin()) { osmme_gst_fail('réservé aux administrateurs', 403); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { osmme_gst_fail('méthode invalide', 405); }
if (empty($_POST['pwg_token']) || !hash_equals(get_pwg_token(), (string)$_POST['pwg_token'])) { osmme_gst_fail('jeton de sécurité invalide', 403); }

$id = isset($_POST['id']) ? (string)$_POST['id'] : '';
if (!preg_match('/^[a-f0-9]{16}$/', $id)) { osmme_gst_fail('fichier inconnu'); }
$list = osmme_gpx_list();
if (!isset($list[$id])) { osmme_gst_fail('fichier inconnu', 404); }
// Piwigo peut ajouter des antislashs devant guillemets/apostrophes dans $_POST : un témoin envoyé par le navigateur permet de le savoir
$PROBE = 'a"b\'c\\d';
$unslash = isset($_POST['probe']) ? ((string)$_POST['probe'] !== $PROBE && stripslashes((string)$_POST['probe']) === $PROBE) : false;
function osmme_gst_in($v) { global $unslash; $v = (string)$v; return $unslash ? stripslashes($v) : $v; }
// Mode « note seule » : note_idx (n° d'étape, dans l'ordre du fichier) + note ; les rayons ne sont pas modifiés
$single = isset($_POST['note_idx']);
$radii = array();
if (!$single) {
    $radii = json_decode(isset($_POST['radii']) ? osmme_gst_in($_POST['radii']) : '[]', true);
    if (!is_array($radii) || !$radii || count($radii) > 500) { osmme_gst_fail('rayons invalides'); }
    foreach ($radii as $r) { if (!is_numeric($r)) { osmme_gst_fail('rayon invalide'); } }
}

$path = osmme_gpx_dir() . $id . '.gpx';
$xml = @file_get_contents($path);
if ($xml === false) { osmme_gst_fail('lecture impossible', 500); }
if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) { osmme_gst_fail('DTD/entités XML non acceptées'); }

$NS = 'urn:osm_map:gpx';
$prev = libxml_use_internal_errors(true);
$doc = new DOMDocument();
$doc->preserveWhiteSpace = true;
$ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
libxml_clear_errors();
libxml_use_internal_errors($prev);
if (!$ok || !$doc->documentElement) { osmme_gst_fail('GPX illisible', 500); }

// Étapes = <wpt> ayant un <radius> (quel que soit le préfixe) > 0, dans l'ordre du document
$xp = new DOMXPath($doc);
$stages = array();
foreach ($xp->query('//*[local-name()="wpt"]') as $w) {
    $rn = $xp->query('.//*[local-name()="radius"]', $w);
    if ($rn->length && (float)$rn->item(0)->textContent > 0) { $stages[] = array($w, $rn->item(0)); }
}
if ($single) {
    $k = (int)$_POST['note_idx'];
    if ($k < 0 || $k >= count($stages)) { osmme_gst_fail('étape inconnue'); }
    $radii = array_fill(0, count($stages), 0); $notes = array_fill(0, count($stages), null); $notes[$k] = isset($_POST['note']) ? osmme_gst_in($_POST['note']) : '';
} elseif (count($stages) !== count($radii)) { osmme_gst_fail('le nombre d\'étapes ne correspond pas au fichier (' . count($stages) . ' attendues)'); }

if (!$single && isset($_POST['notes'])) {
    $notes = json_decode(osmme_gst_in($_POST['notes']), true);
    if (!is_array($notes) || count($notes) !== count($radii)) { osmme_gst_fail('notes invalides'); }
}
foreach (array_values($radii) as $i => $r) {
    if ($single) { if ($notes[$i] === null) { continue; } }
    if (isset($notes) && is_array($notes)) {
        $txt = is_string($notes[$i]) ? trim($notes[$i]) : '';
        if (function_exists('mb_substr')) { $txt = mb_substr($txt, 0, 5000, 'UTF-8'); } else { $txt = substr($txt, 0, 5000); }
        $txt = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $txt);
        $w = $stages[$i][0];
        $old = $xp->query('.//*[local-name()="note"]', $w);
        foreach ($old as $o) { $o->parentNode->removeChild($o); }
        if ($txt !== '') {
            $ext = $xp->query('./*[local-name()="extensions"]', $w);
            if ($ext->length) { $ext = $ext->item(0); } else { $ext = $doc->createElementNS($w->namespaceURI, 'extensions'); $w->appendChild($ext); }
            $nn = $doc->createElementNS($NS, 'osmme:note'); $nn->appendChild($doc->createTextNode($txt)); $ext->appendChild($nn);
        }
    }
    if ($single) { continue; }      // note seule : rayons inchangés
    $rd = (int)max(100, min(200000, (float)$r));
    $stages[$i][1]->nodeValue = (string)$rd;
    $d = $xp->query('./*[local-name()="desc"]', $stages[$i][0]);
    if ($d->length) { $d->item(0)->nodeValue = 'Rayon ' . ($rd >= 1000 ? ($rd / 1000) . ' km' : $rd . ' m'); }
}
$out = $doc->saveXML();
$chk = osmme_gpx_check($out);
if (!$chk['ok']) { osmme_gst_fail('fichier résultant invalide', 500); }
$tmp = $path . '.tmp';
if (@file_put_contents($tmp, $out) === false || !@rename($tmp, $path)) { @unlink($tmp); osmme_gst_fail('écriture impossible', 500); }
$list[$id]['size'] = strlen($out);
osmme_gpx_save_list($list);
echo json_encode(array('ok' => true, 'stages' => count($radii)));
exit;
