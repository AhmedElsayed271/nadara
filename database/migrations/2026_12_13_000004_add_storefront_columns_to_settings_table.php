<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('currency', 10)->default('EGP')->after('time_zone');
            $table->string('currency_symbol', 10)->default('ج.م')->after('currency');
            $table->decimal('flat_shipping_fee', 10, 2)->default(50)->after('currency_symbol');
            $table->decimal('free_shipping_threshold', 10, 2)->default(500)->after('flat_shipping_fee');
            $table->decimal('vat_rate', 5, 2)->default(0)->after('free_shipping_threshold');
            $table->string('contact_email')->nullable()->after('vat_rate');
            $table->string('contact_phone', 30)->nullable()->after('contact_email');
            $table->string('address')->nullable()->after('contact_phone');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'currency', 'currency_symbol', 'flat_shipping_fee', 'free_shipping_threshold',
                'vat_rate', 'contact_email', 'contact_phone', 'address',
            ]);
        });
    }
};
