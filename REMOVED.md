# إزالة سفاري من WAYGO

## الملفات اللي اتحذفت بالكامل — امسحها من عندك يدويًا
1. app/Http/Controllers/SafariController.php
2. app/Models/SafariBooking.php
3. config/safari.php
4. database/migrations/2026_11_29_100000_create_safari_bookings.php
5. resources/views/safari/index.blade.php  (امسح فولدر resources/views/safari كله)
6. public/img/discover/black.jpg
7. public/img/discover/sandsea.jpg
8. public/img/discover/camp.jpg

## الملفات المتغيرة (موجودة في الزيب بنفس المسارات)
- database/migrations/2026_12_10_140000_drop_safari_bookings_table.php  (جديد: بيشيل جدول safari_bookings من قاعدة البيانات)
- resources/legal/content.php  (شال بند «السفاري» من مهام الكابتن)
- docs/PAYMENTS.md  (شال ذكر السفاري من ملاحظة الدفع)
- THIRD_PARTY.md  (شال ٣ سطور كريديت لصور السفاري اللي اتشالت)

## بعد الفك
php artisan migrate  (بيشيل جدول safari_bookings لو موجود)
php artisan optimize:clear

## ملاحظة
صور img/discover الباقية متسابة لأنها مستخدمة في قسم «اكتشف الوادي الجديد»، مش في السفاري.
