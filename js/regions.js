/* OSM Map Plus — sélecteurs « Continent » et « Pays » de la carte générale : la carte se cadre sur la région choisie.
 * Les emprises sont approximatives (rectangles englobants). Format : nom|continent|sud|ouest|nord|est */
(function () {
  'use strict';
  if (!window.OSMMap || !OSMMap.onReady) return;
  var CONT = { EU: ['Europe', 34, -25, 72, 45], AF: ['Afrique', -35, -18, 37.5, 52], AS: ['Asie', -11, 25, 77, 180], NA: ['Amérique du Nord', 14, -168, 72, -52],
    CA: ['Amérique centrale et Caraïbes', 7, -92, 27, -59], SA: ['Amérique du Sud', -56, -82, 13, -34], OC: ['Océanie', -48, 110, 0, 180] };
  var RAW = ('Albanie|EU|39.6|19.3|42.7|21.1;Allemagne|EU|47.3|5.9|55.1|15.0;Andorre|EU|42.4|1.4|42.7|1.8;Autriche|EU|46.4|9.5|49.0|17.2;Belgique|EU|49.5|2.5|51.5|6.4;' +
    'Biélorussie|EU|51.3|23.2|56.2|32.8;Bosnie-Herzégovine|EU|42.6|15.7|45.3|19.6;Bulgarie|EU|41.2|22.4|44.2|28.6;Chypre|EU|34.5|32.2|35.7|34.7;Croatie|EU|42.4|13.5|46.6|19.4;' +
    'Danemark|EU|54.5|8.0|57.8|15.2;Espagne|EU|35.9|-9.4|43.8|4.4;Estonie|EU|57.5|21.8|59.7|28.2;Finlande|EU|59.8|20.5|70.1|31.6;France|EU|41.3|-5.2|51.1|9.6;' +
    'Grèce|EU|34.8|19.4|41.8|28.3;Hongrie|EU|45.7|16.1|48.6|22.9;Irlande|EU|51.4|-10.5|55.4|-6.0;Islande|EU|63.3|-24.6|66.6|-13.5;Italie|EU|36.6|6.6|47.1|18.5;' +
    'Kosovo|EU|41.8|20.0|43.3|21.8;Lettonie|EU|55.7|21.0|58.1|28.2;Liechtenstein|EU|47.0|9.5|47.3|9.7;Lituanie|EU|53.9|20.9|56.5|26.8;Luxembourg|EU|49.4|5.7|50.2|6.5;' +
    'Macédoine du Nord|EU|40.8|20.4|42.4|23.0;Malte|EU|35.8|14.2|36.1|14.6;Moldavie|EU|45.5|26.6|48.5|30.2;Monaco|EU|43.72|7.40|43.76|7.44;Monténégro|EU|41.8|18.4|43.6|20.4;' +
    'Norvège|EU|57.9|4.5|71.2|31.1;Pays-Bas|EU|50.7|3.3|53.6|7.3;Pologne|EU|49.0|14.1|54.9|24.2;Portugal|EU|36.9|-9.6|42.2|-6.2;République tchèque|EU|48.5|12.1|51.1|18.9;' +
    'Roumanie|EU|43.6|20.2|48.3|29.7;Royaume-Uni|EU|49.9|-8.7|60.9|1.8;Russie|EU|41.2|19.6|77.7|180;Saint-Marin|EU|43.9|12.4|44.0|12.5;Serbie|EU|42.2|18.8|46.2|23.0;' +
    'Slovaquie|EU|47.7|16.8|49.6|22.6;Slovénie|EU|45.4|13.4|46.9|16.6;Suède|EU|55.3|11.0|69.1|24.2;Suisse|EU|45.8|5.9|47.8|10.5;Ukraine|EU|44.4|22.1|52.4|40.2;Vatican|EU|41.9|12.44|41.91|12.46;' +
    'Afrique du Sud|AF|-34.9|16.4|-22.1|32.9;Algérie|AF|19.0|-8.7|37.1|12.0;Angola|AF|-18.1|11.7|-4.4|24.1;Bénin|AF|6.2|0.8|12.4|3.9;Botswana|AF|-26.9|20.0|-17.8|29.4;' +
    'Burkina Faso|AF|9.4|-5.5|15.1|2.4;Burundi|AF|-4.5|29.0|-2.3|30.9;Cameroun|AF|1.7|8.5|13.1|16.2;Cap-Vert|AF|14.8|-25.4|17.2|-22.6;Comores|AF|-12.5|43.2|-11.3|44.6;' +
    'Congo|AF|-5.1|11.1|3.7|18.7;Côte d’Ivoire|AF|4.3|-8.6|10.7|-2.5;Djibouti|AF|10.9|41.7|12.7|43.4;Égypte|AF|21.7|24.7|31.7|36.9;Érythrée|AF|12.4|36.4|18.0|43.1;' +
    'Eswatini|AF|-27.3|30.8|-25.7|32.1;Éthiopie|AF|3.4|33.0|14.9|48.0;Gabon|AF|-3.98|8.7|2.3|14.5;Gambie|AF|13.0|-16.9|13.9|-13.8;Ghana|AF|4.7|-3.3|11.2|1.2;' +
    'Guinée|AF|7.2|-15.1|12.7|-7.6;Guinée équatoriale|AF|-1.5|5.6|3.8|11.4;Kenya|AF|-4.7|33.9|5.1|41.9;Lesotho|AF|-30.7|27.0|-28.6|29.5;Libéria|AF|4.3|-11.5|8.6|-7.4;' +
    'Libye|AF|19.5|9.4|33.2|25.2;Madagascar|AF|-25.6|43.2|-11.9|50.5;Malawi|AF|-17.1|32.7|-9.4|35.9;Mali|AF|10.1|-12.3|25.0|4.3;Maroc|AF|27.6|-13.2|35.9|-1.0;' +
    'Maurice|AF|-20.6|57.3|-19.9|57.8;Mauritanie|AF|14.7|-17.1|27.3|-4.8;Mozambique|AF|-26.9|30.2|-10.5|40.9;Namibie|AF|-29.0|11.7|-16.9|25.3;Niger|AF|11.7|0.2|23.5|16.0;' +
    'Nigéria|AF|4.3|2.7|13.9|14.7;Ouganda|AF|-1.5|29.6|4.2|35.0;République centrafricaine|AF|2.2|14.4|11.0|27.5;République démocratique du Congo|AF|-13.5|12.2|5.4|31.3;' +
    'Rwanda|AF|-2.9|28.9|-1.0|30.9;Sao Tomé-et-Principe|AF|0.0|6.4|1.7|7.5;Sénégal|AF|12.3|-17.6|16.7|-11.4;Seychelles|AF|-9.8|46.2|-4.2|56.0;Sierra Leone|AF|6.9|-13.4|10.0|-10.3;' +
    'Somalie|AF|-1.7|40.9|12.0|51.4;Soudan|AF|8.7|21.8|22.2|38.6;Soudan du Sud|AF|3.5|24.1|12.2|35.9;Tanzanie|AF|-11.8|29.3|-1.0|40.5;Tchad|AF|7.4|13.5|23.5|24.0;' +
    'Togo|AF|6.1|-0.2|11.1|1.8;Tunisie|AF|30.2|7.5|37.5|11.6;Zambie|AF|-18.1|22.0|-8.2|33.7;Zimbabwe|AF|-22.4|25.2|-15.6|33.1;' +
    'Afghanistan|AS|29.4|60.5|38.5|74.9;Arabie saoudite|AS|16.3|34.5|32.2|55.7;Arménie|AS|38.8|43.4|41.3|46.6;Azerbaïdjan|AS|38.4|44.8|41.9|50.4;Bahreïn|AS|25.8|50.4|26.3|50.8;' +
    'Bangladesh|AS|20.7|88.0|26.6|92.7;Bhoutan|AS|26.7|88.7|28.3|92.1;Birmanie (Myanmar)|AS|9.6|92.2|28.5|101.2;Brunei|AS|4.0|114.1|5.1|115.4;Cambodge|AS|10.4|102.3|14.7|107.6;' +
    'Chine|AS|18.2|73.5|53.6|134.8;Corée du Nord|AS|37.7|124.2|43.0|130.7;Corée du Sud|AS|33.1|125.9|38.6|129.6;Émirats arabes unis|AS|22.6|51.5|26.1|56.4;Géorgie|AS|41.0|40.0|43.6|46.7;' +
    'Hong Kong|AS|22.15|113.8|22.6|114.5;Inde|AS|6.7|68.1|35.7|97.4;Indonésie|AS|-11.0|95.0|6.1|141.0;Irak|AS|29.1|38.8|37.4|48.6;Iran|AS|25.1|44.0|39.8|63.3;' +
    'Israël|AS|29.5|34.2|33.4|35.9;Japon|AS|24.0|122.9|45.6|145.8;Jordanie|AS|29.2|34.9|33.4|39.3;Kazakhstan|AS|40.6|46.5|55.4|87.4;Kirghizistan|AS|39.2|69.3|43.3|80.3;' +
    'Koweït|AS|28.5|46.5|30.1|48.5;Laos|AS|13.9|100.1|22.5|107.7;Liban|AS|33.05|35.1|34.7|36.6;Macao|AS|22.1|113.5|22.22|113.6;Malaisie|AS|0.8|99.6|7.4|119.3;' +
    'Maldives|AS|-0.7|72.6|7.1|73.8;Mongolie|AS|41.6|87.7|52.2|119.9;Népal|AS|26.3|80.1|30.5|88.2;Oman|AS|16.6|52.0|26.4|59.9;Ouzbékistan|AS|37.2|56.0|45.6|73.2;' +
    'Pakistan|AS|23.7|60.9|37.1|77.8;Palestine|AS|31.2|34.2|32.6|35.6;Philippines|AS|4.6|116.9|21.2|126.6;Qatar|AS|24.5|50.7|26.2|51.7;Singapour|AS|1.2|103.6|1.5|104.1;' +
    'Sri Lanka|AS|5.9|79.6|9.9|81.9;Syrie|AS|32.3|35.7|37.3|42.4;Tadjikistan|AS|36.7|67.4|41.1|75.2;Taïwan|AS|21.9|120.0|25.3|122.0;Thaïlande|AS|5.6|97.3|20.5|105.6;' +
    'Timor oriental|AS|-9.5|124.0|-8.1|127.3;Turkménistan|AS|35.1|52.4|42.8|66.7;Turquie|AS|35.8|26.0|42.1|44.8;Viêt Nam|AS|8.4|102.1|23.4|109.5;Yémen|AS|12.1|42.5|19.0|54.5;' +
    'Antigua-et-Barbuda|CA|16.9|-62.4|17.8|-61.6;Bahamas|CA|20.9|-79.5|27.3|-72.7;Barbade|CA|13.0|-59.7|13.35|-59.4;Belize|CA|15.9|-89.3|18.5|-87.5;Costa Rica|CA|8.0|-85.95|11.2|-82.5;' +
    'Cuba|CA|19.8|-85.0|23.3|-74.1;Dominique|CA|15.2|-61.5|15.65|-61.2;El Salvador|CA|13.15|-90.1|14.45|-87.7;Grenade|CA|11.98|-61.8|12.54|-61.4;Guadeloupe|CA|15.8|-61.9|16.55|-61.0;' +
    'Guatemala|CA|13.7|-92.3|17.8|-88.2;Haïti|CA|18.0|-74.5|20.1|-71.6;Honduras|CA|12.98|-89.4|16.5|-83.1;Jamaïque|CA|17.7|-78.4|18.5|-76.2;Martinique|CA|14.4|-61.25|14.9|-60.8;' +
    'Nicaragua|CA|10.7|-87.7|15.0|-83.1;Panama|CA|7.2|-83.1|9.7|-77.2;Porto Rico|CA|17.9|-67.3|18.5|-65.2;République dominicaine|CA|17.5|-72.0|19.95|-68.3;Sainte-Lucie|CA|13.7|-61.1|14.1|-60.9;' +
    'Saint-Christophe-et-Niévès|CA|17.1|-62.9|17.45|-62.5;Saint-Vincent-et-les-Grenadines|CA|12.5|-61.5|13.4|-61.1;Trinité-et-Tobago|CA|10.0|-61.95|11.4|-60.5;' +
    'Canada|NA|41.7|-141.0|70.0|-52.6;États-Unis (continental)|NA|24.5|-125.0|49.5|-66.9;Alaska|NA|51.2|-179.2|71.5|-129.9;Hawaï|NA|18.9|-160.3|22.3|-154.8;Groenland|NA|59.7|-73.1|83.7|-11.3;Mexique|NA|14.5|-118.5|32.8|-86.7;Bermudes|NA|32.2|-64.9|32.4|-64.6;' +
    'Argentine|SA|-55.1|-73.6|-21.8|-53.6;Bolivie|SA|-22.9|-69.7|-9.7|-57.5;Brésil|SA|-33.8|-74.0|5.3|-34.8;Chili|SA|-56.0|-75.7|-17.5|-66.4;Colombie|SA|-4.3|-79.1|13.4|-66.8;' +
    'Équateur|SA|-5.0|-81.1|1.7|-75.2;Guyana|SA|1.2|-61.4|8.6|-56.5;Guyane française|SA|2.1|-54.6|5.8|-51.6;Paraguay|SA|-27.6|-62.7|-19.3|-54.3;Pérou|SA|-18.4|-81.4|-0.04|-68.7;' +
    'Suriname|SA|1.8|-58.1|6.0|-53.9;Uruguay|SA|-35.0|-58.5|-30.1|-53.1;Venezuela|SA|0.6|-73.4|12.2|-59.8;' +
    'Australie|OC|-43.7|113.2|-10.6|153.7;Fidji|OC|-19.2|177.0|-16.1|180;Kiribati|OC|-4.7|-174|4.7|-150;Nouvelle-Calédonie|OC|-22.7|163.5|-19.5|168.2;Nouvelle-Zélande|OC|-47.4|166.3|-34.3|178.6;' +
    'Palaos|OC|2.8|131.1|8.1|134.7;Papouasie-Nouvelle-Guinée|OC|-11.7|140.8|-0.9|157.0;Polynésie française|OC|-27.7|-152.9|-7.8|-134.4;Samoa|OC|-14.1|-172.8|-13.4|-171.4;' +
    'Îles Salomon|OC|-12.3|155.4|-6.6|162.4;Tonga|OC|-22.4|-175.4|-15.5|-173.7;Vanuatu|OC|-20.3|166.5|-13.0|170.3').split(';');
  var COUNTRIES = RAW.map(function (s) { var p = s.split('|'); return { n: p[0], c: p[1], b: [[+p[2], +p[3]], [+p[4], +p[5]]] }; })
    .sort(function (a, b) { return a.n.localeCompare(b.n, 'fr'); });

  OSMMap.onReady(function (map) {
    var bar = document.getElementById('osmw-topbar'); if (!bar) return;
    var wrap = document.createElement('span'); wrap.id = 'osmw-regions'; wrap.style.cssText = 'display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap;';
    var sc = document.createElement('select'), sp = document.createElement('select');
    sc.id = 'osmw-continent'; sp.id = 'osmw-country'; sc.title = 'Aller à un continent'; sp.title = 'Aller à un pays';
    sc.style.cssText = sp.style.cssText = 'padding:5px 6px;border:1px solid #ccc;border-radius:4px;font-size:0.85rem;max-width:200px;';
    var opt = function (s, v, t) { var o = document.createElement('option'); o.value = v; o.textContent = t; s.appendChild(o); };
    opt(sc, '', '🌍 Continent…'); Object.keys(CONT).forEach(function (k) { opt(sc, k, CONT[k][0]); });
    var fill = function (code) {
      sp.innerHTML = ''; opt(sp, '', '🏳️ Pays…');
      COUNTRIES.forEach(function (c, i) { if (!code || c.c === code) opt(sp, String(i), c.n); });
    };
    fill('');
    var fit = function (b) { try { map.flyToBounds(b, { padding: [20, 20], maxZoom: 12, duration: 0.8 }); } catch (e) { map.fitBounds(b, { padding: [20, 20], maxZoom: 12 }); } };
    sc.addEventListener('change', function () {
      fill(sc.value);
      if (sc.value) { var c = CONT[sc.value]; fit([[c[1], c[2]], [c[3], c[4]]]); }
      else { var r = document.getElementById('osm-btn-fit'); if (r) r.click(); }
    });
    sp.addEventListener('change', function () { if (sp.value !== '') fit(COUNTRIES[+sp.value].b); });
    wrap.appendChild(sc); wrap.appendChild(sp);
    var title = bar.querySelector('strong'); bar.insertBefore(wrap, title ? title.nextSibling : null);
  });
})();
