<?php

namespace App\Actions\Sales;

use App\Exceptions\InsufficientStockException;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\StockTransaction;
use App\Support\Money;
use App\Support\Quantity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateInvoiceAction
{
    /**
     * Update an invoice's customer details, remarks and line prices/quantities.
     * Quantity changes adjust the linked batch balance and OUT_POS transaction,
     * so stock always stays in sync with the invoice.
     *
     * @param  array<int|string, array{quantity: int|float|string, unit_price: int|float|string}>  $itemData  Keyed by sale item id.
     */
    public function handle(
        Sale $sale,
        array $itemData,
        ?string $customerName,
        ?string $customerPhone,
        ?string $remarks,
    ): Sale {
        return DB::transaction(function () use ($sale, $itemData, $customerName, $customerPhone, $remarks): Sale {
            /** @var Sale $lockedSale */
            $lockedSale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $items = $lockedSale->items()->orderBy('id')->get();

            $batchIds = $items->pluck('batch_id')->unique()->sort()->values()->all();

            $batches = ProductBatch::query()
                ->with('product')
                ->whereIn('id', $batchIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalAmount = '0.00';

            foreach ($items as $item) {
                $line = $itemData[$item->id] ?? null;

                if ($line === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Invoice line data is incomplete. Please reload the page and try again.',
                    ]);
                }

                $newQuantity = Quantity::normalize($line['quantity']);
                $newUnitPrice = Quantity::normalize($line['unit_price']);

                if (Quantity::compare($newQuantity, 0) <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$item->id}.quantity" => 'Quantity must be greater than zero.',
                    ]);
                }

                if (Quantity::compare($newUnitPrice, 0) < 0) {
                    throw ValidationException::withMessages([
                        "items.{$item->id}.unit_price" => 'Unit price cannot be negative.',
                    ]);
                }

                /** @var ProductBatch|null $batch */
                $batch = $batches->get($item->batch_id);

                if ($batch === null) {
                    throw ValidationException::withMessages([
                        'items' => 'A batch linked to this invoice no longer exists.',
                    ]);
                }

                $oldQuantity = Quantity::normalize($item->quantity);

                if (Quantity::compare($newQuantity, $oldQuantity) !== 0) {
                    $availableForThisLine = Quantity::add($batch->current_balance, $oldQuantity);
                    $newBalance = Quantity::subtract($availableForThisLine, $newQuantity);

                    if (Quantity::compare($newBalance, 0) < 0) {
                        throw InsufficientStockException::forInvoiceEdit($batch, $newQuantity, $availableForThisLine);
                    }

                    $batch->update(['current_balance' => $newBalance]);
                    $batch->setAttribute('current_balance', $newBalance);

                    StockTransaction::query()
                        ->whereKey($item->stock_transaction_id)
                        ->update(['quantity' => $newQuantity]);
                }

                $lineTotal = Money::lineTotal($newQuantity, $newUnitPrice);
                $totalAmount = Quantity::add($totalAmount, $lineTotal);

                $item->update([
                    'quantity' => $newQuantity,
                    'unit_price' => $newUnitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            $lockedSale->update([
                'customer_name' => filled($customerName) ? trim($customerName) : null,
                'customer_phone' => filled($customerPhone) ? trim($customerPhone) : null,
                'remarks' => filled($remarks) ? trim($remarks) : null,
                'total_amount' => $totalAmount,
            ]);

            $lockedSale->stockTransactions()->update([
                'remarks' => $lockedSale->remarks,
            ]);

            return $lockedSale->load('items');
        });
    }
}
