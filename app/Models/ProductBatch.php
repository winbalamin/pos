<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Support\Quantity;
use App\Support\SearchTerm;
use Database\Factories\ProductBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'batch_no', 'mfg_date', 'exp_date', 'initial_qty', 'current_balance'])]
class ProductBatch extends Model
{
    /** @use HasFactory<ProductBatchFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mfg_date' => 'date',
            'exp_date' => 'date',
            'initial_qty' => 'decimal:2',
            'current_balance' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<StockTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'batch_id');
    }

    /**
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): Builder
    {
        $pattern = SearchTerm::pattern($term);

        if ($pattern === null) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($pattern): void {
            $query->where('batch_no', 'ilike', $pattern)
                ->orWhereHas('product', function (Builder $query) use ($pattern): void {
                    $query->where('inventory_code', 'ilike', $pattern)
                        ->orWhere('name', 'ilike', $pattern);
                });
        });
    }

    /**
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    #[Scope]
    protected function manufacturedBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $query) => $query->whereDate('mfg_date', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('mfg_date', '<=', $to));
    }

    /**
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    #[Scope]
    protected function expiresBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $query) => $query->whereDate('exp_date', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('exp_date', '<=', $to));
    }

    /**
     * Filter by expiry state: expired, expiring (within N days), ok, or out (zero balance).
     *
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    #[Scope]
    protected function expiryStatus(Builder $query, ?string $status, int $withinDays = 30): Builder
    {
        $today = today();

        return match ($status) {
            'expired' => $query->whereDate('exp_date', '<', $today),
            'expiring' => $query
                ->whereDate('exp_date', '>=', $today)
                ->whereDate('exp_date', '<=', $today->addDays($withinDays)),
            'ok' => $query->whereDate('exp_date', '>', $today->addDays($withinDays)),
            'out' => $query->where('current_balance', '<=', 0),
            default => $query,
        };
    }

    /**
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    #[Scope]
    protected function inStock(Builder $query): Builder
    {
        return $query->where('current_balance', '>', 0);
    }

    /**
     * Add the totals used by the balance views: in_total, out_pos_total, out_adj_total.
     *
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    #[Scope]
    protected function withStockTotals(Builder $query): Builder
    {
        return $query
            ->withSum(['transactions as in_total' => function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('transaction_type', TransactionType::In->value)
                        ->orWhere(function (Builder $query): void {
                            $query->where('transaction_type', TransactionType::Adjustment->value)
                                ->where('quantity', '>', 0);
                        });
                });
            }], 'quantity')
            ->withSum(['transactions as out_pos_total' => function (Builder $query): void {
                $query->where('transaction_type', TransactionType::OutPos->value);
            }], 'quantity')
            ->withSum(['transactions as out_adj_total' => function (Builder $query): void {
                $query->where('transaction_type', TransactionType::Adjustment->value)
                    ->where('quantity', '<', 0);
            }], 'quantity');
    }

    public function isExpired(): bool
    {
        return $this->exp_date->lt(today());
    }

    public function isExpiringSoon(int $withinDays = 30): bool
    {
        return ! $this->isExpired() && $this->exp_date->lte(today()->addDays($withinDays));
    }

    /**
     * @return 'expired'|'expiring'|'ok'
     */
    public function expiryStatusValue(int $withinDays = 30): string
    {
        if ($this->isExpired()) {
            return 'expired';
        }

        return $this->isExpiringSoon($withinDays) ? 'expiring' : 'ok';
    }

    public function expiryStatusLabel(int $withinDays = 30): string
    {
        return match ($this->expiryStatusValue($withinDays)) {
            'expired' => 'Expired',
            'expiring' => 'Expiring soon',
            default => 'OK',
        };
    }

    public function inQty(): string
    {
        return Quantity::normalize($this->attributes['in_total'] ?? 0);
    }

    public function outQty(): string
    {
        return Quantity::subtract($this->attributes['out_pos_total'] ?? 0, $this->attributes['out_adj_total'] ?? 0);
    }

    /**
     * Stable spreadsheet-like order: inventory code, then expiry date, then id.
     *
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    #[Scope]
    protected function orderedByProduct(Builder $query): Builder
    {
        return $query
            ->join('products', 'products.id', '=', 'product_batches.product_id')
            ->orderBy('products.inventory_code')
            ->orderBy('product_batches.exp_date')
            ->orderBy('product_batches.id')
            ->select('product_batches.*');
    }

    public function displayName(): string
    {
        return filled($this->batch_no) ? $this->batch_no : '#'.$this->id;
    }
}
