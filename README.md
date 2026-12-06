# WAYGO - changed files pack

Only the files that changed between your tree at commit `97cee90` and our working branch `waygo-r7`.
Every file sits at the same path it has in the project, and the zip has no wrapper folder, so it lands straight on your project root.

Nothing else is in here: no `node_modules`, no composer `vendor`, no `storage`, no `.env`, no build cache, no editor files.

## How to apply

```bash
# 1. extract over the project root (the zip is flat, so this overwrites the paths it names)
unzip waygo-r7-changes.zip -d /path/to/waygo

# 2. the new tables and columns in this pack need their migrations
php artisan migrate

# 3. the seed data changed (stations, lines, fares, villages, places)
php artisan db:seed

# 4. clear the compiled views and the config cache so the new strings and settings load
php artisan optimize:clear
```

If you edit `public/js/waygo.js`, rebuild the bundle with `bash tools/build-js.sh`; the pages load `public/js/waygo.bundle.js`.
If you edit the CSS sources, rebuild with `php tools/build-css.php`.

## .env

No new keys are required. The pack reads keys already in your `.env.example`:

- `GOOGLE_MAPS_API_KEY` - optional. With a key the map uses Google, without it the bundled vector map draws. Nothing breaks without it.
- `WAYGO_ASSISTANT_BASE_URL`, `WAYGO_ASSISTANT_API_KEY`, `WAYGO_ASSISTANT_MODEL` - optional, for the assistant. Without them it answers from local data only.
- `WAYGO_DEMO_OTP`, `WAYGO_DEMO_DEFAULT`, `WAYGO_SEED_DEMO_ACCOUNTS` - demo switches, as you have them.
- `WAYGO_ADMIN_NAME`, `WAYGO_ADMIN_EMAIL`, `WAYGO_ADMIN_PASSWORD` - used by the seeder when it creates the admin.

This pack does not overwrite your `.env`.

## What changed, by area

- **Intercity booking**: station screen, line and destination turns, seat picker, deposit or pay in full, ticket with a code, boarding point at the station or at a point on the route, and the ticket list that shows where you are waiting.
- **Captain console**: one card per rider on a phone, the «waiting on the route» row, the riders map with the line drawn and fitted, and the station queue with turn gating.
- **Assistant**: tapping a place draws the route, shows the three ride types with the quote fares, and hands off to the booking screen with the destination and the tier filled in; the four starter questions answer, and a kind we hold no place for lists the nearest places we do.
- **English pass**: the booking dashboard, landing, membership, intercity, payments, wallet, support and settings screens, including the strings the page scripts build at runtime.
- **Digits and dates**: one digit system per language, the currency through the translation table, and the receipt date and time split into two fields.
- **Maps**: brand pins, the navy route over a white casing, the tile treatment, the practical strip, and no missing-tile warning while the base still draws.
- **Seed data and commands**: stations, lines, fares, villages and places, plus `php artisan waygo:intercity-demo --trips=80` for demo departures.
- **Build**: `tools/build-js.sh` rebuilds the JS bundle and `php tools/build-css.php` rebuilds the compiled CSS. Icons keep using the local `public/assets/fontawesome` subset already in your project; nothing new to add for them.

## Files in the pack (159)

