<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Support\Quantity;
use App\Support\SearchTerm;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['inventory_code', 'name', 'unit', 'unit_price'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<ProductBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    /**
     * @return HasManyThrough<StockTransaction, ProductBatch, $this>
     */
    public function stockTransactions(): HasManyThrough
    {
        return $this->hasManyThrough(StockTransaction::class, ProductBatch::class, 'product_id', 'batch_id');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): Builder
    {
        $pattern = SearchTerm::pattern($term);

        if ($pattern === null) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($pattern): void {
            $query->where('inventory_code', 'ilike', $pattern)
                ->orWhere('name', 'ilike', $pattern);
        });
    }

    /**
     * Add in/out quantity aggregates across every batch of the product.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    #[Scope]
    protected function withStockTotals(Builder $query): Builder
    {
        return $query
            ->withSum('batches as total_balance', 'current_balance')
            ->withSum(['stockTransactions as in_total' => function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('transaction_type', TransactionType::In->value)
                        ->orWhere(function (Builder $query): void {
                            $query->where('transaction_type', TransactionType::Adjustment->value)
                                ->where('quantity', '>', 0);
                        });
                });
            }], 'quantity')
            ->withSum(['stockTransactions as out_pos_total' => function (Builder $query): void {
                $query->where('transaction_type', TransactionType::OutPos->value);
            }], 'quantity')
            ->withSum(['stockTransactions as out_adj_total' => function (Builder $query): void {
                $query->where('transaction_type', TransactionType::Adjustment->value)
                    ->where('quantity', '<', 0);
            }], 'quantity');
    }

    public function inQty(): string
    {
        return Quantity::normalize($this->attributes['in_total'] ?? 0);
    }

    public function outQty(): string
    {
        return Quantity::subtract($this->attributes['out_pos_total'] ?? 0, $this->attributes['out_adj_total'] ?? 0);
    }
}
