<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Support\Quantity;
use Database\Factories\StockTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['batch_id', 'transaction_type', 'quantity', 'reference', 'transaction_date', 'remarks'])]
class StockTransaction extends Model
{
    /** @use HasFactory<StockTransactionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_type' => TransactionType::class,
            'quantity' => 'decimal:2',
            'transaction_date' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProductBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'reference', 'reference');
    }

    public function isInflow(): bool
    {
        return $this->transaction_type === TransactionType::In
            || ($this->transaction_type === TransactionType::Adjustment && Quantity::compare($this->quantity, 0) > 0);
    }

    public function isOutflow(): bool
    {
        return $this->transaction_type === TransactionType::OutPos
            || ($this->transaction_type === TransactionType::Adjustment && Quantity::compare($this->quantity, 0) < 0);
    }

    /**
     * Magnitude added to the batch balance by this transaction.
     */
    public function inQuantity(): string
    {
        return $this->isInflow() ? Quantity::normalize($this->quantity) : '0.00';
    }

    /**
     * Magnitude removed from the batch balance by this transaction.
     */
    public function outQuantity(): string
    {
        if (! $this->isOutflow()) {
            return '0.00';
        }

        return ltrim(Quantity::normalize($this->quantity), '-');
    }

    /**
     * Signed change applied to the batch balance.
     */
    public function signedQuantity(): string
    {
        $quantity = Quantity::normalize($this->quantity);

        return $this->transaction_type === TransactionType::OutPos
            ? bcmul($quantity, '-1', 2)
            : $quantity;
    }
}
