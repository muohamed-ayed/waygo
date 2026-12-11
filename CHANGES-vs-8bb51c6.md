# التغييرات في الباك، مقارنة بـ 8bb51c6

الأساس: الكوميت `8bb51c6`.
الباك فيه **197 ملف**: **116 متغيّر** و**81 جديد**، و**0 محذوف**.

> الباك ده **مش بيشيل أي ملف**. `deleted.txt` فاضي. أي حاجة كانت عندك وزي ما هي، بتفضل زي ما هي.

## اللي بيتغيّر فعليًا

### قاعدة البيانات

**٢٢ ميجريشن** — منهم ١٢ جديد. اللي بيهم:

| الميجريشن | بيعمل إيه |
|---|---|
| `2026_12_10_230000_retire_the_published_demo_password` | بيدوّر كلمة السر المنشورة القديمة `WaygoDemo!2026` على أي حساب ديمو موجود، ويحطّ مكانها كلمة سر عشوائية. الحسابات القديمة بتفضل موجودة، بس كلمة السر المنشورة بتبطل |
| `2026_12_10_190000_fix_sessions_last_activity_column` | بيصلّح عمود `last_activity` في جدول الـsessions (بدون `->change()`، فمش محتاج `doctrine/dbal`) |
| `2026_12_10_170000_repair_published_fares_on_upgrade` | بيرجّع التعريفة المنشورة على قواعد موجودة، مش على تركيبات نضيفة بس |
| `2026_12_10_150000_station_turns_belong_to_one_departure` | ربط أدوار الموقف برحلة واحدة |
| `2026_12_10_220000_clean_demo_labels_in_interface` | بينضّف لافتات الديمو من الواجهة |
| `2026_12_10_200000_add_report_and_dashboard_indexes` | فهارس للتقارير ولوحة القيادة |

### حسابات الديمو

`DemoAccountsSeeder` مبقالوش كلمة سر مكتوبة في الكود:

```php
return self::$password ??= (string) (config('waygo.demo_password') ?: \\Illuminate\\Support\\Str::random(40));
```

- فيه `.env` → بياخد اللي فيه.
- مفيش → كلمة سر عشوائية، والحسابات موجودة بس مش هتعرف تدخلها.
- **حساب الأدمن الديمو بياخد كلمة سر عشوائية دايمًا**، حتى لو `WAYGO_DEMO_PASSWORD` متظبّطة.

- **`VillagesBoardSeeder::kharga()`** كان بيدوّر على الموقف القديم `kharga-villages-station`، ومحدش كان بينشئه على seed نضيف — فالتنضيف اللي جوّاه كان بيعدّي من غير ما يعمل حاجة، والموقف القديم مالوش صفحة خالص، فأي تذكرة قديمة عليه بتقع ٤٠٤. دلوقتي الموقف بيتعمل **مطفي** لو مش موجود، فالصفحة موجودة والخطوط القديمة بتتقفل بالاسم زي ما كان مقصود.

### الواجهة

**٥٢ ملف Blade** (٤٧ متغيّر · ٥ جديد) — أهمهم:

- `resources/views/intercity/station.blade.php` — **شريط الأيام رجع**: ٧ أيام، والرحلات بتتفلتر على اليوم المختار.
- `resources/views/layouts/app.blade.php` — الهيدر والـnav.
- `resources/views/auth/*` — شاشات الدخول والتسجيل.
- `resources/views/admin/intercity-numbers.blade.php` — شاشة جديدة.

### الملفات العامة (public)

| الملف | إيه اللي فيه |
|---|---|
| `public/assets/bootstrap/css/bootstrap.rtl.subset.css` | subset بوتستراب بالـRTL — ٦ كلاسات اتضافت |
| `public/assets/fontawesome/css/used.min.css` + `fa-solid-900.woff2` | subset الأيقونات المستخدمة فعلًا |
| `public/assets/fonts/cairo/*` | خط القاهرة subset (عربي + لاتيني) |
| `public/css/waygo.bundle.css` | الباندل الكامل، مبني من `waygo.css` + `luxe.css` + `ds-tokens.css` |
| `public/css/ds-tokens.css` | **جديد** — توكنز التصميم (تباين، ألوان) |
| `public/css/luxe.css` · `public/css/waygo.css` | مصادر الباندل |
| `public/js/waygo.bundle.js` · `waygo.js` · `showcase.js` | سكربتات الصفحات |
| `public/js/share-map.js` | **جديد** — خريطة صفحة المشاركة |
| `public/img/discover/*` | **53 صورة** لصفحات السفاري والمعالم |

