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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique();
            $table->string('reference', 40)->unique();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 50)->nullable();
            $table->text('remarks')->nullable();
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->timestamp('sold_at');
            $table->timestamps();

            $table->index('sold_at');
            $table->index('customer_name');
        });

        DB::statement('ALTER TABLE sales ADD CONSTRAINT sales_total_amount_non_negative CHECK (total_amount >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
