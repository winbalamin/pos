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
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->string('transaction_type', 20);
            $table->decimal('quantity', 14, 2);
            $table->string('reference', 40)->nullable();
            $table->timestamp('transaction_date');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['batch_id', 'transaction_date']);
            $table->index('transaction_date');
            $table->index('transaction_type');
            $table->index('reference');
        });

        DB::statement("ALTER TABLE stock_transactions ADD CONSTRAINT stock_transactions_type_valid CHECK (transaction_type IN ('IN', 'OUT_POS', 'ADJUSTMENT'))");
        DB::statement("ALTER TABLE stock_transactions ADD CONSTRAINT stock_transactions_quantity_matches_type CHECK ((transaction_type IN ('IN', 'OUT_POS') AND quantity > 0) OR (transaction_type = 'ADJUSTMENT' AND quantity <> 0))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