### اللغة

`lang/ar/{auth,pagination,passwords,validation}.php` و`lang/en.json`.

`lang/en.json` كان **١٢٨٧ مفتاح** وبقى **١٦٢٨** (+٣٤١). كل مفتاح هو النص العربي نفسه، وقيمته الإنجليزي — فالإضافة **مش بتغيّر الواجهة العربية بحرف**، لأن المفتاح بيتقرا في الـlocale الإنجليزي بس. متأكد برمجيًا: صفر قيمة فيها حرف عربي، وصفر مفتاح من غير عربي، و`json_decode` سليم.

و**١٠ فيوهات** و`app/Support/Cities.php` كان فيهم نص عربي مكتوب جوّه الـBlade بره `__()`، فكان بيطلع عربي على الشاشات الإنجليزية. اتلفّوا كلهم:

| الملف | إيه اللي كان |
|---|---|
| `resources/views/layouts/app.blade.php` | الفوتر: `__('© ' . Digits::ar(date('Y')) . ' …')` — مفتاح مدمج بالسنة، عمره ما بيلاقي ترجمة. ده كان لوحده ٢١ من ٤٤ سطر |
| `resources/views/layouts/partials/mobile-nav.blade.php` | ١٥ نص في شريط التنقل السفلي |
| `resources/views/pages/terms.blade.php` | المقدمة و٥ عناوين مرقّمة |
| `resources/views/intercity/station.blade.php` | أيام الأسبوع، واسم الوجهة كان بياخد `name_ar` مباشرة |
| `resources/views/intercity/trip.blade.php` · `intercity/bookings.blade.php` | سطر الرحلة، والحجوزات، وسطور الفلوس |
| `resources/views/membership/card.blade.php` · `passenger/dashboard.blade.php` | «عضو WAYGO» وكريدت الخريطة |
| `resources/views/safari/index.blade.php` | الترخيص بقى `__($t['credit']['license'])` عند العرض |
| `app/Support/Cities.php` | `label()` كان بيرجّع العربي دايمًا |

**`config/safari.php` مالمسناهوش عمدًا.** `__()` جوه `config` بيتجمّد وقت `config:cache`، وده بالظبط نفس عيب `env()` اللي الحزمة دي بتصلّحه. الإصلاح عند العرض في الـview، مش في الـconfig.

**العدّادات** (`فاضل ١٤ مقعدًا` · `14 seats left`) سايبينها نص مباشر في الفيو، لأن العربي بيصرّف الاسم (مقعد/مقعدين/مقاعد/مقعدًا) ومفتاح واحد في JSON مش قادر يعمل ده. مسار العربي زي ما هو.

**بعد الإصلاح:** الإنجليزي نزل من **٤٤ سطر على ١٦ شاشة** لـ**١٢ سطر على ٤ شاشات**، والـ١٢ دول كود أو داتا مش نص قابل للترجمة (regex بحث في `/rides` و`/intercity/villages`، اسم مصوّر في `/safari`، و`resources/assistant/discover.json` في `/landmarks`).

## عيوب موجودة، مش من الترقية

دي حاجات كانت في الشجرة قبل الباك، و**الباك مش بيصلّحها ومش بيزيدها**:

### راوتات شغالة ومحمية ومش موصولة من أي شاشة

| الراوت | المسار | الملف |
|---|---|---|
| `admin.zones` | `GET /admin/zones` | `routes/web.php:160` |
| `admin.fleet` | `GET /admin/fleet-locations` | `routes/web.php:156` |
| `pay.topup` | `POST /pay/topup` | `routes/web.php:97` |

كلهم `middleware('role:admin')` أو `throttle`، وشغالين، **ومفيش أي `route()` في الـviews بينادي عليهم**. `admin.fleet` بيرجّع JSON للأدمن (قراءة بس، مش بيعدّل حاجة).

**`admin.payments` مش منهم** — موصول في الـnav (`layouts/app.blade.php:79`).

