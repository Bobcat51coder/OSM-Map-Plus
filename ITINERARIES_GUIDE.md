# GPX itineraries — user guide (OSM Map Plus 1.2.0)

*[Version française](MODE_EMPLOI_ITINERAIRES.md)*

An **itinerary** is a GPX file (track, routes, waypoints) that the plugin shows on a map together with the photos found along the route. You can upload an existing GPX file or draw the itinerary yourself on the map.

## 1. Overview

| I want to… | Where | Who |
|---|---|---|
| Upload, rename, delete GPX files | Administration → Plugins → **OSM Map Plus** → **"Cartes GPX"** tab | Administrators |
| Draw an itinerary by hand | General map → **"✏️ Itinéraire"** button | Administrators |
| See a track and nearby photos | **GPX map** page ("GPX map" link in the top bar of the general map) | Logged-in users (everyone if the public map is enabled) |
| Overlay a track on the general map | **"GPX track"** menu of the general map | Users allowed to see the map |
| Create an album from a track | GPX map page → **"📁 Create album"** | Administrators |
| See the itinerary on an album's map | The album page (album created with the "link to the track" option) | Album visitors |

(The interface of the plugin is in French; the button names above are shown as they appear.)

## 2. Upload a GPX file

1. Administration → Plugins → **OSM Map Plus** (plugin settings) → **Cartes GPX** tab.
2. Choose one or more `.gpx` files (30 MB each at most) and click **Envoyer** (Send).
3. The title comes from the file (or its name). You can rename it or delete the file in the list, which also shows the albums linked to each track.

Files are stored in `_data/osm_map_gpx/` (outside the plugin folder, so they survive updates, deactivation and even deletion of the plugin). **Backup**: the "⬇ Tout télécharger (ZIP)" button gives all files in one archive, and "⬇ GPX" downloads one file; also include `_data/osm_map_gpx/` in your site backups. The folder is protected: a file is served only to people allowed to see the map. Files with an XML DTD or ENTITY declaration are rejected.

## 3. Draw an itinerary on the general map (administrators)

1. Open the general map ("OSM Map Plus" page) and click **✏️ Itinéraire**. A toolbar appears.
2. Choose the **drawing mode**: straight lines, on foot (follows paths), by bike (follows roads) or by car (follows roads).
3. **Click the map** to add points, from start to finish.
   - Click on the route line: insert a point there.
   - Drag a point to move it; double-click, right-click or Ctrl+click (Mac) a point or inside its zone: menu "Supprimer ce point" (delete).
   - **Stretch the route**: press on the line and drag; a point is created and pulls the two neighbouring segments. The **Nouveaux points : à la fin / au début** button (Modifier mode only; click to switch) chooses where points placed on the map are added (after the last point, or before the first).
   - **↶ Annuler le dernier point** (undo) and **🗑 Effacer** (clear) fix the route.
   - **Each point you place is a stage**: the **Rayon d'étape** menu (1 to 100 km, 10 km by default) sets the stage's zone, drawn as an orange dashed circle around the point. The chosen radius applies to the last point placed and the following ones; **Rayon pour tous** applies it to all points. Stages are saved in the GPX ("Étape n" waypoints with their radius).
   - **"pour tous"** checkbox next to *Rayon d'étape*: when checked, the chosen radius applies to all points (already placed and future ones).
   - **"Sans étapes"** checkbox: saves a plain track without stage points. A **"Distance de part et d'autre du tracé"** menu (250 m to 50 km) appears: photos within that distance of the track are taken into account. It is saved in the GPX and used as the default on the GPX map page.
4. **⏸ Pause (déplacer la carte)**: to go to another area (or continent) or change the scale, pause the drawing, move and zoom the map, then click **✎ Reprendre le tracé** (resume): clicks add points again.
5. Give the itinerary a **name** and click **💾 Enregistrer en GPX**. You land on the **GPX map** page of that track, with the nearby photos.

Photos and photo groups let clicks through while you draw, so you can click in the middle of a circle. The general map's "Create album" button is hidden while drawing (it would build an album from the whole map): use the one on the GPX map page.

In the on-foot, by-bike and by-car modes, the points of the route are sent to the public routing.openstreetmap.de service; please respect its terms of use. The straight-lines mode contacts no service.

