<?php
/*
 * This file is part of OSM Map Plus (GPL-2.0-or-later).
 * Cartes GPX : stockage des fichiers GPX envoyés depuis l'administration.
 *
 * Les fichiers sont rangés dans _data/osm_map_gpx/ (hors du dossier du plugin : ils survivent aux mises à jour),
 * sous un nom aléatoire ; le dossier est protégé (.htaccess) et les fichiers ne sont servis que par osmme-gpxfile.php.
 * La liste (titre, nom d'origine, taille, date) est conservée dans le réglage « osm_map_gpx » (JSON).
 */
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

define('OSMME_GPX_MAX_BYTES', 30 * 1024 * 1024);

function osmme_gpx_dir() {
    return PHPWG_ROOT_PATH . '_data/osm_map_gpx/';
}

function osmme_gpx_ensure_dir() {
    $d = osmme_gpx_dir();
    if (!is_dir($d)) { @mkdir($d, 0755, true); }
    if (!is_dir($d)) { return false; }
    if (!file_exists($d . '.htaccess')) {
        @file_put_contents($d . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n");
    }
    if (!file_exists($d . 'index.php')) {
        @file_put_contents($d . 'index.php', "<?php\nheader('Location: ../');\nexit;\n");
    }
    return true;
}

// Liste : tableau id => array(title, name, size, date, points)
function osmme_gpx_list() {
    global $conf;
    // Valeur stockée en base64 : conf_update_param() n'échappe pas les apostrophes/guillemets/antislashs (un titre comme
    // « Côte d'Azur » provoquait une erreur SQL). Ancien format (JSON brut, « {...} ») encore lu.
    $raw = isset($conf['osm_map_gpx']) ? (string)$conf['osm_map_gpx'] : '';
    if ($raw !== '' && $raw[0] !== '{') { $raw = (string)base64_decode($raw, true); }
    $j = json_decode($raw !== '' ? $raw : '{}', true);
    if (!is_array($j)) { return array(); }
    $out = array();
    foreach ($j as $id => $m) {
        if (!preg_match('/^[a-f0-9]{16}$/', (string)$id) || !is_array($m)) { continue; }
        if (!is_file(osmme_gpx_dir() . $id . '.gpx')) { continue; }
        $out[$id] = array(
            'title'  => isset($m['title']) ? (string)$m['title'] : $id,
            'name'   => isset($m['name']) ? (string)$m['name'] : '',
            'size'   => isset($m['size']) ? (int)$m['size'] : 0,
            'date'   => isset($m['date']) ? (string)$m['date'] : '',
            'points' => isset($m['points']) ? (int)$m['points'] : 0,
        );
    }
    uasort($out, function ($a, $b) { return strcasecmp($a['title'], $b['title']); });
    return $out;
}

function osmme_gpx_save_list($list) {
    global $conf;
    $val = base64_encode(json_encode($list, JSON_UNESCAPED_UNICODE));
    conf_update_param('osm_map_gpx', $val);
    $conf['osm_map_gpx'] = $val;
}

function osmme_gpx_clean_title($t) {
    $t = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$t)));
    if (function_exists('mb_substr')) { $t = mb_substr($t, 0, 120, 'UTF-8'); } else { $t = substr($t, 0, 120); }
    return $t;
}

// Contrôle un contenu GPX : renvoie array(ok, error, title, points)
function osmme_gpx_check($xml) {
    if (strlen($xml) > OSMME_GPX_MAX_BYTES) { return array('ok' => false, 'error' => 'fichier trop volumineux'); }
    // Pas de DTD ni d'entités (XXE, « billion laughs »)
    if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
        return array('ok' => false, 'error' => 'DTD/entités XML non acceptées');
    }
    $prev = libxml_use_internal_errors(true);
    $sx = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    if ($sx === false || strtolower($sx->getName()) !== 'gpx') {
        return array('ok' => false, 'error' => 'ce n\'est pas un fichier GPX valide');
    }
    $n = 0;
    foreach (array('//*[local-name()="trkpt"]', '//*[local-name()="rtept"]', '//*[local-name()="wpt"]') as $xp) {
        $r = $sx->xpath($xp);
        if ($r) { $n += count($r); }
    }
    if ($n === 0) { return array('ok' => false, 'error' => 'aucun point (trace, route ou point de passage) dans ce fichier'); }
    $title = '';
    $r = $sx->xpath('//*[local-name()="metadata"]/*[local-name()="name"]');
    if ($r && isset($r[0])) { $title = osmme_gpx_clean_title((string)$r[0]); }
    if ($title === '') {
        $r = $sx->xpath('//*[local-name()="trk"]/*[local-name()="name"]');
        if ($r && isset($r[0])) { $title = osmme_gpx_clean_title((string)$r[0]); }
    }
    return array('ok' => true, 'error' => '', 'title' => $title, 'points' => $n);
}