| file | what changed |
| --- | --- |
| `app/Console/Commands/FillStationCoordinates.php` | Changed file. |
| `app/Console/Commands/ImportGovernorateFares.php` | Changed file. |
| `app/Console/Commands/IntercityDemoOpen.php` | New demo command: opens intercity departures (php artisan waygo:intercity-demo --trips=80). |
| `app/Console/Commands/ShapeRoutes.php` | Changed file. |
| `app/Console/Commands/WaygoDemoReset.php` | Changed file. |
| `app/Http/Controllers/Admin/IntercityAdminController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/AssistantController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/CaptainTripController.php` | Captain console: station queue, turn gating, boarding, riders on the route. |
| `app/Http/Controllers/FeatureController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/HomeController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/IntercityController.php` | Intercity flow: station, trip, seat booking, deposit, pickup point, tickets. |
| `app/Http/Controllers/MembershipController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/NotificationController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/PlaceController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/ProfileController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/RideChatController.php` | Controller changes for the flow named by the file. |
| `app/Http/Controllers/RideController.php` | Controller changes for the flow named by the file. |
| `app/Http/Middleware/SetLocale.php` | Locale middleware for the English interface. |
| `app/Models/AssistantMessage.php` | Model changes for the new booking, pickup and queue fields. |
| `app/Models/IntercityRoute.php` | Model changes for the new booking, pickup and queue fields. |
| `app/Models/PlatformSetting.php` | Model changes for the new booking, pickup and queue fields. |
| `app/Models/Ride.php` | Model changes for the new booking, pickup and queue fields. |
| `app/Models/Station.php` | Model changes for the new booking, pickup and queue fields. |
| `app/Models/StationTurn.php` | Model changes for the new booking, pickup and queue fields. |
| `app/Models/User.php` | Model changes for the new booking, pickup and queue fields. |
| `app/Notifications/RideEvent.php` | Changed file. |
| `app/Services/AssistantService.php` | Assistant answers: the nearest places we hold, per kind, with distance. |
| `app/Services/DemoHistory.php` | Service changes behind the booking, fare or queue flow. |
| `app/Services/DemoWorld.php` | Service changes behind the booking, fare or queue flow. |
| `app/Services/FirstRunSetup.php` | Service changes behind the booking, fare or queue flow. |
| `app/Services/Payments/PaymentService.php` | Service changes behind the booking, fare or queue flow. |
| `app/Services/PlacesService.php` | Service changes behind the booking, fare or queue flow. |
| `app/Services/SeatBookingService.php` | Service changes behind the booking, fare or queue flow. |
| `app/Services/TripService.php` | Service changes behind the booking, fare or queue flow. |
| `app/Support/Dates.php` | Date and time helpers split, so a receipt shows a date and a time in separate fields. |
| `app/Support/Digits.php` | Digits::ar() is locale-aware; money() prints the currency through the translation table. |
| `app/Support/GovernorateFares.php` | Changed file. |
| `app/Support/ServiceArea.php` | Changed file. |
| `app/Support/Translator.php` | Phrase translator behind the English interface. |
| `config/waygo.php` | Config, including the intercity fare table and ride packages. |
| `database/data/fares-2026-03-10.csv` | Seed data file read by the seeders. |
| `database/data/newvalley-geodata.json` | Seed data file read by the seeders. |
| `database/migrations/2026_12_05_093000_balat_is_a_village_station.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_100000_flag_vehicle_mismatched_rides.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_140000_add_geometry_to_intercity_routes.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_140000_real_newvalley_data.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_150000_add_serves_local_unit_to_stations.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_160000_create_station_turns.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_170000_add_fare_source_date.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_171000_seat_price_nullable.php` | New migration: run php artisan migrate. |
| `database/migrations/2026_12_05_180000_create_assistant_messages.php` | New migration: run php artisan migrate. |
| `database/seeders/DatabaseSeeder.php` | Seeder: run php artisan db:seed --class=DatabaseSeeder |
| `database/seeders/DemoAccountsSeeder.php` | Seeder: run php artisan db:seed --class=DemoAccountsSeeder |
| `database/seeders/DemoDataSeeder.php` | Seeder: run php artisan db:seed --class=DemoDataSeeder |
| `database/seeders/DemoIntercitySeeder.php` | Seeder: run php artisan db:seed --class=DemoIntercitySeeder |
| `database/seeders/GovernorateFaresSeeder.php` | Seeder: run php artisan db:seed --class=GovernorateFaresSeeder |
| `database/seeders/NewValleySeeder.php` | Seeder: run php artisan db:seed --class=NewValleySeeder |
| `database/seeders/VillagesBoardSeeder.php` | Seeder: run php artisan db:seed --class=VillagesBoardSeeder |
| `lang/en.json` | Arabic to English dictionary for the English interface (1277 entries). |
| `public/assets/bootstrap/css/bootstrap.rtl.subset.css` | Changed file. |
| `public/assets/bootstrap/css/bootstrap.subset.css` | Changed file. |
| `public/assets/fonts/cairo/cairo-latin-var.woff2` | Changed file. |
| `public/assets/fonts/cairo/cairo.css` | Changed file. |
| `public/css/luxe.css` | Stylesheet. |
| `public/css/waygo.bundle.css` | Stylesheet. |
| `public/css/waygo.css` | Stylesheet. |
| `public/css/wow.css` | Stylesheet. |
| `public/geo/places.json` | Map data file the pages load (zones, roads, localities, places). |
| `public/geo/roads.json` | Map data file the pages load (zones, roads, localities, places). |
| `public/images/CREDITS.md` | Image asset. |
| `public/images/entry-desert-road-640.webp` | Image asset. |
| `public/images/entry-desert-road.webp` | Image asset. |
| `public/js/waygo.bundle.js` | Built bundle the pages load. Rebuild with tools/build-js.sh if you edit waygo.js. |
| `public/js/waygo.js` | Client library source (maps, markers, routes, toasts, i18n). |
| `public/js/wow.js` | Client script. |
| `resources/assistant/knowledge.json` | Changed file. |
| `resources/assistant/lexicon.json` | Changed file. |
| `resources/css/critical-landing.css` | Stylesheet. |
| `resources/fonts/cairo/glyphs.json` | Changed file. |
| `resources/views/admin/dashboard.blade.php` | View. |
| `resources/views/admin/intercity.blade.php` | View. |
| `resources/views/auth/confirm-password.blade.php` | View. |
| `resources/views/auth/entry.blade.php` | View. |
| `resources/views/auth/forgot-password.blade.php` | View. |
| `resources/views/auth/login.blade.php` | View. |
| `resources/views/auth/register.blade.php` | View. |
| `resources/views/auth/reset-password.blade.php` | View. |
| `resources/views/auth/verify-email.blade.php` | View. |
| `resources/views/auth/verify-phone.blade.php` | View. |
| `resources/views/captain/dashboard.blade.php` | Captain screen. |
| `resources/views/captain/trips.blade.php` | Captain screen. |
| `resources/views/captain/vehicle.blade.php` | Captain screen. |
| `resources/views/driver/dashboard.blade.php` | View. |
| `resources/views/errors/404.blade.php` | View. |
| `resources/views/errors/layout.blade.php` | View. |
| `resources/views/guard/index.blade.php` | View. |
| `resources/views/guard/share.blade.php` | View. |
| `resources/views/guard/shared.blade.php` | View. |
| `resources/views/intercity/bookings.blade.php` | Intercity screen. |
| `resources/views/intercity/index.blade.php` | Intercity screen. |
| `resources/views/intercity/pickup.blade.php` | Intercity screen. |
| `resources/views/intercity/station.blade.php` | Intercity screen. |
| `resources/views/intercity/trip.blade.php` | Intercity screen. |
| `resources/views/landing.blade.php` | View. |
| `resources/views/layouts/app.blade.php` | View. |
| `resources/views/membership/card.blade.php` | Membership screen. |
| `resources/views/pages/earnings.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/privacy.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/profile.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/public-profile.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/receipt.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/reports.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/settings.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/share.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/terms.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/pages/wallet.blade.php` | Account, settings, support, wallet or receipt screen. |
| `resources/views/partials/assistant.blade.php` | Shared partial. |
| `resources/views/partials/onboarding-tour.blade.php` | Shared partial. |
| `resources/views/partials/ride-chat.blade.php` | Shared partial. |
| `resources/views/passenger/dashboard.blade.php` | Rider screen. |
| `resources/views/pay/admin.blade.php` | Payment screen. |
| `resources/views/pay/checkout.blade.php` | Payment screen. |
| `resources/views/pay/receipt.blade.php` | Payment screen. |
| `resources/views/rides/create.blade.php` | View. |
| `resources/views/rides/index.blade.php` | View. |
| `routes/auth.php` | Routes. |
| `routes/web.php` | Routes. |
| `tests/Feature/AccountDeletionTest.php` | Test. |
| `tests/Feature/ArabicDigitsTest.php` | Test. |
| `tests/Feature/AssistantHonestyTest.php` | Test. |
| `tests/Feature/AssistantIntercityTest.php` | Test. |
| `tests/Feature/CaptainKindRegistrationTest.php` | Test. |
| `tests/Feature/CaptainQueueTest.php` | Test. |
| `tests/Feature/DemoRidesStayWithDemoAccountsTest.php` | Test. |
| `tests/Feature/HumanDatesTest.php` | Test. |
| `tests/Feature/IntercityBoardingChoiceTest.php` | Test. |
| `tests/Feature/IntercityFixedFareTest.php` | Test. |
| `tests/Feature/IntercityPagesTest.php` | Test. |
| `tests/Feature/LandingReadableByDefaultTest.php` | Test. |
| `tests/Feature/LocalPlacesTest.php` | Test. |
| `tests/Feature/LocalePurityTest.php` | Test. |
| `tests/Feature/MapRouteStabilityTest.php` | Test. |
| `tests/Feature/MembershipPackagesTest.php` | Test. |
| `tests/Feature/NewFeaturesTest.php` | Test. |
| `tests/Feature/NewValleyDataTest.php` | Test. |
| `tests/Feature/PublishedTariffTest.php` | Test. |
| `tests/Feature/SecurityHardeningTest.php` | Test. |
| `tests/Feature/ServiceSeparationTest.php` | Test. |
| `tests/Feature/StationServiceSeparationTest.php` | Test. |
| `tests/Feature/StationTurnsTest.php` | Test. |
| `tests/Feature/SubmitGuardTest.php` | Test. |
| `tests/Feature/ThemeContrastTest.php` | Test. |
| `tests/Feature/TripStateAnglesTest.php` | Test. |
| `tests/Feature/VehicleMatchesRideTypeTest.php` | Test. |
| `tests/Feature/VillageServiceScopeTest.php` | Test. |
| `tools/build-css.php` | Build script (CSS or JS bundle). |
| `tools/build-geo.php` | Build script (CSS or JS bundle). |