**Edit or duplicate an existing itinerary.** In the drawing bar (**✏️ Itinéraire** button), the **"Itinéraire existant"** box lists the GPX itineraries. Shortcut: when you pick a track in the map's **"Tracé GPX"** list, the **✎ Modifier** and **📑 Dupliquer** buttons appear next to it and open the tool directly.

**The three bar modes.** When you click **✏️ Itinéraire**, the GPX tracks on display are hidden and the yellow bar offers three buttons: **➕ Créer** (create: drawing tools only, without the list of existing itineraries), **📑 Dupliquer** (duplicate: only the list of existing itineraries and the ✓ Valider button; the copy then opens in Modifier mode) and **✎ Modifier** (edit: the list, the ✓ Valider button (which loads the chosen itinerary) and all drawing tools, without a Duplicate button). The active button is underlined and boxed.

- **✎ Modifier** (edit) loads the chosen itinerary into the tool: its stages (with their radius and logbook) become points you can move, delete (right-click) or add to (click on the map). A track without stages is loaded as simplified points (60 at most), with its distance on both sides. Segments you do not touch keep their original path. **💾 Mettre à jour l'itinéraire** (update) then rewrites the same GPX file: albums already created stay linked but are not modified (then use **🔄 Mettre à jour l'album** on the GPX map to add the new photos). The file is rewritten: only the track, stages, radii and logbooks are kept (any elevations or timestamps are lost).
- **📑 Dupliquer** (duplicate) first creates a copy (stages and logbooks included, without the linked albums) and then loads it: you edit the copy without touching the original. Once the copy is edited and saved, you land on the GPX map, where **📁 Créer album** creates the album for that variant.
- After loading, **Enregistrer comme nouvel itinéraire** (save as new) saves the edited track under another name, leaving the original untouched.

## 4. The GPX map page

- **File choice** and **basemap** at the top.
- The track shows **direction arrows** (from the first to the last point of the file), start and end markers, waypoints, **distance** and **ascent**.
- **Photos proches** (nearby photos) checkbox: shows the geolocated photos near the track on the map **as thumbnails** (up to 3000; neighbouring photos merge into one thumbnail with a count, which splits when you zoom in). It does not open the list. For a track created with stages, the **Sélection** menu offers two modes:
  - *par étapes (rayon de chaque étape)*: photos within the radius of a stage, listed stage by stage;
  - *sans étapes : rayon variable sur tout le trajet*: photos within a distance of the track, with a **slider** from 50 m to 50 km (global view of the trip). This is also the only mode for a GPX file uploaded as is.
