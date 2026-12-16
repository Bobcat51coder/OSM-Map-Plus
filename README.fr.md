# OSM Map Plus — Plugin Piwigo

*[English version](README.md)*

Affiche une carte interactive sur votre galerie Piwigo avec toutes les photos géolocalisées (GPS), propose plusieurs fonds de carte, une vue 3D en relief, et permet de géotagger les photos depuis l'administration.

Licence : [GNU GPL-2.0](LICENSE) — Compatible tous thèmes.

## Fonctionnalités

**Itinéraires GPX** — voir le [mode d'emploi des itinéraires](MODE_EMPLOI_ITINERAIRES.md)
- Page de carte GPX séparée (envoi en administration), tracé, points de passage, flèches de sens, photos proches listées dans l'ordre du parcours
- Menu « Tracé GPX » sur la carte générale ; les administrateurs peuvent tracer un itinéraire et l'enregistrer en GPX
- Album privé créé avec les photos le long d'un tracé, dont la carte affiche le tracé et les photos de chaque page de vignettes

**Carte de la galerie**
- Clustering automatique des marqueurs, adapté aux grandes galeries (plusieurs dizaines de milliers de photos)
- Menu **« Fond »** : Carto Voyager, OpenStreetMap, **OpenStreetMap France**, **OpenFreeMap**, Satellite (Esri), **Satellite + noms**, Topographique (le choix du visiteur est mémorisé dans son navigateur)
- Bouton **« 3D »** : ouvre dans un nouvel onglet une vue en relief (inclinaison, exagération du relief réglable), avec les photos regroupées, le fond au choix et le filtre d'album en cours. Le bouton « 3D » est aussi présent sur la mini-carte des pages photo, sur la carte de l'onglet d'édition photo et sur les cartes de la gestion par lot (la photo concernée est mise en évidence)
- Marges latérales autour de la carte et zoom à la molette activé seulement après un clic dans la carte : on peut faire défiler la page sans déplacer la carte
- Bouton **« Vignettes »** : les groupes de photos (et les photos isolées) s'affichent sous forme de miniatures avec leur nombre de photos, comme dans Apple Photos (choix mémorisé dans le navigateur)
- Bouton **« ▶ Diaporama »** dans le panneau liste : ouvre dans un nouvel onglet un diaporama plein écran des photos de la zone visible (et de l'album filtré), par date croissante (ordre réglable : date croissante, décroissante ou aléatoire), avec lecture automatique, flèches du clavier, mini-carte de localisation (500 photos maximum)
- Panneau liste latéral synchronisé avec la zone visible
- Filtrage par album, géocodeur (recherche de lieu)
- Création d'un album Piwigo depuis les photos visibles sur la carte (réservé aux administrateurs ; les autres utilisateurs ne voient que les listes)
- Page « OSM Map Plus » : carte plein écran de toutes les photos (utilisateurs connectés)
- Mini-carte « Localisation » sur les pages photo (menu « Fond », fond et hauteur réglables)
- Contrôle d'accès : carte réservée aux connectés ou ouverte au public (albums publics uniquement)

**Géotaggage (administration)**
- Mode unitaire de la gestion par lot : carte, recherche de lieu, boutons Copier / Coller les coordonnées
- Mode global de la gestion par lot : action « OSM Map Plus » (grande carte, recherche, lieux favoris, fonds) pour géotagger toute la sélection d’un coup
- Onglet « OSM Map Plus » sur la fiche d'édition d'une photo : carte, recherche, enregistrement ou effacement du GPS
- Mêmes fonds de carte que la galerie (menu « Fond » sur chaque carte)
- Menu « Lieux favoris », comparaison avec le GPS des fichiers, audit de la galerie : voir « Outils GPS / EXIF »

## Ce que OSM Map Plus apporte en plus de piwigo-openstreetmap

OSM Map Plus peut être utilisé seul ou à côté de `piwigo-openstreetmap` (voir « Masquer si OSM natif actif » et « Position de la carte »). Comparaison établie d'après la [fiche PEM de piwigo-openstreetmap](https://piwigo.org/ext/extension_view.php?eid=701) (révision 16.b, toujours la dernière au 6 décembre 2026) et des essais côte à côte. Pour piwigo-openstreetmap, la prise en charge du GPX est seulement celle annoncée sur sa fiche ; le détail n'a pas été testé.

| | piwigo-openstreetmap | OSM Map Plus |
|---|---|---|
| Carte de la galerie | Carte du monde (menu, albums) | Carte avec **clustering AJAX** (dizaines de milliers de photos), filtre par album, géocodeur, panneau liste synchronisé |
| Mode « Vignettes » | — | **Oui** : groupes et photos isolées en miniatures avec leur nombre |
| Diaporama de la zone visible | — | **Oui**, plein écran, avec mini-carte |
| Créer un album depuis la carte | — | **Oui** (administrateurs) |
| Fonds de carte | Mapnik, OSM, serveurs de tuiles personnalisés | Carto Voyager, OSM, **OSM France**, **OpenFreeMap (vectoriel)**, Satellite, **Satellite + noms**, Topographique ; choix mémorisé par visiteur |
| Vue 3D en relief | — | **Oui** (bouton « 3D » sur toutes les cartes) |
| Position de la carte | Fixe | **En haut / en bas / pas d'affichage**, réglage général **et par album** (onglet « Affichage par album » ou page Propriétés de l'album) |
| Petite carte de la page photo | Panneau de droite | Panneau « Information » avec **vignette de la photo** comme repère, fonds au choix, bouton 3D |
| Géotaggage par lot | Action « OSM GeoTag » (petite carte) | Action **« OSM Map Plus »** : grande carte, **recherche de lieu**, lieux favoris, Copier/Coller, fonds de carte, option « effacer le GPS » |
| Géotaggage unitaire | Carte + recherche | Carte + recherche + **lieux favoris** + Copier/Coller + « Lieu favori » en un clic |
| Lieux favoris | Liste de lieux enregistrés | **Page de gestion** (ajout, édition, carte, hiérarchie), **export/import JSON**, sauvegarde automatique, **import des lieux de piwigo-openstreetmap** |
| Fichiers GPX | Pris en charge (d'après sa fiche) | **Carte GPX dédiée** (envoi en administration, tracé, routes, points de passage, départ/arrivée, distance et dénivelé, **flèches de sens**), aussi superposable à la carte générale |
| Photos le long d'un tracé | — | **Oui** : photos géolocalisées à 50 m – 50 km du tracé, **listées dans l'ordre du parcours** |
| Tracer un itinéraire | — | **Oui** (administrateurs) : tracé sur la carte (lignes droites, à pied, à vélo ou en voiture en suivant les routes), enregistré en GPX |
| Album depuis un tracé | — | **Oui** (administrateurs) : album privé construit avec les photos proches, **dont la carte affiche le tracé** et se centre sur les photos de chaque page de vignettes |
| Contrôle des positions | — | **Comparaison base / GPS EXIF** du fichier, page d'audit « Écarts GPS / EXIF », page « Photos sans GPS » |
| Piwigo 16 | Oui | Oui (page Propriétés d'album adaptée) |
| Piwigo 17 (beta1) et thème Macadamia | — | Oui (carte affichée même si le thème n'affiche pas `footer_elements`) |

**Là où piwigo-openstreetmap reste devant :** réglages de repères et de popups, serveurs de tuiles personnalisés et traductions en 31 langues (l'interface d'OSM Map Plus est en français ; l'anglais n'est que partiel pour l'instant).

## Prérequis

- Piwigo 13 ou supérieur, PHP 7.4 ou supérieur
- Un navigateur avec **WebGL** pour les fonds OpenFreeMap, Satellite + noms et la vue 3D (les autres fonds fonctionnent sans)
- Un accès Internet depuis le navigateur des visiteurs vers les services de cartes listés plus bas
- Une clé API **CartoDB** gratuite uniquement si vous utilisez le fond Carto Voyager (voir Configuration)

## Installation

1. Installer depuis Administration → Plugins → Ajouter un nouveau plugin (recherche « OSM Map Plus »), ou décompresser l'archive dans `plugins/osm_map/`
2. Activer le plugin depuis Administration → Plugins
3. Configurer depuis Administration → Plugins → OSM Map Plus (bouton « Paramètres »)

Pour mettre à jour : remplacer le dossier `plugins/osm_map/` (ou utiliser la mise à jour de Piwigo), puis vider le cache du navigateur (Ctrl/Cmd + Maj + R).

## Configuration

| Option | Défaut | Description |
|---|---|---|
| Affichage public | Non | Carte visible par les visiteurs non connectés (photos des albums publics uniquement) |
| Hauteur de la carte | 500 px | Entre 200 et 1200 px |
| Carte galerie — marges extérieures | auto | Espace vide autour de la carte de la galerie (haut / droite / bas / gauche, 0 à 300 px ; vide = automatique) |
| Carte galerie — épaisseur du cadre | 1 px haut/bas, 14 px côtés | Largeur des bandes autour de la carte (par côté, 0 à 100 px) |
| Carte galerie — aspect du cadre | Plat | Plat, relief ou creux (biseau calculé depuis la couleur du cadre) |
| Carte galerie — ombre | Automatique | Automatique, aucune, légère, moyenne ou forte |
| Carte galerie — couleur du cadre | #dddddd | Couleur des bandes autour de la carte (sélecteur, ou « Par défaut ») |
| Hauteur carte mondiale | 600 px | Hauteur de la page « OSM Map Plus » (300 à 2000 px) |
| Nombre max de photos | 5000 | Limite indicative pour la carte galerie (0 = illimité) |
| Zoom initial | 5 | 1 = monde entier, 18 = détail rue ; la carte se recentre ensuite sur les photos |
| Masquer si OSM natif actif | Non | Masque notre carte si le plugin `piwigo-openstreetmap` est actif, pour éviter deux cartes |
| Clé API CartoDB | vide | Nécessaire pour le fond Carto Voyager (voir ci-dessous) |
| Fond de carte — Galerie | Carto Voyager | Fond affiché à l'ouverture de la carte de la galerie |
| Fond de carte — Page d'une photo | Carto Voyager | Fond de la mini-carte « Localisation » des pages photo |
| Hauteur de la carte — Page d'une photo | 220 px | Hauteur de la mini-carte (150 à 800 px) |
| Fond de carte — Gestion par lot | Carto Voyager | Fond affiché à l'ouverture des cartes du mode unitaire |
| Hauteur de la carte — Gestion par lot | 280 px | Hauteur de chaque carte du mode unitaire (150 à 800 px) |
| Fond de carte — Édition d'une photo | Carto Voyager | Fond de l'onglet « OSM Map Plus » de la page d'édition d'une photo |
| Hauteur de la carte — Édition d'une photo | 400 px | Hauteur de la carte de l'onglet d'édition (200 à 1000 px) |

Toutes les listes de fonds sont identiques. Les visiteurs et administrateurs peuvent changer de fond avec le menu « Fond » ; leur choix reste valable tant que le fond par défaut n'est pas modifié dans les paramètres.

### Clé API CartoDB

Depuis le 26/08/2026, les tuiles Carto Voyager nécessitent une clé gratuite : <https://carto.com/basemaps/apikey/>. Collez-la dans les paramètres du plugin. Les autres fonds n'en ont pas besoin. Si le plugin **Geo Album** est installé, la clé renseignée dans l'un des deux plugins est utilisée par l'autre.

### Remarques

- Dans la gestion par lot, les fonds vectoriels (OpenFreeMap, Satellite + noms) ne sont proposés que si la page affiche 8 photos ou moins : chaque carte de ce type consomme un contexte WebGL et les navigateurs en limitent le nombre.
- Si le fond choisi ne répond pas (par exemple clé Carto absente), les cartes de géotaggage et la mini-carte des pages photo basculent automatiquement sur OpenStreetMap.
- Compatibilité : le plugin réutilise le Leaflet déjà présent sur la page (par exemple celui de `piwigo-openstreetmap`) au lieu d'en charger un second.

### Enregistrement des coordonnées GPS

OSM Map Plus enregistre les coordonnées **uniquement dans la base de données Piwigo** (colonnes `latitude` et `longitude`). Il n'écrit pas dans les métadonnées des fichiers (EXIF, XMP, IPTC).

- Onglet d'édition d'une photo : enregistrement direct en base par OSM Map Plus.
- Gestion par lot : OSM Map Plus affiche la carte et remplit les champs `osmlat-ID` et `osmlon-ID` ; l'enregistrement est assuré par le gestionnaire de `piwigo-openstreetmap` (mêmes noms de champs). Gardez ce plugin actif pour la sauvegarde par lot.
- Pour écrire les coordonnées dans les fichiers JPEG, utilisez un plugin dédié comme `geo_tag_editor` (photo par photo).
- Attention : une synchronisation des métadonnées depuis les fichiers peut écraser des coordonnées enregistrées seulement en base. Les outils ci-dessous aident à repérer ces écarts.

## Outils GPS / EXIF (administration)

Boutons en haut de la page des paramètres du plugin (sous les statistiques). La lecture du GPS des fichiers (JPEG/TIFF) est en lecture seule et demande l'extension PHP `exif`.

- **Comparaison base / fichier** : dans l'onglet d'édition d'une photo, un bandeau compare la position en base au GPS EXIF du fichier (écart en m ou km), avec une seconde carte « fichier » et un bouton « Utiliser la position du fichier ». En gestion par lot, un bandeau orange signale les photos concernées.
- **Écarts GPS / EXIF** (audit de la galerie) : analyse par paquets de tous les JPEG/TIFF (seuil d'écart au choix), liste les différences avec vignettes, pagination (24 à 200 lignes) et tri (ordre d'analyse, date de prise de vue, écart, nom). On peut appliquer la position du fichier à la base, ligne par ligne ou en lot, ou valider l'écart.
- **Écarts validés** : « Valider l'écart » garde la position de la base et ne la resignale plus, tant que la base et le fichier ne changent pas. Table `osm_map_exif_ok`, sauvegarde automatique dans `_data/osm_map_validated.json` (conservée à la désinstallation, rechargée à la réinstallation), export/import JSON.
- **Photos sans GPS** : liste paginée (24 à 200 par page) des photos sans position en base, avec filtre par album et tri par date ; un clic sur la vignette ouvre l'éditeur de position dans un nouvel onglet. Un repère signale les photos dont le fichier contient déjà un GPS.
- **Lieux favoris** : liste à plat (ajouter, renommer, corriger, supprimer), carte avec recherche d'adresse pour créer un lieu, carte générale de tous les lieux. Menu « Lieux favoris » dans l'onglet d'édition d'une photo (avec « Enregistrer ce lieu »), dans la gestion par lot et, pour les administrateurs, à côté du choix d'album sur la carte générale. Table `osm_map_places`, sauvegarde automatique dans `_data/osm_map_places.json` (rechargée à la réinstallation), export/import JSON, import des lieux de `piwigo-openstreetmap` s'il est installé (doublons ignorés).

## Services externes utilisés

Les cartes chargent leurs ressources depuis le navigateur du visiteur :

- [jsDelivr](https://www.jsdelivr.com/) et [unpkg](https://unpkg.com/) — bibliothèques Leaflet (et ses icônes), Leaflet.markercluster, MapLibre GL
- [OpenStreetMap](https://www.openstreetmap.org/), [OpenStreetMap France](https://www.openstreetmap.fr/), [OpenTopoMap](https://opentopomap.org/) — tuiles
- [CARTO](https://carto.com/) — tuiles Voyager (clé API)
- [OpenFreeMap](https://openfreemap.org/) — fond vectoriel et noms de lieux
- [Esri World Imagery](https://www.arcgis.com/) — imagerie satellite
- [AWS Terrain Tiles](https://registry.opendata.aws/terrain-tiles/) — relief de la vue 3D
- [Nominatim](https://nominatim.org/) — géocodage (recherche de lieu)
- [routing.openstreetmap.de](https://routing.openstreetmap.de/) — suivi des routes et chemins quand un administrateur trace un itinéraire (seuls les points du tracé en cours sont envoyés)

Respectez les conditions d'utilisation de chaque service, notamment pour les galeries à fort trafic.

## Crédits

**Conception, cahier des charges et tests**
Bobcat-Fr

**Développement assisté par IA**
Code généré par [Claude](https://claude.ai) (Anthropic) via une session de développement itératif — spécifications, corrections et validation assurées par Bobcat-Fr.

**Bibliothèques utilisées**
- [Leaflet](https://leafletjs.com/) 1.9.4 — carte interactive (BSD 2-Clause)
- [Leaflet.markercluster](https://github.com/Leaflet/Leaflet.markercluster) 1.5.3 — clustering (MIT)
- [MapLibre GL JS](https://maplibre.org/) 4.7.1 et [maplibre-gl-leaflet](https://github.com/maplibre/maplibre-gl-leaflet) 0.0.22 — fonds vectoriels et vue 3D (BSD 3-Clause / ISC)
- Données cartographiques © contributeurs [OpenStreetMap](https://www.openstreetmap.org/copyright) (ODbL)

## Licence

GNU GPL-2.0 ou ultérieure — voir le fichier [LICENSE](LICENSE).

## Changelog
- **1.2.0** — (reprend le travail préparé d'abord sous le numéro 1.1.31) Nouveaux **itinéraires GPX**, voir le [mode d'emploi des itinéraires](MODE_EMPLOI_ITINERAIRES.md). **Carte GPX** : une page séparée (comme la carte générale OSM Map Plus, avec un lien dans sa barre du haut) qui affiche le tracé, les routes et les points de passage d'un fichier GPX, avec marqueurs de départ/arrivée, distance et dénivelé positif, choix du fond de carte et option pour afficher les photos géolocalisées situées à une distance choisie du tracé. Les fichiers GPX s'envoient et se gèrent dans le nouvel onglet d'administration **« Cartes GPX »** (stockés dans `_data/osm_map_gpx/`, protégés contre l'accès direct). La carte GPX a aussi une **liste des photos** à droite (dans l'ordre du parcours) et, pour les administrateurs, un bouton **« Créer album »** qui crée un album avec les photos proches, éventuellement lié au tracé pour que la carte de l'album l'affiche ; les photos de l'album sont dans l'ordre du parcours (départ en premier) ou, en option, par date de prise de vue. Les itinéraires tracés avec l'outil Itinéraire gardent leurs **étapes (chaque point avec son rayon)** : les photos peuvent être sélectionnées par étape ou, sans étapes, à une distance variable de l'ensemble du trajet. Un mode **« Par étapes »** fait avancer la carte de l'album d'étape en étape (groupes de photos proches, pastilles numérotées, boutons précédent/suivant) et remplace les vignettes sous la carte par celles de l'étape (mémorisé pour la session). La carte d'un album lié s'ouvre en grande taille. La page de la carte générale reçoit des sélecteurs **Continent** et **Pays** (la carte se cadre sur la région choisie), et sa hauteur devient un vrai réglage (case « Plein écran » ou hauteur fixe en pixels, onglet Réglages). Les étapes sans photo restent dans la navigation par étapes de l'album (avec un message). L'outil de dessin a une case **Sans étapes** (tracé simple : on définit une distance de part et d'autre du tracé, enregistrée dans le GPX et utilisée par défaut pour sélectionner les photos). La page Carte GPX propose les mêmes fonds de carte que la carte générale (OpenFreeMap, Satellite + noms…) et partage le fond choisi. **Droits** : les non-administrateurs ne voient (carte, menu, téléchargement) que les tracés liés à un album auquel ils ont accès. Un **éditeur d'étapes** sur la carte GPX (administrateurs, bouton « Étapes ») montre le périmètre de chaque étape, permet d'en ajuster le rayon, de le valider et de passer à l'étape suivante, puis enregistre les rayons dans le GPX ; dans l'album, les étapes définies dans le tracé sont utilisées par défaut et le périmètre de l'étape courante est tracé. Un **téléchargement de tous les fichiers GPX en ZIP** (sauvegarde) est disponible dans l'onglet d'administration. Les tracés affichent de petites **flèches de sens** (du premier au dernier point du fichier). Sur un album lié comptant plusieurs pages de vignettes, la carte est **centrée sur les photos de la page affichée**, montrées en points et imagettes (case pour les masquer, boutons « Cette page » / « Tout l'itinéraire » pour recadrer) ; la carte y est plus haute d'office, avec un bouton « Agrandir » (environ 85 % de la hauteur de la fenêtre, plus large que la colonne du thème). Les administrateurs peuvent aussi **tracer un itinéraire sur la carte générale** (bouton « Itinéraire » : clic pour ajouter des points, suivi optionnel des routes et chemins à pied, à vélo ou en voiture via le service public routing.openstreetmap.de) et l'enregistrer en fichier GPX, puis poursuivre sur la carte GPX (un bouton **Pause** permet de déplacer la carte avant de reprendre le tracé ; curseur de distance jusqu'à 50 km ; les albums créés depuis la carte GPX sont **privés**). Sur la carte générale, un menu **« Tracé GPX »** superpose un tracé aux photos. **Tracés sans étapes** : une bande bleue montre la distance choisie de part et d'autre du tracé pendant le dessin ; dans l'album « Par points photos » est précochée, et sur la carte GPX un bouton **« Points photos »** (administrateurs) parcourt les groupes de photos de point en point. **Carnet de route** : chaque étape peut porter une note (enregistrée dans le GPX, `osmme:note`), saisie par les administrateurs depuis le bandeau de l'album (bouton « Carnet de route ») ou depuis l'éditeur d'étapes, et affichée aux visiteurs sous le bandeau des vignettes et dans la bulle de l'étape. Un bouton **« Diaporama »** du bandeau lance en plein écran les photos de l'étape affichée. Un bouton **« Mettre à jour l'album »** (administrateurs, carte GPX) ajoute à un album lié les photos arrivées depuis sa création (rien n'est retiré) ; le même bouton est dans le bandeau de l'album, où le serveur recalcule seul les photos proches. Par ailleurs : Corrections (carte non affichée ou très lente dans plusieurs situations) : la carte d'un album inclut ses sous-albums (y compris un album qui ne contient que des sous-albums), et le test d'affichage ne compte que les albums publics pour un visiteur ; les liens vers les photos préfèrent le bon album. Page d'édition d'un album : la confirmation d'enregistrement est une bulle flottante au niveau de la ligne « OSM Map Plus » (elle ne masque plus le bouton d'enregistrement), avec le nombre de sous-albums mis à jour. Onglet « Affichage par album » : le tableau se rafraîchit à l'ouverture de la page et au retour sur l'onglet ou sur la page.
- **1.1.30** — Paramètres : le tableau d'affichage de la carte par album passe dans son propre onglet, **« Affichage par album »**, entre « Paramètres » et « Lieux favoris ».
- **1.1.29** — Piwigo 17 / thème **Macadamia** : la carte de la galerie ne s'affichait pas car le `footer.tpl` du thème n'affiche pas `footer_elements` ; détection automatique, avec repli sur les scripts de pied de page de Piwigo (la carte se place aussi dans le panneau d'infos de la page photo de Macadamia). Nouveaux réglages de la carte de la galerie : **marges** extérieures, **épaisseur du cadre** (par côté), **couleur du cadre**, **aspect du cadre** (plat, relief, creux) et **ombre** (voir Configuration) ; tous vides par défaut = rendu inchangé. Page de réglages : après l'enregistrement, le formulaire affiche les valeurs qui viennent d'être enregistrées (il affichait les précédentes) ; les champs numériques acceptent n'importe quelle valeur en pixels (marges et hauteurs de carte n'ont plus à être des multiples de 4, 10 ou 50).
- **1.1.19** — Paramètres : sous la case « Appliquer aux sous-albums » cochée, le nombre d'albums qui en héritent est indiqué.
- **1.1.18** — Quand un sous-album reçoit un réglage différent de celui de son parent coché, la case « Appliquer aux sous-albums » du parent est décochée automatiquement, sauf si d'autres sous-albums en héritent encore.
- **1.1.16** — Paramètres : le tableau se met à jour en place, sans rechargement visible de la page. Les sous-albums qui héritent d'un parent ont une case « Supprimer le réglage » : l'album suit alors le réglage général (option « sans héritage »), et sa propre case le fait hériter de nouveau.
- **1.1.13** — Paramètres : le tableau « Affichage de la carte par album » liste aussi les sous-albums qui héritent d'un parent (« Hérité de « parent » (…) »), avec possibilité de leur donner un réglage propre.
- **1.1.12** — Propriétés de l'album : un sous-album sans réglage propre affiche « Hérité de « parent » (…) » au lieu de « Général », quand il suit un parent dont la case « sous-albums » est cochée.
- **1.1.11** — Piwigo 17 : le titre « OSM Map Plus — … » et la version s'affichent dans l'en-tête des pages d'administration du plugin (au lieu de « Piwigo Administration Page »).
- **1.1.10** — Propriétés de l'album : champ compact (titre et menu sur une ligne, cases sur la suivante), compatible Piwigo 16 et 17 (il était coupé en 17) ; libellés alignés à gauche, textes d'aide en infobulle (ⓘ).
- **1.1.4** — Case « Supprimer le réglage » par album (Paramètres et Propriétés de l'album) : l'album revient au réglage général.
- **1.1.3** — La case « Appliquer aux sous-albums » est aussi dans la page « Propriétés » de l'album.
- **1.1.2** — Nouveau : case « Appliquer aux sous-albums » sur chaque ligne du tableau « Affichage de la carte par album » (le sous-album ayant son propre réglage garde le sien).
- **1.1.1** — Correctif : les liens vers les photos ouvertes depuis les cartes (popup d'un marqueur, panneau liste, diaporama, vue 3D) portent maintenant un **album de contexte** (l'album filtré sur la carte, sinon un album auquel la photo appartient et que le visiteur peut voir). Le chevron « haut » de la page photo mène donc à un vrai album et non plus à la liste globale à plat (`index.php?/categories/flat/start-N`). Nouveau réglage « Affichage de la carte sur la page d’accueil » (comme le réglage général / en haut / en bas / pas d’affichage).
- **1.1.0** — Gestion par lot (mode global) : nouvelle action **« OSM Map Plus »** avec grande carte, recherche de lieu, lieux favoris, choix du fond, Copier/Coller et option « Effacer le GPS » ; la position choisie est appliquée à toutes les photos sélectionnées (enregistrement assuré par le plugin lui-même), bouton « Lieu favori » (mode unitaire et par lot) et barre d’onglets commune aux pages d’administration : Paramètres, Lieux favoris, Photos sans GPS, Écarts GPS / EXIF. Page photo : la petite carte s’intègre au panneau « Information » du thème, avec la vignette de la photo comme repère (repli en bas de page si le panneau n’est pas trouvé). Nouveau réglage « Position de la carte de la galerie » (haut/bas) ; si piwigo-openstreetmap est actif, nos cartes restent en bas de page. Carte de la galerie : option « Pas d’affichage » et réglage par album dans la page « Propriétés » de l’album, qui prend la main sur le réglage général. Propriétés d’un album : compatible Piwigo 16 (page en AJAX, le choix est enregistré dès qu’il change). Lieux favoris : import plus robuste depuis piwigo-openstreetmap (table <préfixe>osm_places détectée, nombre de lieux affiché sur le bouton). Page Lieux favoris : bloc « Sauvegarde et import » placé en haut. Page photo : correction de la carte écrasée avec le thème Modus (placée avant la liste d’infos, avec repli sous la photo si le panneau est trop étroit). Paramètres : nouvelle section « Affichage de la carte par album » listant les albums avec réglage propre (haut/bas/masqué, modifiable sur place, avec ajout d’un album). Durcissement sécurité : jetons CSRF stricts, JSON échappé dans les blocs <script>, échappement des valeurs dans les panneaux de la carte.
- **1.0.8.2** — Correction : liens et vignettes des photos (clic sur la carte, mode « Vignettes », audit EXIF) quand Piwigo est installé dans un sous-dossier (`https://site/piwigo/`) : les adresses renvoyées sont maintenant absolues (merci à [Charles-69](https://github.com/Charles-69)).
- **1.0.8.1** — Accès par le menu découvrir sur le thème Bootstrap
- **1.0.8** — Édition d'une photo : comparaison de la position en base avec le GPS EXIF du fichier (JPEG, lecture seule) : bandeau d'alerte avec l'écart, seconde carte « fichier », bouton « Utiliser la position du fichier ». Alerte d'écart en gestion par lot, page d'audit « Écarts GPS / EXIF » et page « Photos sans GPS » (liste paginée) de toute la galerie, validation des écarts et lieux favoris (tables propres + sauvegarde dans `_data`). Nouveau bouton « Diaporama » (diaporama plein écran des photos de la zone visible, nouvel onglet). Bouton « Vignettes » : groupes de photos et photos isolées affichés en miniatures avec leur nombre (comme dans Apple Photos). Le panneau liste suit désormais le zoom et le déplacement de la carte, avec des miniatures plus larges (96×72) ; les liens des photos s'ouvrent dans un nouvel onglet. Vue 3D : les photos prises au même endroit restent groupées avec leur nombre, et un clic liste toutes les photos du groupe. L'entrée de menu « OSM Map Plus » est aussi ajoutée au menu déroulant « Explorer » des thèmes Bootstrap. Correction : la page « OSM Map Plus » chargeait un ancien fichier de style en cache ; erreur « countEl is not defined » en zoomant sur une zone sans photo.
- **1.0.7** — Menu « Fond » sur la carte de la galerie et sur les cartes de géotaggage : ajout d'OpenStreetMap France, OpenFreeMap et Satellite + noms. Bouton « 3D » (vue en relief dans un nouvel onglet). La vue 3D propose une case « Globe » : la Terre en sphère zoomable avec atmosphère (MapLibre GL JS 5). Dans l'administration, si un autre plugin impose un ancien Leaflet (< 1.0), OpenFreeMap n'est pas proposé et « Satellite + noms » passe en version raster Esri. Les paramètres proposent la même liste de fonds pour la galerie et le géotaggage. Compatibilité avec `piwigo-openstreetmap` (une seule instance de Leaflet sur la page). Conformité aux recommandations Piwigo : fichiers `index.php`, `maintain.class.php` (installation, mise à jour, désinstallation propre des réglages), fichiers de langue chargés, dossier `en_UK`. Cartes de géotaggage et mini-carte des pages photo plus robustes (recalcul de taille, bascule automatique sur OpenStreetMap si le fond ne répond pas). Correction d'un blocage de la page galerie lorsque le fond par défaut était OpenFreeMap ou Satellite + noms. Marges latérales et zoom à la molette après clic sur les cartes. Création d'album réservée aux administrateurs.
- **1.0.6** — Clé API CartoDB partagée avec le plugin Geo Album
- **1.0.5** — Bouton « Paramètres » dans la liste des plugins
- **1.0.4** — Adaptation à la clé API CARTO, correction de bug mineur
- **1.0.3** — Adaptation à CARTO : clé API nécessaire pour les tuiles Voyager
- **1.0.2** — Correction de la liste des albums, recherche multicritère lieux et albums, correction des en-têtes pour publication
- **1.0.1** — Changement de numérotation pour la publication