// Enregistre un fichier envoyé ($_FILES[..]) ; renvoie array(ok, msg)
function osmme_gpx_store_upload($name, $tmp, $err) {
    if ($err !== UPLOAD_ERR_OK) { return array(false, $name . ' : échec de l\'envoi (code ' . (int)$err . ')'); }
    if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'gpx') { return array(false, $name . ' : extension .gpx attendue'); }
    if (!is_uploaded_file($tmp)) { return array(false, $name . ' : envoi invalide'); }
    $xml = @file_get_contents($tmp);
    if ($xml === false) { return array(false, $name . ' : lecture impossible'); }
    $r = osmme_gpx_store_xml($name, $xml, '');
    return array($r['ok'], $r['msg']);
}

// Nom de fichier à partir d'un titre : les lettres accentuées (toutes langues) sont conservées
function osmme_gpx_safe_filename($t) {
    $t = trim(preg_replace('/[^\p{L}\p{N}._-]+/u', '_', (string)$t), '_.');
    if ($t === '' || $t === null) { $t = 'trace'; }
    return function_exists('mb_substr') ? mb_substr($t, 0, 100, 'UTF-8') : substr($t, 0, 100);
}
// Nom du fichier d'origine, sans dossier ni extension, sûr pour l'UTF-8 (basename() dépend de la locale du serveur)
function osmme_gpx_base_utf8($name) { return preg_replace('~^.*[\\\\/]~u', '', (string)$name); }

// Enregistre un contenu GPX ; renvoie array(ok, msg, id, title)
function osmme_gpx_store_xml($name, $xml, $forced_title) {
    $chk = osmme_gpx_check($xml);
    if (!$chk['ok']) { return array('ok' => false, 'msg' => $name . ' : ' . $chk['error']); }
    if (!osmme_gpx_ensure_dir()) { return array('ok' => false, 'msg' => 'dossier _data/osm_map_gpx/ impossible à créer (droits d\'écriture ?)'); }
    $id = bin2hex(random_bytes(8));
    if (@file_put_contents(osmme_gpx_dir() . $id . '.gpx', $xml) === false) {
        return array('ok' => false, 'msg' => $name . ' : écriture impossible dans _data/osm_map_gpx/');
    }
    $list = osmme_gpx_list();
    $title = $forced_title !== '' ? osmme_gpx_clean_title($forced_title) : ($chk['title'] !== '' ? $chk['title'] : osmme_gpx_clean_title(preg_replace('/\.gpx$/i', '', osmme_gpx_base_utf8($name))));
    if ($title === '') { $title = 'Itinéraire'; }
    $list[$id] = array('title' => $title, 'name' => osmme_gpx_base_utf8($name), 'size' => strlen($xml), 'date' => date('Y-m-d H:i'), 'points' => $chk['points']);
    try {
        osmme_gpx_save_list($list);
    } catch (Throwable $ex) {
        @unlink(osmme_gpx_dir() . $id . '.gpx');
        return array('ok' => false, 'msg' => $name . ' : enregistrement impossible (' . $ex->getMessage() . ')');
    }
    return array('ok' => true, 'msg' => $name . ' : ajouté (' . $chk['points'] . ' points)', 'id' => $id, 'title' => $title);
}

// Remplace le contenu d'un tracé existant (même identifiant : les albums liés le restent) ; renvoie array(ok, msg, id, title)
function osmme_gpx_replace($id, $xml, $title) {
    $list = osmme_gpx_list();
    if (!preg_match('/^[a-f0-9]{16}$/', (string)$id) || !isset($list[$id])) { return array('ok' => false, 'msg' => 'itinéraire inconnu'); }
    $chk = osmme_gpx_check($xml);
    if (!$chk['ok']) { return array('ok' => false, 'msg' => $chk['error']); }
    $title = osmme_gpx_clean_title($title);
    if ($title === '') { $title = $list[$id]['title']; }
    $path = osmme_gpx_dir() . $id . '.gpx';
    $tmp = $path . '.tmp';
    if (@file_put_contents($tmp, $xml) === false || !@rename($tmp, $path)) { @unlink($tmp); return array('ok' => false, 'msg' => 'écriture impossible dans _data/osm_map_gpx/'); }
    $list[$id]['title'] = $title; $list[$id]['size'] = strlen($xml); $list[$id]['date'] = date('Y-m-d H:i'); $list[$id]['points'] = $chk['points'];
    try { osmme_gpx_save_list($list); } catch (Throwable $ex) { return array('ok' => false, 'msg' => 'enregistrement impossible (' . $ex->getMessage() . ')'); }
    return array('ok' => true, 'id' => $id, 'title' => $title);
}