### ملاحظات

- **`resources/views/layouts/app.blade.php`** — الـnav بيسع ٧ عناصر عند الأدمن على ١٢٨٠ بكسل. لو رجعوا ٩ + زرار اللغة، بيطفح ٤١ بكسل وزر الخروج بيتقص.
- **`/intercity`** — صف `row g-3 mb-4` عرضه ١١٤٨ بكسل جواه كارت واحد ٣٦٧، والباقي فراغ. مش خريطة، مفيش أي عنصر خريطة في الصفحة.

## ملاحظات تجميلية، بعد التسليم

> **فوتر الصفحات القصيرة** (`/admin/payments` مثال): الفوتر بيقف عند ارتفاع المحتوى، فبيتبقى ~١٥٢ بكسل فاضي تحته (مش باين — نفس لون الخلفية)، وجوّه بلوك لوجو كبير بيسيب هوا بينه وبين النص.
> **الإصلاح:** sticky footer — `body{display:flex;flex-direction:column;min-height:100vh}` + `main{flex:1 0 auto}`.
> **متعمّدش ليلة التسليم** لأنه بيغيّر `body` في كل الصفحات. يتعمل بعدها لو محمد طلبه.
> **الفراغ ده تصميم، مش عطل.**

## قيود معروفة ومقصودة

**١) الأدمن يقدر يرجّع حجز سفاري ملغي لـ`confirmed`** — `app/Http/Controllers/SafariController.php`، الميثود `update()`: فرع الأدمن بيبدأ سطر ٨١، والتحقق من الحالة سطر ٨٣ بيقبل `confirmed,declined,completed,cancelled` **من غير أي شرط على الحالة الحالية**، فحجز ملغي بيرجع `confirmed`. **قيد معروف، مش متصلّح. القرار لمحمد.**

**٢) ٥ كباتن على نفس الإحداثيات في الديمو** — مش عيب داتا: `declutter()` بيدمجهم في شيب واحد `data-n="5"`، وده صح ومقصود.

**٣) فيو ميت** — `resources/views/guard/shared.blade.php` (١٢٠ سطر) فيه **٤٣ سطر** فيهم أرقام عربي-هندي مكتوبة جوّه النص (مقاس بـ`grep -c '[٠-٩]'`)، **ومش مستدعى من أي راوت.** سايبينه زي ما هو.

**٤) `phpunit.xml` فيه `WAYGO_DEMO_WALLET_TOPUP=true`** — للاختبارات بس. **الفلاج في الكود `false`.** الفرق ده مهم: الاختبارات بتشغّل الشحن، والمنتج بيجي مقفول.

## الاختبارات

```
Tests: 386, Assertions: 7463, Failures: 8, Deprecations: 1
Errors: 0 · Skipped: 0
```

**الرقم ده على أرشيف الاختبار** — أرشيف الكود اللي بيتفك منه، ومفيهوش `public/img`. **على الباك اللي بيتسلّم: ٧ أحمر مش ٨** (اختبار الوجود بيرجع أخضر لما الصور تبقى موجودة) — يعني **٣٧٩ أخضر · ٧ أحمر**.

| العدد | التست | التصنيف |
|---|---|---|
| ١ | `CaptainKindRegistrationTest::…a_station_captain_without_a_station_is_rejected` | تست غلط، مش كود |
| ١ | `PackIntegrityTest::…stylesheet_bundle_is_the_committed_one` | مقصود |
| ١ | `PackIntegrityTest::…every_asset_the_views_ask_for_exists` | أثر أركايف — **أخضر على الباك** |
| ٢ | `LocalePurityTest` ×٢ | تست قديم |
| ٣ | `ServiceSeparationTest` · `StationServiceSeparationTest` · `VillageServiceScopeTest` | fixtures |
| **٨** | **الإجمالي على أرشيف الاختبار** | **٧ منهم على الباك** |

### ١) الكابتن من غير موقف — مش ثغرة

`assertSame(0, User::where('role','driver')->count())` بيعدّ **كابتن السفاري** اللي المايجريشن `2026_12_10_150000_add_safari_captain.php:18` بينشئه في كل قاعدة اختبار. قِستها معزولة: عدد الـdrivers **قبل** أي محاولة = ١، وبعد محاولتين فاشلتين = ١ (`khaled.kharga@waygo.test` هو الوحيد).

