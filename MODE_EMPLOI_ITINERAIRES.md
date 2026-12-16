# Itinéraires GPX — mode d’emploi (OSM Map Plus 1.2.0, plugin pour Piwigo)

*[English version](ITINERARIES_GUIDE.md)*

Un **itinéraire** est un fichier GPX (tracé, routes, points de passage) que le plugin affiche sur une carte, avec les photos qui se trouvent le long du parcours. Vous pouvez envoyer un fichier GPX existant ou tracer vous-même l'itinéraire sur la carte.

## 1. Vue d'ensemble

| Je veux… | Où | Qui |
|---|---|---|
| Envoyer, renommer, supprimer des fichiers GPX | Administration → Plugins → **OSM Map Plus** → onglet **« Cartes GPX »** | Administrateurs |
| Tracer un itinéraire à la main | Carte générale → bouton **« ✏️ Itinéraire »** | Administrateurs |
| Voir un tracé et les photos proches | Page **Carte GPX** (lien « Carte GPX » dans la barre du haut de la carte générale) | Utilisateurs connectés (ou tout le monde si la carte publique est activée) |
| Superposer un tracé à la carte générale | Menu **« Tracé GPX »** de la carte générale | Utilisateurs autorisés à voir la carte |
| Créer un album à partir d'un tracé | Page Carte GPX → **« 📁 Créer album »** | Administrateurs |
| Voir l'itinéraire sur la carte d'un album | Page de l'album (album créé avec l'option « lier au tracé ») | Visiteurs de l'album |

## 2. Envoyer un fichier GPX

1. Administration → Plugins → **OSM Map Plus** (réglages du plugin) → onglet **Cartes GPX**.
2. Choisissez un ou plusieurs fichiers `.gpx` (30 Mo maximum chacun) puis **Envoyer**.
3. Le titre est pris dans le fichier (ou son nom). Vous pouvez le renommer ou supprimer le fichier dans la liste ; la liste indique aussi les albums liés à chaque tracé.

Les fichiers sont rangés dans `_data/osm_map_gpx/` (hors du dossier du plugin : ils survivent aux mises à jour, à la désactivation et même à la suppression du plugin). **Sauvegarde** : le bouton « ⬇ Tout télécharger (ZIP) » donne tous les fichiers en une archive, et « ⬇ GPX » télécharge un fichier ; pensez aussi à inclure `_data/osm_map_gpx/` dans vos sauvegardes du site. Le dossier est protégé : un fichier n'est servi qu'aux personnes autorisées à voir la carte. Les fichiers contenant une déclaration XML de type DTD ou ENTITY sont refusés.

## 3. Tracer un itinéraire sur la carte générale (administrateurs)

1. Ouvrez la carte générale (page « OSM Map Plus ») puis cliquez sur **✏️ Itinéraire**. Une barre d'outils apparaît.
2. Choisissez le **mode de tracé** :
   - *en lignes droites* ;
   - *à pied (suit les chemins)* ;
   - *à vélo (suit les routes)* ;
   - *en voiture (suit les routes)*.
3. **Cliquez sur la carte** pour ajouter des points, du départ vers l'arrivée.
   - Glisser un point : le déplacer.
   - Clic sur le tracé : insérer un point à cet endroit.
   - Double-clic, clic droit ou Ctrl+clic (Mac) sur un point ou dans sa zone : menu « Supprimer ce point ».
   - **Étirer le tracé** : appuyez sur la ligne et glissez ; un point se crée et entraîne les deux segments voisins. Le bouton **Nouveaux points : à la fin / au début** (mode Modifier uniquement ; touchez-le pour basculer) choisit où s'ajoutent les points posés sur la carte (après le dernier point, ou avant le premier).
   - **↶ Annuler le dernier point** et **🗑 Effacer** corrigent le tracé.
   - **Chaque point posé est une étape** : le menu **Rayon d'étape** (1 à 100 km, 10 km par défaut) définit la zone de l'étape, dessinée en pointillés orange autour du point. Le rayon choisi s'applique au dernier point posé et aux suivants ; **Rayon pour tous** l'applique à tous les points. Les étapes sont enregistrées dans le GPX (points de passage « Étape n » avec leur rayon).
   - Case **« pour tous »** à côté de *Rayon d'étape* : cochée, le rayon choisi s'applique à tous les points (déjà posés et suivants).
   - Case **Sans étapes** : enregistre un tracé simple, sans points d'étape. Un menu **« Distance de part et d'autre du tracé »** (250 m à 50 km) apparaît : les photos situées à moins de cette distance du tracé seront prises en compte. Cette distance est enregistrée dans le GPX et sert de valeur par défaut sur la page Carte GPX. La carte montre la **bande bleue** de cette largeur de part et d'autre du tracé (elle suit le menu de distance).
