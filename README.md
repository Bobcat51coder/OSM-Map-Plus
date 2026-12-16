# OSM Map Plus — Piwigo plugin

*[Version française](README.fr.md)*

Shows an interactive map of all your geotagged (GPS) photos on your Piwigo gallery, with several basemaps, a 3D terrain view, and geotagging tools in the administration.

License: [GNU GPL-2.0](LICENSE) — works with all themes.

## Features

**GPX itineraries** — see the [itinerary guide](ITINERARIES_GUIDE.md)
- Separate GPX map page (upload in administration), track, waypoints, direction arrows, nearby photos listed in route order
- "GPX track" menu on the general map; administrators can draw a route and save it as GPX
- Private album created from the photos along a track, whose map shows the track and the photos of each thumbnail page

**Gallery map**
- Automatic marker clustering, suited to large galleries (tens of thousands of photos)
- **"Basemap"** menu: Carto Voyager, OpenStreetMap, **OpenStreetMap France**, **OpenFreeMap**, Satellite (Esri), **Satellite + labels**, Topographic (the visitor's choice is remembered in their browser)
- **"3D"** button: opens a terrain view in a new tab (tilt, adjustable relief exaggeration, optional **globe** mode) with grouped photos, the chosen basemap and the current album filter. The 3D button is also available on the mini-map of photo pages, on the map of the photo edit tab and on the batch manager maps (the photo concerned is highlighted)
- Side margins around the map, and mouse-wheel zoom enabled only after a click in the map, so you can scroll the page without moving the map
- **"Thumbnails"** button: photo groups (and single photos) are displayed as thumbnails with their photo count, like Apple Photos (choice remembered in the browser)
- **"▶ Slideshow"** button in the list panel: opens a full-screen slideshow in a new tab of the photos in the visible area (and the filtered album), oldest first by default (order selectable: oldest first, newest first, random), with autoplay, keyboard arrows and a location mini-map (500 photos maximum)
- Side list panel synchronized with the visible area (follows zoom and panning; links open in a new tab)
- Album filter and place search (geocoder)
- Admin-only **"Favorite places"** menu next to the album choice: recenters the map on a saved place
- Creation of a Piwigo album from the photos visible on the map (administrators only; other users only see the lists)
- "OSM Map Plus" page: full-screen map of all photos (logged-in users)
- "Location" mini-map on photo pages (basemap menu, configurable basemap and height)
- Access control: map reserved to logged-in users, or open to the public (public albums only)

**Geotagging (administration)**
- Batch manager, single mode: map, place search, Copy / Paste coordinates buttons, favorite places menu
- "OSM Map Plus" tab on the photo edit page: map, search, favorite places, saving or clearing the GPS position
- Same basemaps as the gallery ("Basemap" menu on every map)
- GPS / EXIF tools: see below

## What OSM Map Plus adds compared to piwigo-openstreetmap

OSM Map Plus works on its own or next to `piwigo-openstreetmap` (see "Hide if native OSM is active" and "Map position"). Comparison based on the [piwigo-openstreetmap PEM page](https://piwigo.org/ext/extension_view.php?eid=701) (revision 16.b, still the latest on 6 December 2026) and side-by-side tests. GPX support in piwigo-openstreetmap is only noted as listed on its page; the details were not tested.

| | piwigo-openstreetmap | OSM Map Plus |
|---|---|---|
| Gallery map | World map (menu, albums) | Map with **AJAX clustering** (tens of thousands of photos), album filter, geocoder, synchronized list panel |
| "Thumbnails" mode | — | **Yes**: groups and single photos as thumbnails with their count |
| Slideshow of the visible area | — | **Yes**, full screen, with mini-map |
| Create an album from the map | — | **Yes** (administrators) |
| Basemaps | Mapnik, OSM, custom tile servers | Carto Voyager, OSM, **OSM France**, **OpenFreeMap (vector)**, Satellite, **Satellite + labels**, Topographic; choice remembered per visitor |
| 3D relief view | — | **Yes** ("3D" button on every map) |
| Map position | Fixed | **Top / bottom / hidden**, general setting **and per album** ("Per-album display" tab or album Properties page) |
| Photo page mini-map | Right panel | "Information" panel with the **photo thumbnail** as marker, basemap menu, 3D button |
| Batch geotagging | "OSM GeoTag" action (small map) | **"OSM Map Plus"** action: large map, **place search**, favorite places, Copy/Paste, basemaps, "clear GPS" option |
| Single-photo geotagging | Map + search | Map + search + **favorite places** + Copy/Paste + one-click "Favorite place" |
| Favorite places | List of saved places | **Management page** (add, edit, map, hierarchy), **JSON export/import**, automatic backup, **import from piwigo-openstreetmap** |
| GPX files | Supported (according to its extension page) | **Dedicated GPX map** (admin upload, track, routes, waypoints, start/end, distance and ascent, **direction arrows**), also overlaid on the general map |
| Photos along a track | — | **Yes**: geolocated photos within 50 m to 50 km of the track, **listed in route order** |
| Drawing a route | — | **Yes** (administrators): draw on the map (straight lines, on foot, by bike or by car following roads) and save it as GPX |
| Album from a track | — | **Yes** (administrators): private album built from the nearby photos, **whose map shows the track** and is centred on the photos of each thumbnail page |
| Position checks | — | **Database vs file GPS EXIF comparison**, "GPS / EXIF differences" audit page, "Photos without GPS" page |
| Piwigo 16 | Yes | Yes (album Properties page adapted) |
| Piwigo 17 (beta1) and Macadamia theme | — | Yes (map shown even though the theme does not print `footer_elements`) |

**Where piwigo-openstreetmap is still ahead:** pin and popup settings, custom tile servers and translations in 31 languages (OSM Map Plus's interface is in French; English is only partial for now).

## Requirements

- Piwigo 13 or later, PHP 7.4 or later
- A browser with **WebGL** for the OpenFreeMap and Satellite + labels basemaps and the 3D view (other basemaps work without it)
- Internet access from visitors' browsers to the map services listed below
- The PHP `exif` extension for the GPS / EXIF comparison tools (optional)
- A free **CartoDB** API key only if you use the Carto Voyager basemap (see Configuration)

## Installation

1. Install from Administration → Plugins → Add a new plugin (search "OSM Map Plus"), or unzip the archive into `plugins/osm_map/`
2. Activate the plugin in Administration → Plugins
3. Configure it from Administration → Plugins → OSM Map Plus ("Settings" button)

To update: replace the `plugins/osm_map/` folder (or use Piwigo's update), then clear the browser cache (Ctrl/Cmd + Shift + R).

## Configuration

| Option | Default | Description |
|---|---|---|
| Public display | No | Map visible to non-logged-in visitors (photos of public albums only) |
| Map height | 500 px | Between 200 and 1200 px |
| Gallery map — outer margins | auto | Empty space around the gallery map (top / right / bottom / left, 0 to 300 px; empty = automatic) |
| Gallery map — frame thickness | 1 px top/bottom, 14 px sides | Width of the bands around the map (per side, 0 to 100 px) |
| Gallery map — frame look | Flat | Flat, raised or inset (bevel computed from the frame colour) |
| Gallery map — shadow | Automatic | Automatic, none, soft, medium or strong |
| Gallery map — frame colour | #dddddd | Colour of the bands around the map (colour picker, or "Default") |
| World map height | 600 px | Height of the "OSM Map Plus" page (300 to 2000 px) |
| Max number of photos | 5000 | Indicative limit for the gallery map (0 = unlimited) |
| Initial zoom | 5 | 1 = whole world, 18 = street level; the map then recenters on the photos |
| Hide if native OSM is active | No | Hides our map if the `piwigo-openstreetmap` plugin is active, to avoid two maps |
| CartoDB API key | empty | Required for the Carto Voyager basemap (see below) |
| Basemap — Gallery | Carto Voyager | Basemap shown when the gallery map opens |
| Basemap — Photo page | Carto Voyager | Basemap of the "Location" mini-map on photo pages |
| Map height — Photo page | 220 px | Height of the mini-map (150 to 800 px) |
| Basemap — Batch manager | Carto Voyager | Basemap shown when the single-mode maps open |
| Map height — Batch manager | 280 px | Height of each single-mode map (150 to 800 px) |
| Basemap — Photo edit | Carto Voyager | Basemap of the "OSM Map Plus" tab of the photo edit page |
| Map height — Photo edit | 400 px | Height of the edit tab map (200 to 1000 px) |

All basemap lists are identical. Visitors and administrators can change basemap with the "Basemap" menu; their choice remains valid as long as the default basemap is not changed in the settings.

### CartoDB API key

Since 2026-08-26, Carto Voyager tiles require a free key: <https://carto.com/basemaps/apikey/>. Paste it in the plugin settings. Other basemaps do not need one. If the **Geo Album** plugin is installed, the key entered in either plugin is used by the other.

### Notes

- In the batch manager, vector basemaps (OpenFreeMap, Satellite + labels) are only offered when the page shows 8 photos or fewer: each such map uses a WebGL context and browsers limit their number.
- If the selected basemap does not respond (for example, missing Carto key), the geotagging maps and the photo-page mini-map automatically fall back to OpenStreetMap.
- Compatibility: the plugin reuses the Leaflet already present on the page (for example the one from `piwigo-openstreetmap`) instead of loading a second one.

### How GPS coordinates are saved

OSM Map Plus saves coordinates **only in the Piwigo database** (`latitude` and `longitude` columns). It does not write to file metadata (EXIF, XMP, IPTC).

- Photo edit tab: saved directly in the database by OSM Map Plus.
- Batch manager: OSM Map Plus shows the map and fills the `osmlat-ID` and `osmlon-ID` fields; saving is handled by the `piwigo-openstreetmap` handler (same field names). Keep that plugin active for batch saving.
- To write coordinates into JPEG files, use a dedicated plugin such as `geo_tag_editor` (one photo at a time).
- Note: a metadata synchronization from the files may overwrite coordinates saved only in the database. The tools below help to spot such differences.

## GPS / EXIF tools (administration)

Buttons at the top of the plugin settings page (under the statistics). Reading the GPS of the files (JPEG/TIFF) is read-only and requires the PHP `exif` extension.

- **Database / file comparison**: on the photo edit tab, a banner compares the database position with the file's EXIF GPS (distance in m or km), with a second "file" map and a "Use the file position" button. In the batch manager, an orange banner flags the photos concerned.
- **GPS / EXIF differences** (gallery audit): scans all JPEG/TIFF files in batches (distance threshold of your choice) and lists the differences with thumbnails, pagination (24 to 200 rows) and sorting (scan order, shooting date, distance, name). You can apply the file position to the database, row by row or in bulk, or validate the difference.
- **Validated differences**: "Validate" keeps the database position and stops flagging it, as long as neither the database nor the file changes. Table `osm_map_exif_ok`, automatic backup in `_data/osm_map_validated.json` (kept on uninstall, reloaded on reinstall), JSON export/import.
- **Photos without GPS**: paginated list (24 to 200 per page) of photos without a database position, with album filter and date sorting; clicking a thumbnail opens the position editor in a new tab. A marker flags photos whose file already contains a GPS position.
- **Favorite places**: flat list (add, rename, fix, delete), a map with address search to create a place, and a general map of all places. "Favorite places" menu in the photo edit tab (with "Save this place"), in the batch manager and, for administrators, next to the album choice on the general map. Table `osm_map_places`, automatic backup in `_data/osm_map_places.json` (reloaded on reinstall), JSON export/import, and import of the places of `piwigo-openstreetmap` if installed (duplicates ignored).

## External services used

Maps load their resources from the visitor's browser:

- [jsDelivr](https://www.jsdelivr.com/) and [unpkg](https://unpkg.com/) — Leaflet libraries (and icons), Leaflet.markercluster, MapLibre GL
- [OpenStreetMap](https://www.openstreetmap.org/), [OpenStreetMap France](https://www.openstreetmap.fr/), [OpenTopoMap](https://opentopomap.org/) — tiles
- [CARTO](https://carto.com/) — Voyager tiles (API key)
- [OpenFreeMap](https://openfreemap.org/) — vector basemap and place names
- [Esri World Imagery](https://www.arcgis.com/) — satellite imagery
- [AWS Terrain Tiles](https://registry.opendata.aws/terrain-tiles/) — 3D view relief
- [Nominatim](https://nominatim.org/) — geocoding (place search)
- [routing.openstreetmap.de](https://routing.openstreetmap.de/) — road/path following when an administrator draws a route (only the points of the route being drawn are sent)

Please respect each service's terms of use, especially for high-traffic galleries.

## Credits

**Design, specifications and testing**
Bobcat-Fr

**AI-assisted development**
Code generated by [Claude](https://claude.ai) (Anthropic) in an iterative development session — specifications, fixes and validation by Bobcat-Fr.

**Libraries**
- [Leaflet](https://leafletjs.com/) 1.9.4 — interactive map (BSD 2-Clause)
- [Leaflet.markercluster](https://github.com/Leaflet/Leaflet.markercluster) 1.5.3 — clustering (MIT)
- [MapLibre GL JS](https://maplibre.org/) 4.7.1 and [maplibre-gl-leaflet](https://github.com/maplibre/maplibre-gl-leaflet) 0.0.22 — vector basemaps and 3D view (BSD 3-Clause / ISC)
- Map data © [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors (ODbL)

## License

GNU GPL-2.0 or later — see the [LICENSE](LICENSE) file.

## Changelog
- **1.2.0** — (includes the work initially prepared as 1.1.31) New **GPX itineraries**; see the [itinerary guide](ITINERARIES_GUIDE.md). **GPX map**: a separate page (like the general OSM Map Plus map, link in its top bar) that shows the track, routes and waypoints of a GPX file, with start/end markers, distance and ascent, a basemap choice, and an option to show the geolocated photos within a chosen distance of the track. GPX files are uploaded and managed in the new **"GPX maps"** admin tab (stored in `_data/osm_map_gpx/`, protected from direct access). The GPX map also has a **photo list** on the right (in route order) and, for administrators, a **"Create album"** button that builds an album from the nearby photos, optionally linked to the track so that the album's map displays it; the album's photos are in route order (start first) or, as an option, in shooting-date order. Routes drawn with the Itinéraire tool keep **stages (each point with its own radius)**: photos can be selected by stage or, without stages, within a variable distance of the whole route. A **"Par étapes" mode** moves the album map from stage to stage (groups of nearby photos, numbered badges, previous/next buttons) and replaces the thumbnails under the map with those of the stage (remembered for the session). The map of a linked album opens in large size. The general map page gets **Continent** and **Country** selectors (the map zooms to the chosen region), and its height is now a real setting ("Full screen" checkbox or fixed height in pixels, Settings tab). Stages without any photo are kept in the album's stage navigation (with a message). The route-drawing tool has a **No stages** checkbox (plain track: you set a distance on both sides of the track, saved in the GPX and used by default to select photos). The GPX map page offers the same basemaps as the general map (OpenFreeMap, Satellite + names…) and shares the chosen one. **Permissions**: non-administrators only see (map, menu, file download) the tracks linked to an album they are allowed to access. A **stage editor** on the GPX map (administrators, "Étapes" button) shows the perimeter of each stage, lets you adjust its radius, validate it and go to the next stage, then saves the radii into the GPX file; in the album, the stages defined in the track are used by default and the current stage's perimeter is drawn. A **ZIP download of all GPX files** (backup) is available in the admin tab. Tracks show small **direction arrows** (first to last point of the file). On a linked album with several thumbnail pages, the map is **centred on the photos of the current page**, which are shown as points and thumbnails (checkbox to hide them, "This page" / "Whole route" buttons to re-centre); the map is taller by default there, with an "Enlarge" button (about 85 % of the window height, wider than the theme column). Administrators can also **draw a route on the general map** ("Route" button: click to add points, optional road/path following on foot, by bike or by car through the public routing.openstreetmap.de service) and save it as a GPX file, then continue on the GPX map (a **Pause** button lets you move the map before resuming the drawing; distance slider up to 50 km; albums created from the GPX map are **private**). On the general map, a **"GPX track"** menu overlays a track on the photos. **Tracks without stages**: a blue band shows the chosen distance on both sides of the track while drawing; in the album "Par points photos" is pre-ticked, and on the GPX map a **"Points photos"** button (administrators) steps through the photo groups point by point. **Trip log**: each stage can carry a text note (stored in the GPX, `osmme:note`), written by administrators from the album banner ("Carnet de route" button) or from the stage editor, and  shown to visitors under the thumbnails banner and in the stage bubble. A **"Diaporama"** button in the banner plays the displayed stage's photos full screen. A **"Mettre à jour l'album"** button (administrators, GPX map) adds to a linked album the photos that arrived since its creation (nothing is removed); the same button is in the album banner, where the server recomputes the nearby photos itself. Also: Fixes (map no longer displayed or very slow in several situations): an album's map now includes its sub-albums (also an album holding only sub-albums), and the display check counts only public albums for visitors; photo links prefer the right album. Album edit page: the save confirmation is a floating bubble level with the "OSM Map Plus" row (no longer covering the save button), with the number of sub-albums updated. "Per-album display" tab: the table is refreshed when the page opens and when you come back to the tab or the page.
- **1.1.30** — Settings: the per-album map display table moves to its own tab, **"Per-album display"**, between "Settings" and "Favorite places".
- **1.1.29** — Piwigo 17 / **Macadamia** theme: the gallery map was not displayed because the theme's `footer.tpl` does not print `footer_elements`; detected automatically, with a fallback through Piwigo's footer scripts (the map is also placed in Macadamia's photo-page info panel). New settings for the gallery map: outer **margins**, **frame thickness** (per side), **frame colour**, **frame look** (flat, raised, inset) and **shadow** (see Configuration); all empty by default = unchanged look. Settings page: after saving, the form shows the values just saved (it used to show the previous ones); number fields accept any value in pixels (margins and map heights no longer have to be multiples of 4, 10 or 50).
- **1.1.19** — Settings: under a checked "Apply to sub-albums" box, the number of albums inheriting from it is shown.
- **1.1.18** — When a sub-album gets a setting different from its checked parent's, the parent's "Apply to sub-albums" checkbox is unchecked automatically, unless other sub-albums still inherit from it.
- **1.1.16** — Settings: the table updates in place, with no visible page reload. Sub-albums inheriting from a parent get a "Delete setting" checkbox: the album then follows the general setting ("no inheritance" option), and its own checkbox makes it inherit again.
- **1.1.13** — Settings: the per-album table also lists sub-albums inheriting from a parent ("Inherited from « parent » (…)"), and lets you give them their own setting.
- **1.1.12** — Album Properties: a sub-album without its own setting now shows "Inherited from « parent » (…)" instead of "General" when it follows a parent with "sub-albums" checked.
- **1.1.11** — Piwigo 17: the "OSM Map Plus — …" title and version now show in the plugin admin page header (instead of "Piwigo Administration Page").
- **1.1.10** — Album Properties: compact field (title and menu on one line, checkboxes on the next), working on Piwigo 16 and 17 (it was clipped on 17); left-aligned labels, help texts as tooltips (ⓘ).
- **1.1.4** — "Delete setting" checkbox per album (settings and album Properties): the album goes back to the general setting.
- **1.1.3** — The "Apply to sub-albums" checkbox is also on the album "Properties" page.
- **1.1.2** — New: "Apply to sub-albums" checkbox on each row of the per-album map display table (a sub-album with its own setting keeps it).
- **1.1.1** — Fix: links to photos opened from the maps (marker popup, list panel, slideshow, 3D view) now carry an **album context** (the album filtered on the map, otherwise an album the photo belongs to and the visitor can see). The "up" chevron on the photo page now leads to a real album instead of the global flat list (`index.php?/categories/flat/start-N`). New setting "Map display on the home page" (same as general / top / bottom / hidden).
- **1.1.0** — Batch manager (global mode): new **"OSM Map Plus"** action with a wide map, place search, favorite places (with "Set as favorite place", also in unit mode), basemap menu, Copy/Paste and a "clear GPS" option; the chosen position is applied to all selected photos (saved by the plugin itself). Admin pages now share a tab bar: Settings, Favorite places, Photos without GPS, GPS/EXIF differences. Photo page: the small map now sits in the theme's "Information" panel, with the photo thumbnail as marker (falls back to the page footer if the panel is not found). New setting "Gallery map position" (top/bottom); when piwigo-openstreetmap is active, our maps stay at the bottom of the page. Gallery map: "Pas d'affichage" option, and a per-album setting on the album Properties page that overrides the general one. Album Properties: works with Piwigo 16 (AJAX page, saved as soon as the choice changes). Favorite places: more robust import from piwigo-openstreetmap (table <prefix>osm_places detected, count shown on the button). Favorite places page: backup & import block moved to the top. Photo page: fixed the squeezed map with the Modus theme (placed before the info list, with a safeguard moving it under the photo if the panel is too narrow). Settings: new "Map display per album" section listing albums with their own top/bottom/hidden setting (editable in place, with an add selector). Security hardening: strict CSRF tokens, JSON escaped in <script> blocks, escaping of values in the map panels.
- **1.0.8.2** — Fix: photo links and thumbnails (map click, "Thumbnails" mode, EXIF audit) when Piwigo is installed in a sub-folder (`https://site/piwigo/`) — absolute URLs are now returned (thanks to [Charles-69](https://github.com/Charles-69)).
- **1.0.8.1** — Bug correction plugin access for Bootsrap theme discover menu
- **1.0.8** — Photo edit: comparison of the database position with the file's EXIF GPS (JPEG, read-only): warning banner with the distance, second "file" map, "Use the file position" button. Difference alert in the batch manager, "GPS / EXIF differences" audit page and "Photos without GPS" page (paginated) covering the whole gallery, validation of differences, and favorite places (own tables + backup in `_data`). New "Slideshow" button (full-screen slideshow of the photos in the visible area, in a new tab). "Thumbnails" button: photo groups and single photos displayed as thumbnails with their count (like Apple Photos). The list panel now follows zoom and panning, with wider thumbnails (96×72); photo links open in a new tab. 3D view: photos taken at the same spot stay grouped with their count, and a click lists all photos of the group. The "OSM Map Plus" menu entry is also added to the "Explore" dropdown of Bootstrap-based themes. Fixes: the "OSM Map Plus" page loaded an old cached stylesheet; "countEl is not defined" error when zooming on an area without photos.
- **1.0.7** — "Basemap" menu on the gallery map and on the geotagging maps: added OpenStreetMap France, OpenFreeMap and Satellite + labels. "3D" button (terrain view in a new tab). The 3D view has a "Globe" checkbox: the Earth as a zoomable sphere with atmosphere (MapLibre GL JS 5). In the administration, if another plugin forces an old Leaflet (< 1.0), OpenFreeMap is not offered and "Satellite + labels" falls back to the Esri raster version. The settings offer the same basemap list for the gallery and geotagging. Compatibility with `piwigo-openstreetmap` (a single Leaflet instance on the page). Compliance with Piwigo recommendations: `index.php` files, `maintain.class.php` (install, update, clean uninstall of settings), language files loaded, `en_UK` folder. More robust geotagging maps and photo-page mini-map (size recalculation, automatic fallback to OpenStreetMap if the basemap does not respond). Fixed a gallery page freeze when the default basemap was OpenFreeMap or Satellite + labels. Side margins and wheel zoom after click on the maps. Album creation restricted to administrators.
- **1.0.6** — CartoDB API key shared with the Geo Album plugin
- **1.0.5** — "Settings" button in the plugin list
- **1.0.4** — Adaptation to the CARTO API key, minor bug fix
- **1.0.3** — Adaptation to CARTO: API key required for Voyager tiles
- **1.0.2** — Album list fix, multi-criteria search for places and albums, header fixes for publication
- **1.0.1** — Version numbering change for publication
