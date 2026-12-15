<?php

namespace App\Queries;

use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Builder;

final class InventoryReportQuery
{
    /**
     * Batch-level balance query used by the batch list, stock balance report and exports.
     *
     * @param  array{search?: ?string, product_id?: ?int, mfg_from?: ?string, mfg_to?: ?string, exp_from?: ?string, exp_to?: ?string, expiry?: ?string}  $filters
     * @return Builder<ProductBatch>
     */
    public function build(array $filters): Builder
    {
        return ProductBatch::query()
            ->orderedByProduct()
            ->with('product')
            ->withStockTotals()
            ->when($filters['product_id'] ?? null, fn (Builder $query, int $productId) => $query->where('product_id', $productId))
            ->search($filters['search'] ?? null)
            ->manufacturedBetween($filters['mfg_from'] ?? null, $filters['mfg_to'] ?? null)
            ->expiresBetween($filters['exp_from'] ?? null, $filters['exp_to'] ?? null)
            ->expiryStatus($filters['expiry'] ?? null);
    }
}
