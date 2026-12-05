# Third-party material used in WAYGO round 4

- Bell icon and ring animation (public/js/motion.js, public/css/motion.css, navbar bell in layouts/app.blade.php): adapted from the "Bell Toggle" example in UI Moments (https://github.com/guanmo-ai/ui-moments), MIT License, Copyright 2026 guanmo-ai. The MIT notice below applies to that adapted portion.
- Copy-link button icon morph (guard share button, public/css/motion.css): adapted from the "Copy Button" example in UI Moments, same MIT License and copyright.
- Rocker Switch (theme toggle), Ink Switch (language switch), Paper Plane (chat send button) and Strength Meter with show-password eye (registration): adapted from UI Moments (MIT, same copyright). Files: public/css/nav.css, public/js/nav.js, layouts/app.blade.php, partials/assistant.blade.php.
- Odometer Stepper (safari party size), adapted from UI Moments (MIT, same copyright): public/css/nav.css, public/js/nav.js.
- GSAP 3.15.1 and ScrollTrigger (GreenSock Standard "no charge" license, https://gsap.com/standard-license), public/vendor/gsap. Used in public/js/flow.js: entrance, scroll reveal, count-up, landing parallax, image scroll-zoom, magnetic hover on buttons, page transitions.
- Lenis 1.3.29 (MIT, Studio Freight/Darkroom), public/vendor/lenis. Smooth scroll in public/js/flow.js.
- Chart.js 4.6.2 (MIT), public/vendor/chartjs. Admin reports charts.
- Bootstrap 5.3.9 (MIT), public/vendor/bootstrap. Font Awesome Free 6.5.2 (icons CC BY 4.0, fonts SIL OFL 1.1, code MIT), public/vendor/fa. Cairo font (SIL OFL 1.1, via @fontsource/cairo 5.3.0), public/vendor/fonts. All three are now served locally instead of from a CDN.
- qrcode-generator 2.0.4 (MIT, Kazuhiko Arase), public/vendor/qrcode. QR code on the public family share page.
- PWA manifest, service worker (static-asset cache only) and app icons made from the WAYGO logo: project code.
- Leaflet 1.9.4 (BSD-2-Clause) and MapLibre GL 4.7.1 (BSD-3-Clause) are bundled under public/vendor with their own licenses.
- Wikipedia text is paraphrased (CC BY-SA 4.0); each landmark links its source page.
- Map imagery: Esri World Imagery (Esri terms apply; demo use).

MIT License text for UI Moments:

MIT License

Copyright (c) 2026 guanmo-ai

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
- Fluent UI React 9.75.2 (MIT, Microsoft) with React 18 (MIT): Toast, Dialog and Tooltip, compiled into the static file public/vendor/fluent/wg-fluent.js
- Pebble Rating (ride rating inputs, public/css/nav.css) and Step Track (trip progress steps transition, public/css/nav.css): adapted from UI Moments (MIT, same copyright guanmo-ai).

## Photo credits (Wikimedia Commons)

Photo locations come from Wikidata (CC0).

- معبد هيبس: ASartan, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:Temple_of_Hibis.jpg
- مقابر البجوات: Ktiv, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:Bagawat_2025.jpg
- معبد دير الحجر: Karl Lang, نسب المصور (Attribution), https://commons.wikimedia.org/wiki/File:Deir_el-Hagar_Tempel,_Oase_Dachla,_%C3%84gypten.jpg
- الصحراء البيضاء: Vyacheslav Argenberg, CC BY 4.0, https://commons.wikimedia.org/wiki/File:White_Desert,_Rock_formations_in_desert_landscape,_Egypt.jpg
- قصر الغويطة: Institute for the Study of the Ancient World, CC BY 2.0, https://commons.wikimedia.org/wiki/File:The_Fortress_of_Qasr_el-Ghueita_(I)_(4929872451).jpg
- قصر الدش: Panegyrics of Granovetter, CC BY-SA 2.0, https://commons.wikimedia.org/wiki/File:27435-_Fortified_temple_at_Qasr_ad-Dush,_ancient_Kysis.jpg
- القصر: VascoPlanet, CC BY 2.0, https://commons.wikimedia.org/wiki/File:Al-Qasr_city_(Dakhla_Oasis).jpg
- الجبل البلوري: Viktor Lazić, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:Crystal_Mountain,_White_Desert,_Egypt_03.jpg
- أم الدبادب: Institute for the Study of the Ancient World, CC BY 2.0, https://commons.wikimedia.org/wiki/File:Ummm_el-Dabadib,_fortress_(a).jpg
- متحف بدر: Ahmed Yousry Mahfouz, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:Badr_Museum_-_Farafra_oasis-2.jpg
- باريس: Viktor Lazić, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:Baris,_el-Kharga,_Egypt_07.jpg
- الجلف الكبير: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:GilfKebirSouth.jpg
- قصر أبو منقار: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:AbuMinqarCentralSquare.jpg
- عين بربية: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:AinBirbiya.jpg
- وادي الحمراء: Clemens Schmillen, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:WadiHamra1.jpg
- وادي صورة: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:WadiSuraHumans2.jpg
- قلاع الضبة: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:QilaDabbaMastaba4KentikauPepi.jpg
- بيت العرائس: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:BeitAraisViewToNorth.jpg
- القارة المزوقة: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:DakhlaMuzawwaqaHill.jpg
- قصر البرموني: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:QasrBaramudi1.jpg
- قصر اللبخة: Roland Unger, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:LabakhaLandscape.jpg
- قصر النسيمة: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:QasrNesimaRuins.jpg
- قصر الضباشية: Roland Unger, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:DabashiyaTemple.jpg
- عين الخراب: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:AinKharabSettlement.jpg
- عين التراكوة: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:AinTarakwa.jpg
- أسمنت الخراب (كيليس): Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:IsmantKharab1.jpg
- بئر الجبل: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:DakhlaBirGebelLandscape.jpg
- عين مناور: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:AinManawirSettlement.jpg
- قصر الجب: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:QasrGibbLandscape.jpg
- قصر الزيان: Roland Unger, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:ZaiyanTemple.jpg
- جبل الطير: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:GebelTeirLandscape.jpg
- جبل مياه دجيدف رع: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:MountainDjedefra.jpg
- كهف الرماة: Clemens Schmillen, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:CaveOfArchers.jpg
- كهف السباحين: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:WadiSuraHumans.jpg
- أبو بلاص: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:AbuBallasJars.jpg
- أمحيدة: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:Amheida02Landscape.jpg
- دير المنيرة: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:DeirMuniraCorner.jpg
- وادي الأبيض: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:WadiUbayyidCaveOutside.jpg
- كهف المستكاوي: Clemens Schmillen, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:Bestias11.JPG
- مغارة القنطرة: Clemens Schmillen, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:MagharetElKantara1.jpg
- الناضورة: Roland Unger, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:NaduraTemple.jpg
- متحف آثار الوادي الجديد: Roland Unger, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:KhargaMuseum.jpg
- الجامع الكبير: Roland Unger, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:KhargaGreatMosque.jpg
- السوق القديم: Roland Unger, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:KhargaSuq1.jpg
- الصحراء السوداء (سفاري): Ahmedherz, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:Black_Desert_in_Bahariya_Oasis.jpg
- بحر الرمال العظيم (سفاري): ولاء, Public domain, https://commons.wikimedia.org/wiki/File:Great_Sand_Sea30.jpg
- مخيم الصحراء البيضاء (سفاري): Explore White Desert, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:Desert_camp_at_sunrise,_White_Desert,_Egypt.jpg
- Leaflet.GridLayer.GoogleMutant 0.14.1 (Beerware, Ivan Sanchez Ortega) in public/vendor/leaflet draws the optional Google Maps basemap inside Leaflet. Google Maps JavaScript API terms apply; the key is read from GOOGLE_MAPS_API_KEY in .env and is never stored in this project's files.