function osmme_gpx_delete($id) {
    $list = osmme_gpx_list();
    if (!isset($list[$id])) { return false; }
    foreach (osmme_gpx_links() as $cat => $gid) { if ($gid === $id) { osmme_gpx_unlink($cat); } }
    @unlink(osmme_gpx_dir() . $id . '.gpx');
    unset($list[$id]);
    osmme_gpx_save_list($list);
    return true;
}

function osmme_gpx_rename($id, $title) {
    $list = osmme_gpx_list();
    $title = osmme_gpx_clean_title($title);
    if (!isset($list[$id]) || $title === '') { return false; }
    $list[$id]['title'] = $title;
    osmme_gpx_save_list($list);
    return true;
}

// ── Albums dont la carte affiche un tracé GPX : réglage « osm_map_album_gpx » (base64 d'un JSON {id_album: id_gpx}) ──
function osmme_gpx_links() {
    global $conf;
    $raw = isset($conf['osm_map_album_gpx']) ? (string)$conf['osm_map_album_gpx'] : '';
    if ($raw !== '' && $raw[0] !== '{') { $raw = (string)base64_decode($raw, true); }
    $j = json_decode($raw !== '' ? $raw : '{}', true);
    if (!is_array($j)) { return array(); }
    $list = osmme_gpx_list();
    $out = array();
    foreach ($j as $cat => $gid) {
        if ((int)$cat > 0 && isset($list[(string)$gid])) { $out[(int)$cat] = (string)$gid; }
    }
    return $out;
}

// Tracés visibles par l'utilisateur courant : les administrateurs voient tout ; les autres ne voient que les tracés
// liés à au moins un album auquel ils ont accès (albums interdits = $user['forbidden_categories']).
function osmme_gpx_visible_list() {
    global $user;
    $list = osmme_gpx_list();
    if (function_exists('is_admin') && is_admin()) { return $list; }
    $forbidden = array();
    if (!empty($user['forbidden_categories'])) { $forbidden = array_flip(array_map('intval', explode(',', (string)$user['forbidden_categories']))); }
    $ok = array();
    foreach (osmme_gpx_links() as $cat => $gid) {
        if (!isset($forbidden[(int)$cat])) { $ok[(string)$gid] = true; }
    }
    return array_intersect_key($list, $ok);
}

function osmme_gpx_save_links($links) {
    global $conf;
    $val = base64_encode(json_encode((object)$links));
    conf_update_param('osm_map_album_gpx', $val);
    $conf['osm_map_album_gpx'] = $val;
}

// Photos retirées d'un album itinéraire : réglage « osm_map_album_excl » (base64 d'un JSON {id_album: [id_photo, …]})
function osmme_gpx_excl() {
    global $conf;
    $raw = isset($conf['osm_map_album_excl']) ? (string)$conf['osm_map_album_excl'] : '';
    if ($raw !== '' && $raw[0] !== '{') { $raw = (string)base64_decode($raw, true); }
    $j = json_decode($raw !== '' ? $raw : '{}', true);
    $out = array();
    if (is_array($j)) { foreach ($j as $cat => $ids) { if ((int)$cat > 0 && is_array($ids)) { $out[(int)$cat] = array_values(array_unique(array_map('intval', $ids))); } } }
    return $out;
}
function osmme_gpx_excl_save($map) {
    global $conf;
    $val = base64_encode(json_encode((object)$map));
    conf_update_param('osm_map_album_excl', $val);
    $conf['osm_map_album_excl'] = $val;
}

function osmme_gpx_link($cat_id, $gpx_id) {
    $l = osmme_gpx_links();
    $l[(int)$cat_id] = (string)$gpx_id;
    osmme_gpx_save_links($l);
}

function osmme_gpx_unlink($cat_id) {
    $l = osmme_gpx_links();
    unset($l[(int)$cat_id]);
    osmme_gpx_save_links($l);
}
