<?php
/*
 * This file is part of OSM Map Plus (GPL-2.0-or-later).
 * Onglet « Cartes GPX » : envoi et gestion des fichiers GPX affichés sur la carte GPX.
 */
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');
check_status(ACCESS_ADMINISTRATOR);
include_once(dirname(__FILE__) . '/../include/admin_tabs.inc.php');
include_once(dirname(__FILE__) . '/../include/gpx.inc.php');
global $conf, $template;

$page['title'] = 'OSM Map Plus';
if (!headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate'); header('Pragma: no-cache'); }

$token = get_pwg_token();
$msgs  = array();
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['pwg_token']) || !hash_equals($token, (string)$_POST['pwg_token'])) {
        $msgs[] = array(false, 'Jeton de sécurité invalide : rechargez la page et recommencez.');
    } else {
        $act = isset($_POST['gpx_action']) ? $_POST['gpx_action'] : '';
        if ($act === 'upload' && isset($_FILES['gpx_files']) && is_array($_FILES['gpx_files']['name'])) {
            foreach ($_FILES['gpx_files']['name'] as $i => $nm) {
                if ($nm === '' && $_FILES['gpx_files']['error'][$i] === UPLOAD_ERR_NO_FILE) { continue; }
                $msgs[] = osmme_gpx_store_upload($nm, $_FILES['gpx_files']['tmp_name'][$i], $_FILES['gpx_files']['error'][$i]);
            }
            if (!$msgs) { $msgs[] = array(false, 'Aucun fichier choisi.'); }
        } elseif ($act === 'delete' && isset($_POST['id'])) {
            $msgs[] = osmme_gpx_delete((string)$_POST['id']) ? array(true, 'Fichier supprimé.') : array(false, 'Fichier introuvable.');
        } elseif ($act === 'unlink' && isset($_POST['cat'])) {
            osmme_gpx_unlink((int)$_POST['cat']);
            $msgs[] = array(true, 'Lien album / tracé supprimé : la carte de l\'album n\'affiche plus le tracé.');
        } elseif ($act === 'rename' && isset($_POST['id'], $_POST['title'])) {
            $msgs[] = osmme_gpx_rename((string)$_POST['id'], $_POST['title']) ? array(true, 'Titre enregistré.') : array(false, 'Titre non enregistré.');
        }
    }
}

$list     = osmme_gpx_list();
$links = osmme_gpx_links();
$cat_names = array();
if ($links) {
    $qc = pwg_query('SELECT id, name FROM ' . CATEGORIES_TABLE . ' WHERE id IN (' . implode(',', array_map('intval', array_keys($links))) . ')');
    while ($c = pwg_db_fetch_assoc($qc)) { $cat_names[(int)$c['id']] = $c['name']; }
}
$root     = get_root_url();
$map_url  = $root . 'plugins/osm_map/osmme-gpx.php';
$post_url = $root . 'admin.php?page=plugin&section=osm_map/admin/gpx.php';

ob_start();
?>
<div class="titrePage">
  <h2>OSM Map Plus &mdash; Cartes GPX <span style="font-size:0.6em;font-weight:normal;color:#888;margin-left:12px;">v<?= OSM_MAP_VERSION ?></span></h2>
</div>
<?= osmme_admin_tabs('gpx') ?>

