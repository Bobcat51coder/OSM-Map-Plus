<?php
/**
 * OSM Map Plus — Crée un album à partir des photos proches d'un tracé GPX (administrateurs).
 * Mode mise à jour : update_cat (id d'un album lié au tracé) à la place de name/parent : ajoute à cet album les photos de ids qui n'y sont pas encore (rien n'est retiré).
 * POST : pwg_token, name, ids (liste d'identifiants séparés par des virgules), gpx (id du GPX), link (0/1), parent (id d'album, optionnel)
 * Réponse JSON : {ok, id, count, url} ou {ok:false, error}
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

function osmme_ga_fail($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(array('ok' => false, 'error' => $msg));
    exit;
}

if (!function_exists('is_admin') || !is_admin()) { osmme_ga_fail('réservé aux administrateurs', 403); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { osmme_ga_fail('méthode invalide', 405); }
if (empty($_POST['pwg_token']) || !hash_equals(get_pwg_token(), (string)$_POST['pwg_token'])) { osmme_ga_fail('jeton de sécurité invalide', 403); }

// Mode retrait : remove_cat (album lié au tracé) + remove_id (photo) — la photo est retirée de cet album (elle reste dans la photothèque)
// et mémorisée pour que « Mettre à jour » ne la remette pas.
if (!empty($_POST['remove_cat'])) {
    $rc = (int)$_POST['remove_cat']; $rid = isset($_POST['remove_id']) ? (int)$_POST['remove_id'] : 0;
    $rg = isset($_POST['gpx']) ? (string)$_POST['gpx'] : '';
    $lk0 = osmme_gpx_links();
    if ($rc <= 0 || $rid <= 0) { osmme_ga_fail('paramètres invalides'); }
    if (!isset($lk0[$rc]) || (string)$lk0[$rc] !== $rg) { osmme_ga_fail('cet album n\'est pas lié à ce tracé'); }
    include_once(PHPWG_ROOT_PATH . 'admin/include/functions.php');
    pwg_query('DELETE FROM ' . IMAGE_CATEGORY_TABLE . ' WHERE category_id = ' . $rc . ' AND image_id = ' . $rid);
    pwg_query('UPDATE ' . CATEGORIES_TABLE . ' SET representative_picture_id = NULL WHERE id = ' . $rc . ' AND representative_picture_id = ' . $rid);
    if (function_exists('update_category')) { update_category(array($rc)); }
    $ex = osmme_gpx_excl();
    if (!isset($ex[$rc])) { $ex[$rc] = array(); }
    if (!in_array($rid, $ex[$rc], true)) { $ex[$rc][] = $rid; }
    osmme_gpx_excl_save($ex);
    invalidate_user_cache();
    echo json_encode(array('ok' => true, 'removed' => $rid));
    exit;
}

// Mode ordre : reorder_cat (album lié au tracé) + ids (photos d'une étape dans le nouvel ordre) — les photos de l'étape se redistribuent
// les places (rangs) qu'elles occupent déjà dans l'album ; les autres photos ne bougent pas. set_manual=1 : passe d'abord l'album en « Ordre manuel ».
if (!empty($_POST['reorder_cat'])) {
    $oc = (int)$_POST['reorder_cat']; $og = isset($_POST['gpx']) ? (string)$_POST['gpx'] : '';
    $lk1 = osmme_gpx_links();
    include_once(PHPWG_ROOT_PATH . 'admin/include/functions.php');      // invalidate_user_cache()
    if ($oc <= 0) { osmme_ga_fail('paramètres invalides'); }
    if (!isset($lk1[$oc]) || (string)$lk1[$oc] !== $og) { osmme_ga_fail('cet album n\'est pas lié à ce tracé'); }
    $nids = array_values(array_unique(array_filter(array_map('intval', explode(',', isset($_POST['ids']) ? (string)$_POST['ids'] : '')))));
    if (count($nids) < 2 || count($nids) > 5000) { osmme_ga_fail('au moins deux photos sont nécessaires'); }
    $q = pwg_query('SELECT image_order FROM ' . CATEGORIES_TABLE . ' WHERE id = ' . $oc);
    $cr = pwg_db_fetch_assoc($q);
    if (!$cr) { osmme_ga_fail('album introuvable'); }
    if (stripos((string)$cr['image_order'], 'rank') === false) {
        if (empty($_POST['set_manual'])) { osmme_ga_fail('manual_required'); }
        pwg_query('UPDATE ' . CATEGORIES_TABLE . " SET image_order = '`rank` ASC' WHERE id = " . $oc);
    }
    $cur = array();
    $q = pwg_query('SELECT image_id, `rank` FROM ' . IMAGE_CATEGORY_TABLE . ' WHERE category_id = ' . $oc . ' ORDER BY (`rank` IS NULL), `rank`, image_id');
    while ($r = pwg_db_fetch_assoc($q)) { $cur[] = array((int)$r['image_id'], $r['rank'] === null ? null : (int)$r['rank']); }
    $posOf = array(); foreach ($cur as $k => $r) { $posOf[$r[0]] = $k; }
    $slots = array();
    foreach ($nids as $i) { if (!isset($posOf[$i])) { osmme_ga_fail('photo absente de l\'album : ' . $i); } $slots[] = $posOf[$i]; }
    sort($slots);
    $seq = array(); foreach ($cur as $r) { $seq[] = $r[0]; }
    foreach ($slots as $k => $sl) { $seq[$sl] = $nids[$k]; }
    $oldRank = array(); foreach ($cur as $r) { $oldRank[$r[0]] = $r[1]; }
    $changed = 0;
    foreach ($seq as $k => $iid) {
        $nr = $k + 1;
        if ($oldRank[$iid] !== $nr) { pwg_query('UPDATE ' . IMAGE_CATEGORY_TABLE . ' SET `rank` = ' . $nr . ' WHERE category_id = ' . $oc . ' AND image_id = ' . (int)$iid); $changed++; }
    }
    invalidate_user_cache();
    echo json_encode(array('ok' => true, 'changed' => $changed));
    exit;
}

$update_cat = isset($_POST['update_cat']) ? (int)$_POST['update_cat'] : 0;
$name = trim(preg_replace('/\s+/u', ' ', strip_tags(isset($_POST['name']) ? (string)$_POST['name'] : '')));
if ($name === '' && !$update_cat) { osmme_ga_fail('nom d\'album vide'); }
if (function_exists('mb_substr')) { $name = mb_substr($name, 0, 255, 'UTF-8'); }

$ids = array_values(array_unique(array_filter(array_map('intval', explode(',', isset($_POST['ids']) ? (string)$_POST['ids'] : '')))));
if (count($ids) > 50000) { $ids = array_slice($ids, 0, 50000); }
if (!$ids && !$update_cat) { osmme_ga_fail('aucune photo à ajouter'); }

$parent = isset($_POST['parent']) ? (int)$_POST['parent'] : 0;
if ($parent > 0) {
    $q = pwg_query('SELECT id FROM ' . CATEGORIES_TABLE . ' WHERE id = ' . $parent);
    if (!pwg_db_fetch_assoc($q)) { osmme_ga_fail('album parent introuvable'); }
} else { $parent = null; }

$gpx_id = isset($_POST['gpx']) ? (string)$_POST['gpx'] : '';
if ($gpx_id !== '' && !preg_match('/^[a-f0-9]{16}$/', $gpx_id)) { osmme_ga_fail('identifiant de tracé invalide'); }      // sert à construire un chemin de fichier
$gpx_list = osmme_gpx_list();
$link = !empty($_POST['link']) && isset($gpx_list[$gpx_id]);

// Mise à jour sans liste de photos (bouton de l'album) : le serveur recalcule les photos proches du tracé
// (rayon des étapes si le tracé en a, sinon distance du <osmme:corridor> du GPX, à défaut 'dist' en mètres, à défaut 1 km).
function osmme_ga_hav($la1, $lo1, $la2, $lo2) {
    $r = 6371008.8; $p1 = deg2rad($la1); $p2 = deg2rad($la2); $dp = $p2 - $p1; $dl = deg2rad($lo2 - $lo1);
    $a = sin($dp / 2) * sin($dp / 2) + cos($p1) * cos($p2) * sin($dl / 2) * sin($dl / 2);
    return 2 * $r * asin(min(1, sqrt($a)));
}
function osmme_ga_auto_ids($gpx_id, $dist_default) {
    $file = osmme_gpx_dir() . $gpx_id . '.gpx';
    if (!is_file($file)) { return array(); }
    $doc = new DOMDocument(); if (!@$doc->loadXML((string)file_get_contents($file), LIBXML_NONET)) { return array(); }
    $xp = new DOMXPath($doc);
    $stages = array();
    foreach ($xp->query('//*[local-name()="wpt"]') as $w) {
        $rr = $xp->query('.//*[local-name()="radius"]', $w);
        $r = $rr->length ? (float)$rr->item(0)->nodeValue : 0;
        if ($r > 0) { $stages[] = array((float)$w->getAttribute('lat'), (float)$w->getAttribute('lon'), $r); }
    }
    $pts = array();
    if (!$stages) {
        foreach ($xp->query('//*[local-name()="trkpt" or local-name()="rtept"]') as $p) { $pts[] = array((float)$p->getAttribute('lat'), (float)$p->getAttribute('lon')); }
        if (!$pts) { return array(); }
    }
    $d = $dist_default;
    $cn = $xp->query('//*[local-name()="metadata"]//*[local-name()="corridor"]');
    if ($cn->length && (float)$cn->item(0)->nodeValue > 0) { $d = (float)$cn->item(0)->nodeValue; }
    $d = max(50, min(50000, $d));
    // zone englobante (en degrés) pour limiter la requête
    $pad = 0; $la0 = 90; $la1 = -90; $lo0 = 180; $lo1 = -180;
    if ($stages) { foreach ($stages as $s) { $pd = $s[2] / 111000; $la0 = min($la0, $s[0] - $pd); $la1 = max($la1, $s[0] + $pd); $lo0 = min($lo0, $s[1] - $pd / max(0.1, cos(deg2rad($s[0])))); $lo1 = max($lo1, $s[1] + $pd / max(0.1, cos(deg2rad($s[0])))); } }
    else {
        // le tracé est rééchantillonné tous les d/4 environ, puis indexé dans une grille de cellules de d mètres
        $res = array(); $prev = null;
        foreach ($pts as $p) {
            if ($prev) { $len = osmme_ga_hav($prev[0], $prev[1], $p[0], $p[1]); $n = (int)min(2000, floor($len / max(10, $d / 4))); for ($k = 1; $k <= $n; $k++) { $f = $k / ($n + 1); $res[] = array($prev[0] + ($p[0] - $prev[0]) * $f, $prev[1] + ($p[1] - $prev[1]) * $f); } }
            $res[] = $p; $prev = $p;
        }
        $pts = $res;
        $dla = $d / 111000; $grid = array(); $cl = max(0.1, cos(deg2rad($pts[0][0])));
        foreach ($pts as $p) {
            $la0 = min($la0, $p[0]); $la1 = max($la1, $p[0]); $lo0 = min($lo0, $p[1]); $lo1 = max($lo1, $p[1]);
            $grid[floor($p[0] / $dla) . ':' . floor($p[1] / ($dla / $cl))][] = $p;
        }
        $pad = $dla;
        $la0 -= $pad; $la1 += $pad; $lo0 -= $pad * 2; $lo1 += $pad * 2;
    }
    $out = array(); if (!isset($cl)) { $cl = 1; }
    $q = pwg_query('SELECT id, latitude, longitude FROM ' . IMAGES_TABLE . ' WHERE latitude IS NOT NULL AND longitude IS NOT NULL AND latitude <> 0 AND longitude <> 0'
        . ' AND latitude BETWEEN ' . (float)$la0 . ' AND ' . (float)$la1 . ' AND longitude BETWEEN ' . (float)$lo0 . ' AND ' . (float)$lo1 . ' ORDER BY id');
    while ($r = pwg_db_fetch_assoc($q)) {
        $la = (float)$r['latitude']; $lo = (float)$r['longitude']; $ok = false;
        if ($stages) { foreach ($stages as $s) { if (osmme_ga_hav($la, $lo, $s[0], $s[1]) <= $s[2]) { $ok = true; break; } } }
        else {
            $dla = $d / 111000; $ci = floor($la / $dla); $cj = floor($lo / ($dla / $cl));
            for ($a = -1; $a <= 1 && !$ok; $a++) { for ($b = -1; $b <= 1 && !$ok; $b++) {
                $key = ($ci + $a) . ':' . ($cj + $b); if (!isset($grid[$key])) { continue; }
                foreach ($grid[$key] as $p) { if (osmme_ga_hav($la, $lo, $p[0], $p[1]) <= $d) { $ok = true; break; } }
            } }
        }
        if ($ok) { $out[] = (int)$r['id']; }
    }
    return $out;
}
if (!$ids && $update_cat) {
    $ids = osmme_ga_auto_ids($gpx_id, isset($_POST['dist']) ? (float)$_POST['dist'] : 1000);
    if (!$ids) { osmme_ga_fail('aucune photo trouvée près du tracé'); }
}

// Mise à jour : filtre optionnel par période (dtype = added : date d'ajout, taken : date de capture)
if ($update_cat && isset($_POST['dtype']) && in_array($_POST['dtype'], array('added', 'taken'), true)) {
    $df = isset($_POST['dfrom']) ? (string)$_POST['dfrom'] : ''; $dt = isset($_POST['dto']) ? (string)$_POST['dto'] : '';
    $okf = preg_match('/^\d{4}-\d{2}-\d{2}$/', $df); $okt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt);
    if (!$okf && !$okt) { osmme_ga_fail('période invalide'); }
    $col = $_POST['dtype'] === 'added' ? 'date_available' : 'date_creation';
    $cond = ($okf ? ' AND ' . $col . ' >= \'' . $df . ' 00:00:00\'' : '') . ($okt ? ' AND ' . $col . ' <= \'' . $dt . ' 23:59:59\'' : '');
    $keep = array();
    foreach (array_chunk($ids, 1000) as $chunk) {
        $q = pwg_query('SELECT id FROM ' . IMAGES_TABLE . ' WHERE id IN (' . implode(',', array_map('intval', $chunk)) . ')' . $cond);
        while ($r = pwg_db_fetch_assoc($q)) { $keep[(int)$r['id']] = true; }
    }
    $ids = array_values(array_filter($ids, function ($i) use ($keep) { return isset($keep[$i]); }));
    if (!$ids) { osmme_ga_fail('aucune photo dans cette période'); }
}

// Ne garde que les photos qui existent
$found = array();
foreach (array_chunk($ids, 1000) as $chunk) {
    $q = pwg_query('SELECT id FROM ' . IMAGES_TABLE . ' WHERE id IN (' . implode(',', $chunk) . ')');
    while ($r = pwg_db_fetch_assoc($q)) { $found[(int)$r['id']] = true; }
}
// l'ordre reçu (ordre du parcours, départ -> arrivée) est conservé
$exist = array();
foreach ($ids as $iid) { if (isset($found[$iid])) { $exist[] = $iid; } }
if (!$exist) { osmme_ga_fail('photos introuvables'); }
// Option : ordre par date de prise de vue (les photos sans date à la fin, puis ordre du parcours à date égale)
if (isset($_POST['order']) && $_POST['order'] === 'date') {
    $pos = array_flip($exist); $dates = array();
    foreach (array_chunk($exist, 1000) as $chunk) {
        $q = pwg_query('SELECT id, date_creation FROM ' . IMAGES_TABLE . ' WHERE id IN (' . implode(',', $chunk) . ')');
        while ($r = pwg_db_fetch_assoc($q)) { $dates[(int)$r['id']] = $r['date_creation'] ? (string)$r['date_creation'] : '9999-12-31 23:59:59'; }
    }
    usort($exist, function ($a, $b) use ($dates, $pos) {
        $c = strcmp(isset($dates[$a]) ? $dates[$a] : '9999', isset($dates[$b]) ? $dates[$b] : '9999');
        return $c !== 0 ? $c : $pos[$a] - $pos[$b];
    });
}

include_once(PHPWG_ROOT_PATH . 'admin/include/functions.php');
if ($update_cat) {
    $lk = osmme_gpx_links();
    if (!isset($lk[$update_cat]) || (string)$lk[$update_cat] !== $gpx_id) { osmme_ga_fail('cet album n\'est pas lié à ce tracé'); }
    $exl = osmme_gpx_excl(); $exl = isset($exl[$update_cat]) ? array_flip($exl[$update_cat]) : array();
    if ($exl) { $exist = array_values(array_filter($exist, function ($i) use ($exl) { return !isset($exl[$i]); })); }
    if (!$exist) { echo json_encode(array('ok' => true, 'id' => $update_cat, 'added' => 0, 'already' => 0, 'url' => make_index_url(array('category' => array('id' => $update_cat, 'name' => '', 'permalink' => ''))))); exit; }
    $have = array();
    foreach (array_chunk($exist, 1000) as $chunk) {
        $q = pwg_query('SELECT image_id FROM ' . IMAGE_CATEGORY_TABLE . ' WHERE category_id = ' . $update_cat . ' AND image_id IN (' . implode(',', $chunk) . ')');
        while ($r = pwg_db_fetch_assoc($q)) { $have[(int)$r['image_id']] = true; }
    }
    $new = array(); foreach ($exist as $iid) { if (!isset($have[$iid])) { $new[] = $iid; } }
    foreach (array_chunk($new, 2000) as $chunk) { associate_images_to_categories($chunk, array($update_cat)); }
    if ($new) { invalidate_user_cache(); }
    echo json_encode(array('ok' => true, 'id' => $update_cat, 'added' => count($new), 'already' => count($exist) - count($new),
        'url' => make_index_url(array('category' => array('id' => $update_cat, 'name' => '', 'permalink' => '')))));
    exit;
}
$res = create_virtual_category($name, $parent, array('status' => 'private'));   // album privé (visible des administrateurs)
if (isset($res['error'])) { osmme_ga_fail($res['error']); }
$cat_id = (int)$res['id'];

foreach (array_chunk($exist, 2000) as $chunk) { associate_images_to_categories($chunk, array($cat_id)); }
// Le rang attribué suit l'ordre choisi (parcours ou date) ; l'album est trié par ce rang (ordre manuel de Piwigo) : le départ vient en premier
pwg_query('UPDATE ' . CATEGORIES_TABLE . " SET image_order = '`rank` ASC' WHERE id = " . $cat_id);
invalidate_user_cache();

if ($link) { osmme_gpx_link($cat_id, $gpx_id); }

echo json_encode(array('ok' => true, 'id' => $cat_id, 'count' => count($exist), 'linked' => $link,
    'url' => make_index_url(array('category' => array('id' => $cat_id, 'name' => $name, 'permalink' => '')))));
exit;
