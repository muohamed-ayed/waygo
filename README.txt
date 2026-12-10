WAYGO - map fallback that heals itself (sits on top of waygo-marker-scale.zip)

Files (same paths):
  public/js/waygo.js
  public/js/waygo.bundle.js
  resources/views/passenger/dashboard.blade.php
  resources/views/layouts/app.blade.php

Apply: unzip over the project folder, then
  php artisan view:clear
and Ctrl+F5.

What changed
1. No more 30-minute lock-out. A Google failure used to pin the fallback for half an hour, so one
   bad moment looked like a permanently non-Google map. Now the page retries in the background after
   30 s, then 90 s, then 4 min, then 10 min. The lock-out is 90 s, and only to keep the page opening
   fast; the retries run anyway.
2. The map hands itself back. When a retry succeeds, the Google layer takes the map over in place,
   with no reload: the rider keeps his pickup, his destination, the quoted fare and the ride type he
   picked. Nothing is re-created and no form field is touched.
3. If Google answers and then refuses to draw (quota or referrer), the tiles that were working come
   back immediately, so a dead key never leaves a blank map.
4. The console stays quiet on our side: we do not log retries. Google's own quota message still
   appears in the browser console, because that one comes from Google.

Checked on the live page: blocked the Google script, the fallback drew, tapped a pickup and a
destination on the map, fare quoted ٣٠.٠٠ ج.م, no page errors. Unblocked the script: the retry fired
about 30 s later, Google loaded, and the pickup, destination and fare were still there. His key is
still out of daily quota tonight, so in that same run Google's auth failure put the working tiles
back automatically instead of leaving a blank map.