4. **⏸ Pause (déplacer la carte)** : pour aller sur une autre zone (ou un autre continent) ou changer l'échelle, mettez le tracé en pause, déplacez et zoomez la carte, puis cliquez sur **✎ Reprendre le tracé** : les clics ajoutent de nouveau des points.
5. Donnez un **nom** à l'itinéraire puis cliquez sur **💾 Enregistrer en GPX**. Vous arrivez sur la page **Carte GPX** de ce tracé, avec les photos proches.

Les photos et groupes de photos laissent passer les clics pendant le tracé : vous pouvez pointer au milieu d'un cercle. Le bouton « Créer album » de la carte générale est masqué pendant le tracé (il créerait un album avec toute la carte) : utilisez celui de la page Carte GPX.

Pour les modes à pied, à vélo et en voiture, les points du tracé sont envoyés au service public routing.openstreetmap.de ; respectez ses conditions d'utilisation. Le mode « lignes droites » ne contacte aucun service.

**Modifier ou dupliquer un itinéraire existant.** Dans la barre de tracé (bouton **✏️ Itinéraire**), le cadre **« Itinéraire existant »** liste les itinéraires GPX. Raccourci : quand vous choisissez un tracé dans la liste **« Tracé GPX »** de la carte, les boutons **✎ Modifier** et **📑 Dupliquer** apparaissent à côté et ouvrent directement l'outil.

**Les trois modes de la barre.** Quand vous cliquez sur **✏️ Itinéraire**, les tracés GPX affichés sont masqués et la barre jaune propose trois boutons : **➕ Créer** (outils de dessin seuls, sans la liste des itinéraires existants), **📑 Dupliquer** (seulement la liste des itinéraires existants et le bouton ✓ Valider ; la copie est ensuite ouverte en mode Modifier) et **✎ Modifier** (la liste, le bouton ✓ Valider (qui charge l’itinéraire choisi) et tous les outils de dessin, sans bouton Dupliquer). Le bouton actif est souligné et encadré.

- **✎ Modifier** charge l'itinéraire choisi dans l'outil : ses étapes (avec leur rayon et leur carnet de route) deviennent des points que vous pouvez déplacer, supprimer (clic droit, menu) ou compléter (clic sur la carte). Un tracé sans étapes est chargé sous forme de points simplifiés (60 au plus), avec sa distance de part et d'autre. Les segments que vous ne touchez pas gardent leur tracé d'origine. **💾 Mettre à jour l'itinéraire** réécrit alors le même fichier GPX : les albums déjà créés restent liés, mais ne sont pas modifiés (utilisez ensuite **🔄 Mettre à jour l'album** sur la carte GPX pour y ajouter les nouvelles photos). Le fichier est réécrit : seuls le tracé, les étapes, les rayons et les carnets de route sont conservés (altitudes et horaires éventuels sont perdus).
- **📑 Dupliquer** crée d'abord une copie (étapes et carnets inclus, sans les albums liés) puis la charge : vous modifiez la copie sans toucher à l'original. Une fois la copie modifiée et enregistrée, vous arrivez sur la carte GPX, où **📁 Créer album** crée l'album de cette variante.
- Après un chargement, **Enregistrer comme nouvel itinéraire** enregistre le tracé modifié sous un autre nom, sans toucher à l'original.

## 4. La page Carte GPX

- **Choix du fichier** et **fond de carte** en haut.
- Le tracé affiche des **flèches de sens** (du premier au dernier point du fichier), des marqueurs de départ et d'arrivée, les points de passage, la **distance** et le **dénivelé positif**.
- Case **Photos proches** : affiche sur la carte les photos géolocalisées proches du tracé, **sous forme de vignettes** (jusqu'à 3000 ; les photos voisines se regroupent en une vignette avec le nombre de photos, qui s'éclate quand on zoome). Elle n'ouvre pas la liste. Pour un tracé créé avec des étapes, le menu **Sélection** propose deux modes :
  - *par étapes (rayon de chaque étape)* : les photos situées dans le rayon d'une étape, listées étape par étape ;
  - *sans étapes : rayon variable sur tout le trajet* : les photos à moins d'une certaine distance du tracé, avec un **curseur** de 50 m à 50 km (vue globale du trajet). C'est aussi le seul mode pour un fichier GPX envoyé tel quel.