## Two migrations on the branch that are deliberately NOT in this pack

Both of these drop tables and columns that our branch no longer uses, because our branch also removes the surfaces that read them. You still have those surfaces, so running them now would break pages you never asked us to touch. They stay on the branch and belong with the surface removals: run them only after you take those surfaces out yourself.

- `database/migrations/2026_12_05_150000_drop_safari_bookings.php` - drops `safari_bookings`.
- `database/migrations/2026_12_05_151000_drop_intercity_fare_negotiation.php` - drops `fare_offers`, and drops `min_fare_egp` and `max_fare_egp` from `intercity_routes` and the negotiation columns from `platform_settings`.

Keeping those tables and columns costs nothing. Nothing in this pack reads or writes them.

## Files this branch removes (94) - also not in the pack

These were deleted on our branch as part of earlier agreed scope changes (the safari tours surface, the landmarks and discover surface, intercity fare bargaining, and the duplicate front-end copy at the repo root).
They are listed so you can decide, but the pack deletes nothing: extracted as is, every one of them stays in your tree.

- `app/Exceptions/FareOfferException.php`
- `app/Http/Controllers/SafariController.php`
- `app/Models/FareOffer.php`
- `app/Models/SafariBooking.php`
- `app/Services/FareNegotiationService.php`
- `config/safari.php`
- `css/luxe.css`
- `css/waygo.css`
- `css/wow.css`
- `database/data/villages.json`
- `database/migrations/2026_11_29_100000_create_safari_bookings.php`
- `database/seeders/IntercitySeeder.php`
- `database/seeders/VillageListSeeder.php`
- `geo/demo-lanes.json`
- `geo/localities.json`
- `geo/roads.json`
- `geo/zones.json`
- `images/demo/captain-1.svg`
- `images/demo/passenger-1.svg`
- `images/vehicles/sedan-offline.svg`
- `images/vehicles/sedan-online.svg`
- `images/vehicles/sedan.svg`
- `images/waygo-logo-dark.svg`
- `images/waygo-logo.svg`
- `img/discover/bagawat.jpg`
- `img/discover/bir-sitta.svg`
- `img/discover/black-desert.jpg`
- `img/discover/hibis.jpg`
- `img/discover/qasr-dakhla.jpg`
- `img/discover/white-desert.jpg`
- `js/waygo.js`
- `js/wow.js`
- `public/css/showcase.css`
- `public/img/discover/badr.jpg`
- `public/img/discover/bagawat-photo.jpg`
- `public/img/discover/bagawat.jpg`
- `public/img/discover/baris.jpg`
- `public/img/discover/bir-sitta.jpg`
- `public/img/discover/bir-sitta.svg`
- `public/img/discover/black-desert.jpg`
- `public/img/discover/black.jpg`
- `public/img/discover/camp.jpg`
- `public/img/discover/crystal.jpg`
- `public/img/discover/dabadib.jpg`
- `public/img/discover/dush.jpg`
- `public/img/discover/ghueita.jpg`
- `public/img/discover/gilf.jpg`
- `public/img/discover/hagar.jpg`
- `public/img/discover/hibis.jpg`
- `public/img/discover/q14201163.jpg`
- `public/img/discover/q14202004.jpg`
- `public/img/discover/q14203933.jpg`
- `public/img/discover/q14204702.jpg`
- `public/img/discover/q14207594.jpg`
- `public/img/discover/q14209288.jpg`
- `public/img/discover/q14214712.jpg`
- `public/img/discover/q14216793.jpg`
- `public/img/discover/q14218427.jpg`
- `public/img/discover/q14218433.jpg`
- `public/img/discover/q14218435.jpg`
- `public/img/discover/q14218438.jpg`
- `public/img/discover/q14218440.jpg`
- `public/img/discover/q14218441.jpg`
- `public/img/discover/q14218523.jpg`
- `public/img/discover/q14223466.jpg`
- `public/img/discover/q14223467.jpg`
- `public/img/discover/q14223474.jpg`
- `public/img/discover/q14223965.jpg`
- `public/img/discover/q14223989.jpg`
- `public/img/discover/q14223996.jpg`
- `public/img/discover/q14299657.jpg`
- `public/img/discover/q14300118.jpg`
- `public/img/discover/q15435341.jpg`
- `public/img/discover/q3814386.jpg`
- `public/img/discover/q405869.jpg`
- `public/img/discover/q4843875.jpg`
- `public/img/discover/q57395129.jpg`
- `public/img/discover/q57418063.jpg`
- `public/img/discover/q61087585.jpg`
- `public/img/discover/q647757.jpg`
- `public/img/discover/q91643457.jpg`
- `public/img/discover/qasr-dakhla.jpg`
- `public/img/discover/qasr.jpg`
- `public/img/discover/sandsea.jpg`
- `public/img/discover/white-desert.jpg`
- `public/img/discover/white.jpg`
- `public/js/showcase.js`
- `resources/assistant/discover.json`
- `resources/assistant/landmarks.json`
- `resources/views/landmarks/index.blade.php`
- `resources/views/partials/discover.blade.php`
- `resources/views/safari/index.blade.php`
- `tests/Feature/FareNegotiationTest.php`
- `tests/Feature/VillageListTest.php`

## Deliberately not in this pack

- No PDFs, and no build output other than the JS bundle and the compiled CSS the pages actually load.
- The captain home screen (`resources/views/driver/dashboard.blade.php`) is left exactly as you have it. Its English pass is not done, and the one file that touched it was reverted rather than handed over untested.
- Points of interest are not pre-seeded from an OpenStreetMap extract: the licence for bulk pre-seeding is not confirmed in writing, so nothing was downloaded.
- Street-level map tiles are not pre-seeded for the same reason. The app draws the tiles it ships and makes no external requests.
- The shared-microbus guard routes are still unfinished, per the standing instruction, and nothing links to them.
- Station notes and city names have no English column, so the English interface shows those two as data in Arabic.