- **☰ Liste**: separate button that shows or hides the photo list on the right, **in route order**, with their count.
- Administrators, track created with stages: **🎯 Étapes** button (stage editor). The map shows the **perimeter of the chosen stage** (thick red circle, with the number of photos inside). Adjust the **radius** with the slider if needed (photos inside the perimeter of a closer stage are flagged), then **✓ Valider et suivante** to move on to the next stage; **💾 Enregistrer** writes the radii into the GPX file. Albums already created are not changed.
- **Trip log**: in the 🎯 Étapes editor, the text box under the radius lets you write a note per stage (5,000 characters max). **💾 Enregistrer** saves it in the GPX file (`osmme:note` tag); it is then shown under the thumbnails banner in the album ("Par étapes" mode), in the stage badge popup and in the waypoint popup on the GPX map. Photo points (computed on the fly) have no log.
- **From the album** (administrators): in "Par étapes" mode, the thumbnails banner has a **✏️ Carnet de route** button opening an edit box for the displayed stage (saved straight into the GPX). Visitors see the text under the banner, prefixed "Carnet de route — Étape n:". On the **first stage**, the text shows the log of **all** stages, one per line (normal type). Hovering a **stage badge** on the map shows a **white bubble** with the same text: summary of all stages for the first one, then that stage's note for the others.
- **Slideshow per stage**: the banner's **▶ Diaporama étape** and **▶ Diaporama itinéraire** buttons ("Par étapes" and "Par points photos" modes) play the displayed stage's photos, or the whole route's photos stage after stage (the title shows the current stage), full screen, with title and description, auto-play (3–10 s), ◀ ▶ or arrow keys, space to pause, Esc to close. The **Diaporama itinéraire** starts with a **map of the whole itinerary** (track and stages) and inserts, between two stages, a **map showing the stage just finished and the next one**. The red stage-perimeter circle is shown to administrators only.
- **Albums linked to the route**: when a route is shown on the GPX map, the line "📁 Album créé avec cet itinéraire: …" (administrators) lists the albums created from it, each with a link. **🔄 Mettre à jour l'album** first lets you pick the album, then offers the box "update regardless of capture or addition date" (checked by default). Unchecked, pick the criterion (date added or capture date) and the "between … and …" period, typed as dd/mm/yyyy (one bound is enough): only photos near the route within that period are added.
- **Album for the nearby photos**: on the GPX map, the **"Toute la photothèque"** list (next to "Photos proches") restricts the nearby-photo search to one album. When you draw a route on the general map with an album selected in "Votre choix", that album is carried over to the GPX map after saving.
- **Update an album** (administrators): photos added to the library after the album was created are not added automatically. On the GPX map, choose the track, tick "Photos proches" (same selection: stages or distance), then click **🔄 Mettre à jour l'album** (shown when the track is linked to an album): missing photos are appended to the album, none is removed. The same button (**🔄** icon with a tooltip) exists **in the album banner** (administrators): the server then recomputes the photos near the track by itself (stage radii, or the distance saved in the GPX, 1 km by default) and adds the missing ones. Only albums **linked to the track** ("The map of this album shows the GPX track" ticked at creation) are concerned. The 🔄 button in the album banner opens the same dialog: the album concerned, the "regardless of date" box and, if unchecked, the criterion and period.
- Administrators, track **without stages**: the button becomes **🎯 Points photos**. It ticks "Photos proches" and lets you step **point by point** (◀ ▶) through the photo groups along the track, with the point marked by its number, the grouping-radius slider and the photo count; the zone taken into account stays the **blue band** on both sides of the track (the "à moins de" distance slider), with no stage-style circle. View only (nothing is saved).
- In an album linked to a track **without stages**, **Par points photos** is **pre-ticked** on opening and the perimeter (red circle) of the displayed point is drawn on the map.
- Administrators: **📁 Créer album** (see below).
- **Permissions**: an administrator sees all tracks; other users only see the tracks **linked to an album they can access** (page list, general-map menu, file download). A track with no linked album is visible to administrators only.
- **Distance to the track**: for "sans étapes" photos, the distance is measured as the crow flies to the **track line** (nearest segment), not to the road. Draw in walking, cycling or driving mode so the line follows the road.

## 5. Create an album from a track (administrators)

1. On the GPX map page, tick the nearby photos box and choose the selection: *par étapes* (radius of each stage) or *sans étapes* (distance to the track set with the slider). The photos kept are those in the list; in stage mode the album receives them stage by stage.
2. Click **📁 Créer album**. Enter the album **name**, **parent album** (or the root) and the **photo order**: *route order* (distance along the track, start first) or *shooting date* (useful when the track passes the same places twice).
3. Keep **"La carte de cet album affiche le tracé GPX"** ticked if the itinerary should appear on the album's map.
4. **✓ Créer**. The album's photos follow **route order** (start first, Piwigo's manual order, editable in the album's photo management). The album is created **private**: only administrators see it until you change its status in Piwigo's album manager (a child of a private album stays private).

In the administration album manager, albums linked to a track carry a **🥾 GPX** badge. To unlink an album, use the **Cartes GPX** tab (deleting a GPX file also unlinks its albums).

## 6. The map of an itinerary album

On the page of an album linked to a track:

- the map is always displayed (even if its display is set to "none"), with the track and its arrows;
- it opens **in large size** (about 85 % of the window height, wider than the theme column, centred on the thumbnails); the **⤢ Réduire / Agrandir** button changes the size;
- if the album has **several thumbnail pages**, the map **centres on the photos of the displayed page**: a dot for each photo, replaced by its thumbnail; clicking a thumbnail opens the photo;
- in the **Tracé GPX** menu: **Photos de cette page** checkbox (show/hide), **🔍 Cette page** and **🗺️ Tout l'itinéraire** buttons to re-centre, **⤢ Agrandir / Réduire** button (taller and wider than the theme column, centred on the thumbnails).