<style>
#osm-gpx { max-width:960px; margin:0 auto; padding:0 20px 40px; box-sizing:border-box; }
#osm-gpx .box { background:#fff; border:1px solid #d0d0d0; border-radius:4px; margin-bottom:20px; padding:12px 16px; }
#osm-gpx table { width:100%; border-collapse:collapse; }
#osm-gpx th, #osm-gpx td { padding:6px 8px; border-bottom:1px solid #e5e5e5; text-align:left; font-size:0.9rem; vertical-align:middle; }
#osm-gpx input[type=text] { padding:5px 8px; border:1px solid #ccc; border-radius:4px; width:100%; box-sizing:border-box; }
#osm-gpx button { padding:6px 12px; border:1px solid #ccc; border-radius:4px; background:#fff; cursor:pointer; }
#osm-gpx button.primary { background:#1a73e8; color:#fff; border-color:#1a73e8; font-weight:600; }
#osm-gpx .ok { color:#2e7d32; } #osm-gpx .ko { color:#c62828; }
#osm-gpx form.inl { display:inline; margin:0; }
</style>
<div id="osm-gpx">
  <?php foreach ($msgs as $m): ?>
    <div class="box <?= $m[0] ? 'ok' : 'ko' ?>"><?= $m[0] ? '&#10003;' : '&#10007;' ?> <?= $e($m[1]) ?></div>
  <?php endforeach; ?>

  <div class="box">
    <p style="margin-top:0;">La <strong>carte GPX</strong> est une page séparée, comme la carte générale OSM Map Plus : elle affiche le tracé et les points de passage d'un fichier GPX, et peut y ajouter les photos géolocalisées de la galerie situées près du tracé.</p>
    <p>Adresse : <a href="<?= $e($map_url) ?>" target="_blank"><code><?= $e($map_url) ?></code></a> (<code>?id=…</code> ouvre directement un fichier). Visible des utilisateurs connectés<?= !empty($conf['osm_map_public']) ? ' et des visiteurs (réglage « carte publique » activé)' : '' ?>.</p>
    <form method="post" action="<?= $e($post_url) ?>" enctype="multipart/form-data">
      <input type="hidden" name="pwg_token" value="<?= $e($token) ?>">
      <input type="hidden" name="gpx_action" value="upload">
      <strong>Ajouter des fichiers GPX</strong> (30 Mo maximum chacun) :
      <input type="file" name="gpx_files[]" accept=".gpx,application/gpx+xml,application/xml,text/xml" multiple required>
      <button type="submit" class="primary">&#11014; Envoyer</button>
    </form>
  </div>

  <div class="box">
    <?php if (!$list): ?>
      <em>Aucun fichier GPX pour le moment.</em>
    <?php else: ?>
    <table>
      <thead><tr><th>Titre</th><th>Fichier d'origine</th><th>Points</th><th>Taille</th><th>Ajouté le</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $id => $g): ?>
        <tr>
          <td>
            <form class="inl" method="post" action="<?= $e($post_url) ?>" style="display:flex;gap:6px;">
              <input type="hidden" name="pwg_token" value="<?= $e($token) ?>">
              <input type="hidden" name="gpx_action" value="rename">
              <input type="hidden" name="id" value="<?= $e($id) ?>">
              <input type="text" name="title" value="<?= $e($g['title']) ?>" maxlength="120">
              <button type="submit" title="Enregistrer le titre">&#10003;</button>
            </form>
          </td>
          <td><?= $e($g['name']) ?></td>
          <td><?= (int)$g['points'] ?></td>
          <td><?= $e(number_format($g['size'] / 1024, 0, ',', ' ')) ?> Ko</td>
          <td><?= $e($g['date']) ?></td>
          <td style="white-space:nowrap;">
            <a href="<?= $e($map_url . '?id=' . $id) ?>" target="_blank">&#128506; Voir</a> &nbsp;
            <a href="<?= $e($root . 'plugins/osm_map/osmme-gpxfile.php?dl=1&id=' . $id) ?>">&#11015; GPX</a> &nbsp;
            <form class="inl" method="post" action="<?= $e($post_url) ?>" onsubmit="return confirm('Supprimer ce fichier GPX ?');">
              <input type="hidden" name="pwg_token" value="<?= $e($token) ?>">
              <input type="hidden" name="gpx_action" value="delete">
              <input type="hidden" name="id" value="<?= $e($id) ?>">
              <button type="submit" title="Supprimer">&#128465;</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
    <?php if ($list): ?>
    <p style="margin:10px 0 0;">
      <button type="button" class="primary" onclick="location.href='<?= $e($root . 'plugins/osm_map/osmme-gpxzip.php?pwg_token=' . $token) ?>'">&#11015; Tout télécharger (ZIP) pour sauvegarde</button>
      <span style="color:#555;font-size:0.85rem;margin-left:8px;">Les fichiers sont aussi conservés dans <code>_data/osm_map_gpx/</code> (désactiver ou supprimer le plugin ne les efface pas) ; pensez à inclure ce dossier dans vos sauvegardes du site.</span>
    </p>
    <?php endif; ?>
  </div>

  <div class="box">
    <strong>Albums dont la carte affiche un tracé GPX</strong>
    <p style="margin:6px 0;color:#555;">Ces albums se créent depuis la carte GPX (bouton « Créer album », option « La carte de cet album affiche le tracé GPX »).</p>
    <?php if (!$links): ?>
      <em>Aucun album lié pour le moment.</em>
    <?php else: ?>
    <table>
      <thead><tr><th>Album</th><th>Tracé GPX</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($links as $cat => $gid): ?>
        <tr>
          <td><a href="<?= $e($root . 'admin.php?page=album-' . (int)$cat) ?>"><?= $e(isset($cat_names[$cat]) ? $cat_names[$cat] : ('Album ' . $cat)) ?></a></td>
          <td><?= $e($list[$gid]['title']) ?></td>
          <td>
            <form class="inl" method="post" action="<?= $e($post_url) ?>" onsubmit="return confirm('Retirer le tracé de la carte de cet album ?');">
              <input type="hidden" name="pwg_token" value="<?= $e($token) ?>">
              <input type="hidden" name="gpx_action" value="unlink">
              <input type="hidden" name="cat" value="<?= (int)$cat ?>">
              <button type="submit">Délier</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
<?php
$_admin_content = ob_get_clean();
$template->assign('OSM_ADMIN_HTML', $_admin_content);
$template->set_filenames(array('plugin_admin_content' => dirname(__FILE__) . '/../template/admin.tpl'));
$template->assign_var_from_handle('ADMIN_CONTENT', 'plugin_admin_content');
