<?php

namespace App\Queries;

use App\Models\StockTransaction;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;

final class StockMovementQuery
{
    /**
     * @param  array{search?: ?string, type?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     * @return Builder<StockTransaction>
     */
    public function build(array $filters): Builder
    {
        $pattern = SearchTerm::pattern($filters['search'] ?? null);

        return StockTransaction::query()
            ->with(['batch.product', 'sale'])
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('transaction_type', $type))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '<=', $date))
            ->when($pattern, function (Builder $query) use ($pattern): void {
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->where('reference', 'ilike', $pattern)
                        ->orWhere('remarks', 'ilike', $pattern)
                        ->orWhereHas('batch', function (Builder $query) use ($pattern): void {
                            $query->where('batch_no', 'ilike', $pattern)
                                ->orWhereHas('product', function (Builder $query) use ($pattern): void {
                                    $query->where('inventory_code', 'ilike', $pattern)
                                        ->orWhere('name', 'ilike', $pattern);
                                });
                        });
                });
            });
    }
}
