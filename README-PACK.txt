WAYGO - tonight's fixes, all in one pack

Apply once, over the project root:
  unzip over the folder
  php artisan view:clear
  Ctrl+F5

Files (same paths as your project):
  README.md
  app/Http/Controllers/IntercityController.php
  database/seeders/DemoDataSeeder.php
  public/css/waygo.css
  public/css/waygo.bundle.css
  public/images/hero-map-poster.webp
  public/js/waygo.js
  public/js/waygo.bundle.js
  resources/css/critical-landing.css
  resources/views/admin/dashboard.blade.php
  resources/views/intercity/index.blade.php
  resources/views/landing.blade.php
  resources/views/layouts/app.blade.php
  resources/views/partials/assistant.blade.php
  resources/views/passenger/dashboard.blade.php

What is inside
1. Map: Google is the basemap on /rides when the key answers, the loading overlay no longer sticks, and a
   key that cannot draw (quota, referrer) opens the page on the working fallback map instead of a blank
   canvas. The map hands itself back to Google when the key recovers, keeping the trip as it is.
2. Markers: 3D car, scooter with rider and rider figure, inline SVG, no image files, no CDN. Size follows
   the ground (car 4.5 m, scooter 1.8 m, your position 1.8 m), recomputed on every zoom: 8 px at zoom 12,
   13 px at 15, 19 px at 18, capped at 44 px, tap area 34 px on a phone and 44 px on desktop.
3. Locate me: only on a tap. Granted shows your position, denied says so and falls back to El Kharga.
4. Dragging the map never changes the destination.
5. Fallback map: town names stay readable at every zoom, and label tiles that do not exist on disk stop
   being requested instead of leaving empty boxes.
6. Assistant: «أقرب صيدلية» now answers. The panel asks for a position itself, or reuses the last one,
   instead of waiting for the locate button first.
7. Intercity: «عربيات هتتحرك دلوقتي» lists only the station being shown, and the tab counters count the
   cards on screen.
8. Demo accounts: one password for all of them, WaygoDemo!2026, with the table in README.md. Both seeders
   now write that same password for the shared phone numbers.
9. Landing hero (the phone mockup with the fares): the fare cards hold their text on two lines, the route
   never crosses a card edge, the map has its own room under a solid header, its markers are the same 3D
   vehicle and the same start dot / finish flag as /rides, and the hero map no longer loads Google or any
   other host, so it looks the same on every machine.

9. Captain operations map (the operations screen, /rides as admin): the fallback basemap is drawn by the
   app itself and is now treated on purpose instead of looking half-loaded. Dark slate land with a soft
   relief wash, roads drawn with a dark casing under a sand centre, and the photographs on disk take over
   only from zoom 12, so a single patch of imagery no longer floats on the empty land. The route on this
   screen uses the same ink as the ride map (teal line over a soft dark casing, 4 and 8 px) and stays
   under the markers. Captains that land on top of each other fan out in a ring only as wide as the chips
   need, ordered by id so the fan does not jump between polls, with a hairline back to each real position.
   Place names are drawn by the app in one style (cream on a dark pill); the baked label tiles that put
   the same town twice in beige are no longer layered on top.