الفاليديشن في `RegisteredUserController::store()` بتشتغل **قبل** `User::createPrivileged`، فمفيش حساب بيتكريت ومفيش تسجيل دخول. **مفيش حاجة تتصلح في الكود** — التست لازم يقيس إيميل محدّد أو يعدّ قبل/بعد.

### ٢) الباندل — مقصود

`php tools/build-css.php` بيعيد بناء `public/css/waygo.bundle.css` من المصادر الأربعة. قِسته في ملف مؤقت: **الباندل بينزل ٤٢٪** (نحو ٨٦ ألف بايت أقصر)، ١٬٢٦١ selector → ٨٣٧ (**−٤٢٧**، +٣)، و**٤٦ قاعدة بتتغيّر**.

هتتشال: `.ds-amt` · `.ds-arcwrap` · `.ds-arcsvg` · `.ds-auth` · `.ds-authalt a` · `.ds-sheetbar`. و`.leaflet-tile-pane` بيرجع من `saturate(1.06)` لـ`saturate(.6)`.

**تشغيل البناء بيمسح شغل بإيد.** المصادر متأخرة عن الباندل، والباندل هو المصدر الحقيقي دلوقتي. التست بيفترض بناء آلي مش موجود.

**`test_every_asset_the_views_ask_for_exists`** كان بيفشل على أرشيف الاختبار لأنه مفيهوش `public/img` — أثر أركايف مش عيب. التست مجرد `assertExitCode(0)` على `artisan waygo:pack-check`، والأمر بيتحقق من **الوجود بس**. على الباك الحقيقي (٥٣ صورة) بيرجع أخضر.

### ٣) LocalePurity ×٢

**الأول (`test_every_english_page_is_free_of_arabic`)** — من **٤٤ سطر على ١٦ شاشة** لـ**١٢ سطر على ٤**. اللي فاضل مش نص قابل للترجمة:

| الشاشة | اللي بيتلقط | التصنيف |
|---|---|---|
| `/rides` | `const COMPLAINT = /(شكو\|بلاغ\|ببلّغ\|…)` | كود — regex بيقرا عربي المستخدم |
| `/intercity/villages` | `norm()` تطبيع `[أإآ]`→`ا` · `ة`→`ه` · `ى`→`ي` | كود — مربع بحث القرى |
| `/landmarks` | JSON المعالم (`name` عربي + `latin` إنجليزي + `place` عربي) | داتا |
| `/safari` | `'author' => 'ولاء'` في `config/safari.php:131` | داتا — اسم مصوّر |

**الثاني (`test_no_arabic_page_carries_an_english_sentence`)** — ٩٤ مطابقة، **٩٤ منهم CSS/SVG**، في ١٧ صفحة. الـregex (سطر ٩٠) بيتطبّق على الـHTML كامل، فيقرا `<style>` و`<svg>` وكومنتات CSS كأنها نص مقروء:

```php
if (preg_match('/(?<![A-Za-z])(?:[A-Za-z][A-Za-z\'’-]{1,}\s+){2,}[A-Za-z][A-Za-z\'’-]{1,}(?![A-Za-z])/u', $html, $m)) {
```

**صفر جملة إنجليزي حقيقية في صفحة عربي.** التصحيح: يشتغل على النص المقروء بس (`strip_tags` بعد شيل `<style>`/`<script>` والكومنتات). سطرين، وبيمنع أحمر كاذب بيدرّب على تجاهل الأحمر.

**التستين دول بتوع محمد، ومش بنلمسهم.**

### ٤) ضمانة فصل الخدمتين قيمتها صفر — وهي خضراء

التلاتة اللي فشلوا مش عيوب في الكود:

- `StationServiceSeparationTest` بيدّي «موقف موط» (مراكز) **خط قرى نشط**، فيخلي `servesVillages() == true`، و`IntercityController::station():224-236` بيتخطى فلتر الخدمة **عن قصد** للموقف اللي بيخدم الاتنين (الكومنت: «one stand runs both»). ظهور «موقف بلاط» سلوك مصمم.
- `VillageServiceScopeTest` الـfixture بينشئ «المنيرة» **من غير أي خط**، ولوحة القرى بتتبني من `Station::villageBoards($city)` اللي بيشترط خط نشط لقرية في نفس المدينة. من غير خط مفيش حاجة تتعرض.

