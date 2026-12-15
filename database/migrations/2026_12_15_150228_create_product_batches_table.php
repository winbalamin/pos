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
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('batch_no', 100)->nullable();
            $table->date('mfg_date');
            $table->date('exp_date');
            $table->decimal('initial_qty', 14, 2);
            $table->decimal('current_balance', 14, 2)->default(0);
            $table->timestamps();

            $table->index(['product_id', 'exp_date']);
            $table->index('mfg_date');
            $table->index('exp_date');
        });

        DB::statement('ALTER TABLE product_batches ADD CONSTRAINT product_batches_initial_qty_positive CHECK (initial_qty > 0)');
        DB::statement('ALTER TABLE product_batches ADD CONSTRAINT product_batches_current_balance_non_negative CHECK (current_balance >= 0)');
        DB::statement('ALTER TABLE product_batches ADD CONSTRAINT product_batches_dates_valid CHECK (exp_date >= mfg_date)');
        DB::statement('CREATE UNIQUE INDEX product_batches_product_batch_no_unique ON product_batches (product_id, batch_no) WHERE batch_no IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_batches');
    }
};
