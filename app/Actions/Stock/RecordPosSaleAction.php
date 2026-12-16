<?php

namespace App\Actions\Stock;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientStockException;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\StockTransaction;
use App\Support\Money;
use App\Support\Quantity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordPosSaleAction
{
    /**
     * Deduct each selected batch, log an OUT_POS transaction and create the invoice record.
     *
     * @param  array<int, array{batch_id: int|string, quantity: int|float|string}>  $lines
     */
    public function handle(
        array $lines,
        ?string $customerName = null,
        ?string $customerPhone = null,
        ?string $remarks = null,
    ): Sale {
        $requestedByBatch = [];

        foreach ($lines as $line) {
            $batchId = (int) $line['batch_id'];
            $quantity = Quantity::normalize($line['quantity']);

            if (Quantity::compare($quantity, 0) <= 0) {
                throw new InvalidArgumentException('Sale quantity must be greater than zero.');
            }

            $requestedByBatch[$batchId] = Quantity::add($requestedByBatch[$batchId] ?? '0', $quantity);
        }

        if ($requestedByBatch === []) {
            throw new InvalidArgumentException('A sale requires at least one line.');
        }

        // Lock rows in a deterministic order so concurrent sales cannot deadlock.
        ksort($requestedByBatch);

        return DB::transaction(function () use ($requestedByBatch, $customerName, $customerPhone, $remarks): Sale {
            $batches = ProductBatch::query()
                ->with('product')
                ->whereIn('id', array_keys($requestedByBatch))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($requestedByBatch as $batchId => $quantity) {
                $batch = $batches->get($batchId);

                if ($batch === null) {
                    throw new InsufficientStockException("Batch #{$batchId} does not exist.");
                }

                if (Quantity::compare($batch->current_balance, $quantity) < 0) {
                    throw InsufficientStockException::forSale($batch, $quantity);
                }
            }

            $now = now();
            $totalAmount = '0.00';
            $saleLines = [];

            foreach ($requestedByBatch as $batchId => $quantity) {
                /** @var ProductBatch $batch */
                $batch = $batches->get($batchId);
                $unitPrice = Quantity::normalize($batch->product->unit_price);
                $lineTotal = Money::lineTotal($quantity, $unitPrice);
                $totalAmount = Quantity::add($totalAmount, $lineTotal);

                $saleLines[] = [
                    'batch' => $batch,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $transactionsByBatch = [];

            foreach ($saleLines as $saleLine) {
                /** @var ProductBatch $batch */
                $batch = $saleLine['batch'];

                $batch->update([
                    'current_balance' => Quantity::subtract($batch->current_balance, $saleLine['quantity']),
                ]);

                $transactionsByBatch[$batch->id] = $batch->transactions()->create([
                    'transaction_type' => TransactionType::OutPos,
                    'quantity' => $saleLine['quantity'],
                    'transaction_date' => $now,
                    'remarks' => filled($remarks) ? trim($remarks) : null,
                ]);
            }

            $firstTransactionId = min(array_map(
                fn (StockTransaction $transaction): int => $transaction->id,
                $transactionsByBatch,
            ));

            // The first transaction id is unique, so both numbers stay unique without a counter table.
            $reference = 'POS-'.$now->format('Ymd').'-'.str_pad((string) $firstTransactionId, 5, '0', STR_PAD_LEFT);
            $invoiceNo = 'INV-'.$now->format('Y').'-'.str_pad((string) $firstTransactionId, 5, '0', STR_PAD_LEFT);

            StockTransaction::query()
                ->whereIn('id', array_map(fn (StockTransaction $transaction): int => $transaction->id, $transactionsByBatch))
                ->update(['reference' => $reference]);

            $sale = Sale::query()->create([
                'invoice_no' => $invoiceNo,
                'reference' => $reference,
                'customer_name' => filled($customerName) ? trim($customerName) : null,
                'customer_phone' => filled($customerPhone) ? trim($customerPhone) : null,
                'remarks' => filled($remarks) ? trim($remarks) : null,
                'total_amount' => $totalAmount,
                'sold_at' => $now,
            ]);

            foreach ($saleLines as $saleLine) {
                /** @var ProductBatch $batch */
                $batch = $saleLine['batch'];

                $sale->items()->create([
                    'product_id' => $batch->product_id,
                    'batch_id' => $batch->id,
                    'stock_transaction_id' => $transactionsByBatch[$batch->id]->id,
                    'product_name' => $batch->product->name,
                    'unit' => $batch->product->unit,
                    'batch_no' => $batch->batch_no,
                    'mfg_date' => $batch->mfg_date->toDateString(),
                    'exp_date' => $batch->exp_date->toDateString(),
                    'quantity' => $saleLine['quantity'],
                    'unit_price' => $saleLine['unit_price'],
                    'line_total' => $saleLine['line_total'],
                ]);
            }

            return $sale->load('items');
        });
    }
}
