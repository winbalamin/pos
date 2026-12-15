<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('unit_price', 14, 2)->default(0)->after('unit');
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_unit_price_non_negative CHECK (unit_price >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS products_unit_price_non_negative');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
    }
};
