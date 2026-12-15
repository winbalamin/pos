<?php

namespace App\Actions\Stock;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientStockException;
use App\Models\ProductBatch;
use App\Models\StockTransaction;
use App\Support\Quantity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class AdjustStockAction
{
    /**
     * Apply a signed quantity correction to a batch. Positive adds, negative deducts.
     */
    public function handle(ProductBatch $batch, int|float|string $quantity, string $remarks): StockTransaction
    {
        $adjustment = Quantity::normalize($quantity);

        if (Quantity::compare($adjustment, 0) === 0) {
            throw new InvalidArgumentException('Adjustment quantity cannot be zero.');
        }

        return DB::transaction(function () use ($batch, $adjustment, $remarks): StockTransaction {
            /** @var ProductBatch $locked */
            $locked = ProductBatch::query()
                ->with('product')
                ->whereKey($batch->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newBalance = Quantity::add($locked->current_balance, $adjustment);

            if (Quantity::compare($newBalance, 0) < 0) {
                throw InsufficientStockException::forAdjustment($locked, $adjustment);
            }

            $locked->update(['current_balance' => $newBalance]);

            return $locked->transactions()->create([
                'transaction_type' => TransactionType::Adjustment,
                'quantity' => $adjustment,
                'transaction_date' => now(),
                'remarks' => trim($remarks),
            ]);
        });
    }
}