### Step-by-step navigation

**Par étapes** checkbox (Tracé GPX menu), **checked by default** for an album linked to a track: instead of following the thumbnail pages, the map moves **from stage to stage**. For a track made with the Itinéraire tool, **its own stages** (with their own radius) are used and the map outlines the current stage with its **perimeter** (red circle). For a track **without stages** (imported GPX or "Sans étapes"), the checkbox becomes **"Par points photos"**: groups of nearby photos with a radius you choose (500 m to 25 km). Labels follow: *Étape 2/3* and *Vignettes de l'étape 2/3* on one side; *Point photos 2/3* and *Vignettes du point photos 2/3* on the other.

- Stages are numbered on the map (blue badges, the current one is red); **click a badge** to open that stage.
- **◀ Étape 3/12 ▶** buttons move to the previous or next stage: the map fits the stage and shows its photos as thumbnails.
- The same **◀ ▶** buttons are in the **bar above the thumbnails**, with **− / +** to **enlarge or reduce the thumbnails** (1.5× by default, remembered; enlarged thumbnails are loaded in better resolution) and **Revenir aux vignettes de la page**.
- The photo **title** and **description** are shown under each thumbnail (not repeated if the theme already shows them).
- **Administrators**: a small **✏️ Éditer** button under each thumbnail opens a **quick edit** window (photo name and description, as in Piwigo; the **capture and addition dates** are shown under the thumbnail). **Sauvegarder** saves through Piwigo's web service and updates the caption. The **🗑 Supprimer de l'itinéraire** button removes the photo from the album (it stays in the library); it is not put back afterwards by "Mettre à jour l'album". The window also lists the **albums** the photo belongs to (each with a link); after a removal it shows which albums the photo is now in.
- **Change the order of a stage's photos** (administrators): the banner's **↕ Réorganiser** button makes the stage's thumbnails movable (drag and drop, or the ‹ › arrows under each thumbnail on a touch screen). **✓ Enregistrer l'ordre** writes it to the album's **manual order** (the same one as Piwigo's "Manage album → Photo order"); **✕ Annuler** discards it. Only the stage's photos swap places among themselves: the other stages do not move. If the album is not in manual order, the plugin offers to switch it. In a manually ordered album, a stage's thumbnails follow that order (otherwise they are sorted by distance from the stage centre). Photos added later by "Mettre à jour l'album" go to the end of the album.
- **Clicking a badge** also opens an **information bubble**: name, number of photos, radius and the first thumbnails.
- A stage with no photo stays in the navigation, with the message "Aucune photo dans le périmètre de cette étape": enlarge its radius with the 🎯 Étapes editor.
- The **album thumbnails under the map are replaced by those of the stage** (with your theme's layout, even if the photos come from several album pages). A bar reminds you which stage is shown and offers **"Revenir aux vignettes de la page"** (back to the page's thumbnails); unticking "Par étapes" also restores the normal page.
- Piwigo's pagination links stay those of the album: clicking one reloads the normal page. Stage mode also works for a single-page album.
- If the theme's thumbnail grid is not recognised, a thumbnail strip under the map is used instead.
- Stage mode is **remembered for the session**: after clicking a thumbnail and coming back, or reloading the page, the displayed stage is restored.
- A smaller radius gives more stages, a larger one fewer. If the album is sorted by date, a place visited at two different times forms two stages.

## 7. On the general map

The **Tracé GPX** menu (before the basemap choice) overlays a track on the photos. It appears when at least one GPX file exists. The top bar also has **Continent** and **Pays** selectors: the map zooms to the chosen region. The map height is a plugin setting (**Plein écran** checkbox or a fixed height in pixels).

## 8. Limits and tips

- The plugin never changes photos or their coordinates: an itinerary album only **groups** existing photos.
- Photos without GPS coordinates are not included (see the "Photos without GPS" page).
- A photo is matched to the track by its **smallest distance to the track**; the list order follows the route.
- If a change does not show after a plugin update, force-reload the page (Windows: Ctrl+F5; Mac: Option + Command + R).
