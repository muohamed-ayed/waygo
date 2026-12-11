<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سفاري اتشالت من المشروع. الجدول بيتشال من أي قاعدة بيانات اشتغلت قبل كده،
 * والميجريشن الأصلي بتاعه اتحذف فمش هيتعمل تاني في أي تنصيب جديد.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('safari_bookings');
    }

    public function down(): void
    {
        // لا رجوع: الميزة اتشالت من الكود.
    }
};