- **☰ Liste** : bouton séparé qui affiche ou masque la liste des photos à droite, **dans l'ordre du parcours**, avec leur nombre.
- Administrateurs, tracé créé avec des étapes : bouton **🎯 Étapes** (éditeur d'étapes). La carte montre le **périmètre de l'étape choisie** (cercle rouge épais, avec le nombre de photos qu'il contient). Ajustez le **rayon** avec le curseur si besoin (les photos comprises dans le périmètre d'une autre étape plus proche sont signalées), puis **✓ Valider et suivante** pour passer à l'étape d'après ; **💾 Enregistrer** écrit les rayons dans le fichier GPX. Les albums déjà créés ne sont pas modifiés.
- **Carnet de route** : dans l'éditeur 🎯 Étapes, la zone de texte sous le rayon permet de saisir une note par étape (5 000 caractères maximum). Elle est enregistrée avec **💾 Enregistrer** dans le fichier GPX (balise `osmme:note`), puis affichée sous le bandeau des vignettes de l'album (mode « Par étapes »), dans la bulle du badge d'étape et dans la bulle du point sur la carte GPX. Les points photos (calculés à la volée) n'ont pas de carnet.
- **Depuis l'album** (administrateurs) : en mode « Par étapes », le bandeau des vignettes a un bouton **✏️ Carnet de route** qui ouvre une fenêtre de saisie pour l'étape affichée (enregistrement immédiat dans le GPX). Les visiteurs voient le texte sous le bandeau, précédé de « Carnet de route — Étape n : ». À la **première étape**, le texte affiché regroupe le carnet de **toutes** les étapes, une par ligne (caractères normaux). Au **survol d'une pastille d'étape** sur la carte, une **bulle blanche** affiche le même texte : résumé de toutes les étapes pour la première, puis la note de l'étape pour les suivantes.
- **Diaporama par étape** : les boutons **▶ Diaporama étape** et **▶ Diaporama itinéraire** du bandeau (modes « Par étapes » et « Par points photos ») lancent en plein écran les photos de l'étape affichée, ou celles de tout l'itinéraire étape après étape (le titre indique l'étape en cours), avec titre et description, lecture automatique (3 à 10 s), ◀ ▶ ou flèches du clavier, espace pour pause, Échap pour fermer. Le **Diaporama itinéraire** commence par une **carte de tout l'itinéraire** (tracé et étapes) et intercale, entre deux étapes, une **carte montrant l'étape terminée et l'étape suivante**. Le cercle rouge du périmètre d'étape n'est affiché qu'aux administrateurs.
- **Albums liés à l'itinéraire** : quand un itinéraire est affiché sur la carte GPX, la ligne « 📁 Album créé avec cet itinéraire : … » (administrateurs) liste les albums créés à partir de lui, avec un lien vers chacun. **🔄 Mettre à jour l'album** propose d'abord de choisir l'album, puis la case « Mettre à jour quelle que soit la date de capture ou d'ajout » (cochée par défaut). Si vous la décochez, choisissez le critère (date d'ajout ou date de capture) et la période « Entre le … et le … » saisie au clavier au format jj/mm/aaaa (une seule borne suffit) : seules les photos proches du tracé dans cette période sont ajoutées.
- **Album des photos proches** : sur la carte GPX, la liste **« Toute la photothèque »** (à côté de « Photos proches ») limite la recherche des photos proches aux photos d'un album. Quand vous tracez un itinéraire sur la carte générale avec un album choisi dans « Votre choix », ce même album est repris automatiquement sur la carte GPX après l'enregistrement.
- **Mettre à jour un album** (administrateurs) : les photos arrivées dans la photothèque après la création de l'album n'y sont pas ajoutées automatiquement. Sur la carte GPX, choisissez le tracé, cochez « Photos proches » (avec la même sélection : étapes ou distance), puis cliquez sur **🔄 Mettre à jour l'album** (bouton présent si le tracé est lié à un album) : les photos manquantes sont ajoutées à la fin de l'album, aucune n'est retirée. Le même bouton (icône **🔄**, avec une infobulle) existe **dans le bandeau de l'album** (administrateurs) : le serveur recalcule alors seul les photos proches du tracé (rayon des étapes, ou distance enregistrée dans le GPX, à défaut 1 km) et ajoute les manquantes. Seuls les albums **liés au tracé** (case « La carte de cet album affiche le tracé GPX » à la création) sont concernés. Le bouton 🔄 du bandeau de l'album ouvre la même fenêtre : album concerné, case « quelle que soit la date de capture ou d'ajout » et, si elle est décochée, critère et période.
- Administrateurs, tracé **sans étapes** : le bouton devient **🎯 Points photos**. Il coche « Photos proches » et permet de parcourir **de point en point** les regroupements de photos le long du tracé (◀ ▶), le point repéré par son numéro, le rayon de regroupement (curseur de rayon) et le nombre de photos ; la zone prise en compte reste la **bande bleue** de part et d'autre du tracé (distance du curseur « à moins de »), sans cercle d'étape. Consultation seulement (pas d'enregistrement).
- Dans un album lié à un tracé **sans étapes**, la case **Par points photos** est **précochée** à l'ouverture et le périmètre (cercle rouge) du point affiché est dessiné sur la carte.
- Administrateurs : **📁 Créer album** (voir ci-dessous).
- **Droits** : un administrateur voit tous les tracés ; les autres utilisateurs ne voient que les tracés **liés à un album auquel ils ont accès** (liste de la page, menu de la carte générale, téléchargement du fichier). Un tracé sans album lié n'est visible que des administrateurs.
- **Distance au tracé** : pour les photos « sans étapes », la distance est mesurée à vol d'oiseau jusqu'à la **ligne du tracé** (le segment le plus proche), pas à la route. Tracez en mode à pied, à vélo ou en voiture pour que la ligne suive la route.

## 5. Créer un album à partir d'un tracé (administrateurs)

1. Sur la page Carte GPX, cochez **Photos proches** et choisissez la sélection : *par étapes* (rayon de chaque étape) ou *sans étapes* (distance au tracé réglée avec le curseur). Les photos retenues sont celles de la liste ; en mode par étapes, l'album les reçoit étape par étape.
2. Cliquez sur **📁 Créer album**. Indiquez le **nom** de l'album, l'**album parent** (ou la racine) et l'**ordre des photos** : *ordre du parcours* (distance le long du tracé, départ en premier) ou *date de prise de vue* (utile si le tracé repasse aux mêmes endroits).
3. Laissez cochée l'option **« La carte de cet album affiche le tracé GPX »** si vous voulez que l'itinéraire apparaisse sur la carte de l'album.
4. **✓ Créer**. Les photos de l'album suivent **l'ordre du parcours** (départ en premier, ordre manuel de Piwigo, modifiable dans « Gérer les photos de l'album »). L'album est créé **privé** : seuls les administrateurs le voient tant que vous ne modifiez pas son statut dans la gestion des albums de Piwigo (un album enfant d'un album privé reste privé).

Dans la gestion des albums de l'administration, les albums liés à un tracé portent le badge **🥾 GPX**. Pour délier un album, utilisez l'onglet **Cartes GPX** (la suppression d'un fichier GPX délie aussi ses albums).

## 6. La carte d'un album itinéraire

Sur la page d'un album lié à un tracé :

- la carte s'affiche d'office (même si son affichage est réglé sur « Pas d'affichage »), avec le tracé et ses flèches ;
- elle s'ouvre **en grande taille** (environ 85 % de la hauteur de la fenêtre, plus large que la colonne du thème, centrée sur les vignettes) ; le bouton **⤢ Réduire / Agrandir** change la taille ;
- si l'album compte **plusieurs pages de vignettes**, la carte se **centre sur les photos de la page affichée** : un point pour chaque photo, remplacé par son imagette ; cliquer sur une imagette ouvre la photo ;
- dans le menu **Tracé GPX** : case **Photos de cette page** (afficher/masquer), boutons **🔍 Cette page** et **🗺️ Tout l'itinéraire** pour recadrer, bouton **⤢ Agrandir / Réduire** (carte plus haute et plus large que la colonne du thème, centrée sur les vignettes).

### Navigation par étapes

Case **Par étapes** (menu Tracé GPX), **cochée d'emblée** pour un album lié à un tracé : au lieu de suivre les pages de vignettes, la carte se déplace **d'étape en étape**. Pour un tracé créé avec l'outil Itinéraire, ce sont **ses étapes** (avec leur rayon propre) qui sont utilisées ; la carte entoure l'étape courante de son **périmètre** (cercle rouge). Pour un tracé **sans étapes** (GPX importé ou case « Sans étapes »), la case devient **« Par points photos »** : ce sont des regroupements de photos proches, avec un rayon à choisir (500 m à 25 km). Les libellés suivent : *Étape 2/3*, *Vignettes de l'étape 2/3* d'un côté ; *Point photos 2/3*, *Vignettes du point photos 2/3* de l'autre.

- Les étapes sont numérotées sur la carte (pastilles bleues, l'étape en cours est rouge) ; **cliquer sur une pastille** ouvre cette étape.
- Boutons **◀ Étape 3/12 ▶** pour passer à l'étape précédente ou suivante : la carte se cale sur l'étape et affiche ses photos en imagettes.
- Les mêmes boutons **◀ ▶** se trouvent dans le **bandeau au-dessus des vignettes**, avec **− / +** pour **agrandir ou réduire les vignettes** (1,5× par défaut, mémorisé ; les vignettes agrandies sont chargées en meilleure définition) et **Revenir aux vignettes de la page**.
- Sous chaque vignette s'affichent le **titre** et le **descriptif** de la photo (sans doublon si le thème les montre déjà).
- **Administrateurs** : un petit bouton **✏️ Éditer** sous chaque vignette ouvre une fenêtre d'**édition rapide** (nom et description de la photo, comme dans Piwigo ; les **dates de capture et d'ajout** sont rappelées sous la miniature). **Sauvegarder** enregistre par le service web de Piwigo et met à jour la légende. Le bouton **🗑 Supprimer de l'itinéraire** retire la photo de l'album (elle reste dans la photothèque) ; elle n'est pas remise ensuite par « Mettre à jour l'album ». La fenêtre liste aussi les **albums** où se trouve la photo (avec un lien vers chacun) ; après un retrait, elle indique dans quels albums la photo se trouve désormais.
- **Changer l'ordre des photos d'une étape** (administrateurs) : le bouton **↕ Réorganiser** du bandeau rend les vignettes de l'étape déplaçables (glisser-déposer, ou flèches ‹ › sous chaque vignette pour un écran tactile). **✓ Enregistrer l'ordre** l'écrit dans l'**ordre manuel** de l'album (le même que « Gérer l'album → Ordre des photos » de Piwigo) ; **✕ Annuler** abandonne. Seules les photos de l'étape changent de place entre elles : les autres étapes ne bougent pas. Si l'album n'est pas en ordre manuel, le plugin propose de l'y passer. Dans un album en ordre manuel, les vignettes d'une étape suivent cet ordre (sinon elles sont classées par distance au centre de l'étape). Les photos ajoutées ensuite par « Mettre à jour l'album » vont à la fin de l'album.
- **Cliquer sur une pastille** ouvre en plus une **bulle d'information** : nom, nombre de photos, rayon et premières vignettes.
- Une étape qui ne contient aucune photo reste dans la navigation, avec le message « Aucune photo dans le périmètre de cette étape » : agrandissez son rayon avec l'éditeur 🎯 Étapes.
- Les **vignettes de l'album sous la carte sont remplacées par celles de l'étape** (avec la mise en page de votre thème, même si les photos viennent de plusieurs pages de l'album). Un bandeau rappelle l'étape affichée, porte les boutons **◀ ▶** de changement d'étape, les boutons **− / +** pour agrandir ou réduire les vignettes (1,5× par défaut, mémorisé) et **« Revenir aux vignettes de la page »** ; décocher « Par étapes » rétablit aussi la page normale.
- Les liens de pagination de Piwigo restent ceux de l'album : cliquer sur l'un d'eux recharge la page normale. Le mode étapes fonctionne aussi pour un album d'une seule page.
- Si la grille de vignettes du thème n'est pas reconnue, une bande d'imagettes sous la carte la remplace.
- Le mode étapes est **mémorisé pour la session** : après un clic sur une vignette puis retour, ou un rechargement de la page, l'étape affichée est retrouvée.
- Un rayon plus petit donne plus d'étapes, un rayon plus grand en donne moins. Si l'album est trié par date, un lieu visité à deux moments différents forme deux étapes.

## 7. Sur la carte générale

Le menu **Tracé GPX** (avant le choix du fond de carte) superpose un tracé aux photos. Il apparaît s'il existe au moins un fichier GPX visible par l'utilisateur. La barre du haut propose aussi des sélecteurs **Continent** et **Pays** : la carte se cadre sur la région choisie. La hauteur de la carte est réglable dans les réglages du plugin (case **Plein écran** ou hauteur fixe en pixels).

## 8. Limites et conseils

- Le plugin ne modifie jamais les photos ni leurs coordonnées : un album itinéraire ne fait que **regrouper** les photos existantes.
- Les photos sans coordonnées GPS ne sont pas retenues (voir la page « Photos sans GPS »).
- Une photo est rattachée au tracé selon sa **plus petite distance au tracé** ; l'ordre de la liste suit le parcours.
- Si une modification n'apparaît pas après une mise à jour du plugin, faites un rechargement forcé de la page (Windows : Ctrl+F5 ; Mac : Option + Commande + R).