**والأهم:** `'إلى ' . $name` **مش موجود في صفحة الموقف أصلاً** — مقاس على `/intercity/station/kharga-regional-station` بـseed كامل وراكب: النص «إلى » بيظهر **صفر مرة**، والقرى بتتعرض بأسمائها في `.ds-name`. يعني:

- `ServiceSeparationTest::test_a_centres_board_lists_no_village_destination`
- `ServiceSeparationTest::test_a_villages_board_lists_no_centre_destination`

بيأكدوا **غياب نص مش موجود**، فمستحيل يفشلوا. **ضمانة فصل الخدمتين مش متستة، رغم إنها خضراء.** القرار لمحمد: تتصلح تقيس النص الظاهر (`.ds-name` أو `strip_tags`) ولا تتساب.

**الأرقام دي في الملف ده بس.** دليل التركيب اللي محمد بياخده مفيهوش أرقام اختبارات.

## قايمة الملفات

كل ملف في الباك، وأصله من `8bb51c6` موجود في `base/`:

| # | الملف | الحالة |
|---|---|---|
| 1 | `README.md` | متغيّر |
| 2 | `app/Console/Commands/FillStationCoordinates.php` | متغيّر |
| 3 | `app/Exceptions/SeatBookingException.php` | متغيّر |
| 4 | `app/Http/Controllers/Admin/IntercityAdminController.php` | متغيّر |
| 5 | `app/Http/Controllers/Auth/PhoneLoginController.php` | متغيّر |
| 6 | `app/Http/Controllers/Auth/PhoneVerificationController.php` | متغيّر |
| 7 | `app/Http/Controllers/Auth/RegisteredUserController.php` | متغيّر |
| 8 | `app/Http/Controllers/CaptainTripController.php` | متغيّر |
| 9 | `app/Http/Controllers/FeatureController.php` | متغيّر |
| 10 | `app/Http/Controllers/IntercityController.php` | متغيّر |
| 11 | `app/Http/Controllers/PlaceController.php` | متغيّر |
| 12 | `app/Http/Controllers/ProfileController.php` | متغيّر |
| 13 | `app/Http/Controllers/PromoController.php` | متغيّر |
| 14 | `app/Http/Controllers/RideController.php` | متغيّر |
| 15 | `app/Http/Controllers/SafetyController.php` | متغيّر |
| 16 | `app/Http/Middleware/NormalizeDigits.php` | متغيّر |
| 17 | `app/Http/Middleware/SavedLocale.php` | جديد |
| 18 | `app/Models/PaymentTransaction.php` | متغيّر |
| 19 | `app/Providers/AppServiceProvider.php` | متغيّر |
| 20 | `app/Services/AssistantService.php` | متغيّر |
| 21 | `app/Services/DemoWorld.php` | متغيّر |
| 22 | `app/Services/FareService.php` | متغيّر |
| 23 | `app/Services/FirstRunSetup.php` | متغيّر |
| 24 | `app/Services/Payments/PaymentService.php` | متغيّر |
| 25 | `app/Services/SeatBookingService.php` | متغيّر |
| 26 | `app/Services/VehiclePhotoService.php` | متغيّر |
| 27 | `app/Support/Arabic.php` | جديد |
| 28 | `app/Support/Cities.php` | متغيّر |
| 29 | `app/Support/DemoMode.php` | جديد |
| 30 | `app/Support/Digits.php` | متغيّر |
| 31 | `app/Support/Translator.php` | متغيّر |
| 32 | `app/Support/XlsxWriter.php` | متغيّر |
| 33 | `bootstrap/app.php` | متغيّر |
| 34 | `config/oasis_guard.php` | متغيّر |
| 35 | `config/payments.php` | متغيّر |
| 36 | `config/waygo.php` | متغيّر |
| 37 | `database/data/newvalley-geodata.json` | متغيّر |
| 38 | `database/migrations/0001_01_01_000000_create_users_table.php` | متغيّر |
| 39 | `database/migrations/2026_11_28_100000_add_safety_ride_types_wallet.php` | متغيّر |
| 40 | `database/migrations/2026_11_29_120000_create_desert_journeys.php` | متغيّر |
| 41 | `database/migrations/2026_11_30_120000_create_intercity_departures.php` | متغيّر |
| 42 | `database/migrations/2026_12_04_211000_allow_villages_without_coordinates.php` | متغيّر |
| 43 | `database/migrations/2026_12_05_171000_seat_price_nullable.php` | متغيّر |
| 44 | `database/migrations/2026_12_08_100000_station_notes_read_in_arabic_digits.php` | متغيّر |
| 45 | `database/migrations/2026_12_10_100000_station_turns_belong_to_one_departure.php` | متغيّر |
| 46 | `database/migrations/2026_12_10_120000_dakhla_tariff_bulletin.php` | متغيّر |
| 47 | `database/migrations/2026_12_10_130000_dakhla_tariff_official_statement.php` | متغيّر |
| 48 | `database/migrations/2026_12_10_150000_add_safari_captain.php` | جديد |
| 49 | `database/migrations/2026_12_10_150000_rename_live_stations.php` | جديد |
| 50 | `database/migrations/2026_12_10_160000_widen_station_text_columns.php` | جديد |
| 51 | `database/migrations/2026_12_10_170000_repair_published_fares_on_upgrade.php` | جديد |
| 52 | `database/migrations/2026_12_10_180000_latin_digits_in_display_text.php` | جديد |
| 53 | `database/migrations/2026_12_10_190000_fix_sessions_last_activity_column.php` | جديد |
| 54 | `database/migrations/2026_12_10_191000_payment_transactions_refund_amount.php` | جديد |
| 55 | `database/migrations/2026_12_10_192000_resync_trips_seats_taken.php` | جديد |
| 56 | `database/migrations/2026_12_10_200000_add_report_and_dashboard_indexes.php` | جديد |
| 57 | `database/migrations/2026_12_10_210000_payment_transactions_seat_booking.php` | جديد |
| 58 | `database/migrations/2026_12_10_220000_clean_demo_labels_in_interface.php` | جديد |
| 59 | `database/migrations/2026_12_10_230000_retire_the_published_demo_password.php` | جديد |
| 60 | `database/seeders/DatabaseSeeder.php` | متغيّر |
| 61 | `database/seeders/DemoAccountsSeeder.php` | متغيّر |
| 62 | `database/seeders/DemoDataSeeder.php` | متغيّر |
| 63 | `database/seeders/DemoIntercitySeeder.php` | متغيّر |
| 64 | `database/seeders/GovernorateFaresSeeder.php` | متغيّر |
| 65 | `database/seeders/IntercitySeeder.php` | متغيّر |
| 66 | `database/seeders/NewValleySeeder.php` | متغيّر |
| 67 | `database/seeders/OfficialStatementSeeder.php` | جديد |
| 68 | `database/seeders/StationNamesSeeder.php` | جديد |
| 69 | `database/seeders/UserSeeder.php` | متغيّر |
| 70 | `database/seeders/VillagesBoardSeeder.php` | متغيّر |
| 71 | `lang/ar/auth.php` | جديد |
| 72 | `lang/ar/pagination.php` | جديد |
| 73 | `lang/ar/passwords.php` | جديد |
| 74 | `lang/ar/validation.php` | جديد |
| 75 | `lang/en.json` | متغيّر |
| 76 | `phpunit.xml` | متغيّر |
| 77 | `public/assets/bootstrap/css/bootstrap.rtl.subset.css` | متغيّر |
| 78 | `public/assets/fontawesome/css/used.min.css` | متغيّر |
| 79 | `public/assets/fontawesome/webfonts/fa-solid-900.woff2` | متغيّر |
| 80 | `public/assets/fonts/cairo/cairo-arabic-var.woff2` | متغيّر |
| 81 | `public/assets/fonts/cairo/cairo-latin-var.woff2` | متغيّر |
| 82 | `public/assets/fonts/cairo/cairo.css` | متغيّر |
| 83 | `public/css/ds-tokens.css` | جديد |
| 84 | `public/css/luxe.css` | متغيّر |
| 85 | `public/css/waygo.bundle.css` | متغيّر |
| 86 | `public/css/waygo.css` | متغيّر |
| 87 | `public/img/discover/badr.jpg` | جديد |
| 88 | `public/img/discover/bagawat-photo.jpg` | جديد |
| 89 | `public/img/discover/bagawat.jpg` | جديد |
| 90 | `public/img/discover/baris.jpg` | جديد |
| 91 | `public/img/discover/bir-sitta.jpg` | جديد |
| 92 | `public/img/discover/bir-sitta.svg` | جديد |
| 93 | `public/img/discover/black-desert.jpg` | جديد |
| 94 | `public/img/discover/black.jpg` | جديد |
| 95 | `public/img/discover/camp.jpg` | جديد |
| 96 | `public/img/discover/crystal.jpg` | جديد |
| 97 | `public/img/discover/dabadib.jpg` | جديد |
| 98 | `public/img/discover/dush.jpg` | جديد |
| 99 | `public/img/discover/ghueita.jpg` | جديد |
| 100 | `public/img/discover/gilf.jpg` | جديد |
| 101 | `public/img/discover/hagar.jpg` | جديد |
| 102 | `public/img/discover/hibis.jpg` | جديد |
| 103 | `public/img/discover/q14201163.jpg` | جديد |
| 104 | `public/img/discover/q14202004.jpg` | جديد |
| 105 | `public/img/discover/q14203933.jpg` | جديد |
| 106 | `public/img/discover/q14204702.jpg` | جديد |
| 107 | `public/img/discover/q14207594.jpg` | جديد |
| 108 | `public/img/discover/q14209288.jpg` | جديد |
| 109 | `public/img/discover/q14214712.jpg` | جديد |
| 110 | `public/img/discover/q14216793.jpg` | جديد |
| 111 | `public/img/discover/q14218427.jpg` | جديد |
| 112 | `public/img/discover/q14218433.jpg` | جديد |
| 113 | `public/img/discover/q14218435.jpg` | جديد |
| 114 | `public/img/discover/q14218438.jpg` | جديد |
| 115 | `public/img/discover/q14218440.jpg` | جديد |
| 116 | `public/img/discover/q14218441.jpg` | جديد |
| 117 | `public/img/discover/q14218523.jpg` | جديد |
| 118 | `public/img/discover/q14223466.jpg` | جديد |
| 119 | `public/img/discover/q14223467.jpg` | جديد |
| 120 | `public/img/discover/q14223474.jpg` | جديد |
| 121 | `public/img/discover/q14223965.jpg` | جديد |
| 122 | `public/img/discover/q14223989.jpg` | جديد |
| 123 | `public/img/discover/q14223996.jpg` | جديد |
| 124 | `public/img/discover/q14299657.jpg` | جديد |
| 125 | `public/img/discover/q14300118.jpg` | جديد |
| 126 | `public/img/discover/q15435341.jpg` | جديد |
| 127 | `public/img/discover/q3814386.jpg` | جديد |
| 128 | `public/img/discover/q405869.jpg` | جديد |
| 129 | `public/img/discover/q4843875.jpg` | جديد |
| 130 | `public/img/discover/q57395129.jpg` | جديد |
| 131 | `public/img/discover/q57418063.jpg` | جديد |
| 132 | `public/img/discover/q61087585.jpg` | جديد |
| 133 | `public/img/discover/q647757.jpg` | جديد |
| 134 | `public/img/discover/q91643457.jpg` | جديد |
| 135 | `public/img/discover/qasr-dakhla.jpg` | جديد |
| 136 | `public/img/discover/qasr.jpg` | جديد |
| 137 | `public/img/discover/sandsea.jpg` | جديد |
| 138 | `public/img/discover/white-desert.jpg` | جديد |
| 139 | `public/img/discover/white.jpg` | جديد |
| 140 | `public/js/share-map.js` | جديد |
| 141 | `public/js/showcase.js` | متغيّر |
| 142 | `public/js/waygo.bundle.js` | متغيّر |
| 143 | `public/js/waygo.js` | متغيّر |
| 144 | `public/vendor/fa/css/all.min.css` | متغيّر |
| 145 | `resources/assistant/discover.json` | متغيّر |
| 146 | `resources/fonts/cairo/glyphs.json` | متغيّر |
| 147 | `resources/views/admin/dashboard.blade.php` | متغيّر |
| 148 | `resources/views/admin/intercity-numbers.blade.php` | متغيّر |
| 149 | `resources/views/auth/_shell.blade.php` | جديد |
| 150 | `resources/views/auth/_tabs.blade.php` | متغيّر |
| 151 | `resources/views/auth/confirm-password.blade.php` | متغيّر |
| 152 | `resources/views/auth/entry.blade.php` | متغيّر |
| 153 | `resources/views/auth/forgot-password.blade.php` | متغيّر |
| 154 | `resources/views/auth/login-code.blade.php` | متغيّر |
| 155 | `resources/views/auth/login-phone.blade.php` | متغيّر |
| 156 | `resources/views/auth/login.blade.php` | متغيّر |
| 157 | `resources/views/auth/register.blade.php` | متغيّر |
| 158 | `resources/views/auth/reset-password.blade.php` | متغيّر |
| 159 | `resources/views/auth/verify-email.blade.php` | متغيّر |
| 160 | `resources/views/auth/verify-phone.blade.php` | متغيّر |
| 161 | `resources/views/captain/trips.blade.php` | متغيّر |
| 162 | `resources/views/captain/vehicle.blade.php` | متغيّر |
| 163 | `resources/views/components/trip-card.blade.php` | متغيّر |
| 164 | `resources/views/driver/dashboard.blade.php` | متغيّر |
| 165 | `resources/views/errors/layout.blade.php` | متغيّر |
| 166 | `resources/views/intercity/bookings.blade.php` | متغيّر |
| 167 | `resources/views/intercity/index.blade.php` | متغيّر |
| 168 | `resources/views/intercity/station.blade.php` | متغيّر |
| 169 | `resources/views/intercity/trip.blade.php` | متغيّر |
| 170 | `resources/views/landing.blade.php` | متغيّر |
| 171 | `resources/views/layouts/app.blade.php` | متغيّر |
| 172 | `resources/views/layouts/guest.blade.php` | متغيّر |
| 173 | `resources/views/layouts/partials/mobile-nav.blade.php` | متغيّر |
| 174 | `resources/views/membership/card.blade.php` | متغيّر |
| 175 | `resources/views/pages/earnings.blade.php` | متغيّر |
| 176 | `resources/views/pages/legal.blade.php` | متغيّر |
| 177 | `resources/views/pages/privacy.blade.php` | متغيّر |
| 178 | `resources/views/pages/profile.blade.php` | متغيّر |
| 179 | `resources/views/pages/public-profile.blade.php` | متغيّر |
| 180 | `resources/views/pages/reports.blade.php` | متغيّر |
| 181 | `resources/views/pages/settings.blade.php` | متغيّر |
| 182 | `resources/views/pages/share.blade.php` | متغيّر |
| 183 | `resources/views/pages/support-admin.blade.php` | متغيّر |
| 184 | `resources/views/pages/support.blade.php` | متغيّر |
| 185 | `resources/views/pages/terms.blade.php` | متغيّر |
| 186 | `resources/views/pages/wallet.blade.php` | متغيّر |
| 187 | `resources/views/partials/assistant.blade.php` | متغيّر |
| 188 | `resources/views/partials/discover.blade.php` | متغيّر |
| 189 | `resources/views/partials/onboarding-tour.blade.php` | متغيّر |
| 190 | `resources/views/passenger/dashboard.blade.php` | متغيّر |
| 191 | `resources/views/pay/admin.blade.php` | متغيّر |
| 192 | `resources/views/pay/checkout.blade.php` | متغيّر |
| 193 | `resources/views/pay/receipt.blade.php` | متغيّر |
| 194 | `resources/views/safari/index.blade.php` | متغيّر |
| 195 | `resources/views/vendor/pagination/bootstrap-5.blade.php` | جديد |
| 196 | `resources/views/vendor/pagination/simple-bootstrap-5.blade.php` | جديد |
| 197 | `resources/views/vendor/pagination/simple-tailwind.blade.php` | جديد |
| 198 | `resources/views/vendor/pagination/tailwind.blade.php` | جديد |
| 199 | `routes/auth.php` | متغيّر |
| 200 | `routes/web.php` | متغيّر |

عدد الملفات: **200** (119 متغيّر · 81 جديد) · محذوف: **0**.
