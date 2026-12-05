# Run WAYGO on a LAN (phone testing, no internet needed)

The app must open fast on a phone in the same Wi-Fi. This is the short path.

## Windows with XAMPP (the documented path)

1. Put the folder under `C:\xampp\htdocs\waygo`.
2. Start Apache and MySQL from the XAMPP control panel.
3. Double-click `tools\lan-run.bat`. It prints the address to type on the phone,
   for example `http://192.168.1.7/waygo/public`.
4. Open that address on the phone, on the same Wi-Fi.
5. If the phone cannot open it, allow Apache through the Windows firewall for
   private networks (Windows asks the first time).

## Windows without XAMPP (PHP built in server)

`tools\lan-run-php.bat` starts `php artisan serve --host=0.0.0.0 --port=8000`
and prints `http://<your-ip>:8000`. Keep the window open; closing it stops the server.

## macOS / Linux

```bash
bash tools/lan-run.sh
```

## Why this is fast

- No CDN and no external font on the first paint: the CSS, the icons and the
  Arabic font files ship inside `public/`. A phone with no internet still renders
  the full UI, only the map tiles need a connection.
- The CSS is served as one file, and the map loads after the page text.
- Measured numbers are in `docs/PERFORMANCE.md`.

## Three-device demo

Use **three separate private windows** (or three browsers), one per role, because
each window keeps its own session:

| Window | Account | Password |
| --- | --- | --- |
| Rider | `rider@waygo.test` | `WaygoDemo!2026` |
| City captain | `city@waygo.test` | `WaygoDemo!2026` |
| Admin | `admin@waygo.test` | `WaygoDemo!2026` |

Every account created by `php artisan db:seed` uses the same password,
`WaygoDemo!2026`, set in `database/seeders/DemoAccountsSeeder.php`. Change or
delete these accounts before a real launch.

Intercity demo accounts: `centers@waygo.test` (Dakhla station captain),
`villages@waygo.test` (Kharga villages captain), `rider2@waygo.test` (second rider).
In-city demo fleet: `economy@waygo.test`, `comfort@waygo.test`, `xl@waygo.test`,
`scooter@waygo.test` - one online car per ride type, visible on the rider map.

Do not use one window for two roles: the second login replaces the first session,
and the demo then looks broken when it is only the browser sharing cookies.

## Reset between rehearsals

After a practice run the seats are booked, the offers are answered and the rides
are finished. Put the demo back the way it started without touching accounts or
passwords:

```bash
php artisan waygo:demo-reset --force
```

It clears seat bookings, price offers, ride chat messages and rides, then reseeds
the demo trips. `--keep-trips` leaves finished rides in place. Accounts and
passwords are untouched, so the table above stays valid.
