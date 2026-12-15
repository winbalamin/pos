<?php

namespace App\Actions\Stock;

use App\Enums\TransactionType;
use App\Models\ProductBatch;
use App\Support\Quantity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReceiveStockAction
{
    /**
     * Create a new batch with its opening IN transaction.
     *
     * @param  array{product_id: int, batch_no?: ?string, mfg_date: string, exp_date: string, initial_qty: int|float|string, remarks?: ?string}  $data
     */
    public function handle(array $data): ProductBatch
    {
        $quantity = Quantity::normalize($data['initial_qty']);
        $batchNo = filled($data['batch_no'] ?? null) ? trim((string) $data['batch_no']) : null;

        try {
            return DB::transaction(function () use ($data, $quantity, $batchNo): ProductBatch {
                $batch = ProductBatch::query()->create([
                    'product_id' => $data['product_id'],
                    'batch_no' => $batchNo,
                    'mfg_date' => $data['mfg_date'],
                    'exp_date' => $data['exp_date'],
                    'initial_qty' => $quantity,
                    'current_balance' => $quantity,
                ]);

                $batch->transactions()->create([
                    'transaction_type' => TransactionType::In,
                    'quantity' => $quantity,
                    'transaction_date' => now(),
                    'remarks' => filled($data['remarks'] ?? null) ? trim((string) $data['remarks']) : null,
                ]);

                return $batch->load('product');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'batch_no' => 'This batch number already exists for the selected product.',
            ]);
        }
    }
}
