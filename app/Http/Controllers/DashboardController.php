<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockTransaction;
use App\Support\Quantity;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $warningWindowEnd = $today->copy()->addDays(30);

        $stats = [
            'products' => Product::query()->count(),
            'batches_in_stock' => ProductBatch::query()->inStock()->count(),
            'total_balance' => Quantity::format(ProductBatch::query()->sum('current_balance')),
            'expiring_soon' => ProductBatch::query()
                ->inStock()
                ->whereDate('exp_date', '>=', $today)
                ->whereDate('exp_date', '<=', $warningWindowEnd)
                ->count(),
            'expired' => ProductBatch::query()
                ->inStock()
                ->whereDate('exp_date', '<', $today)
                ->count(),
        ];

        $expiringBatches = ProductBatch::query()
            ->with('product')
            ->inStock()
            ->whereDate('exp_date', '<=', $warningWindowEnd)
            ->orderBy('exp_date')
            ->orderBy('id')
            ->limit(8)
            ->get();

        $recentTransactions = StockTransaction::query()
            ->with(['batch.product'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('stats', 'expiringBatches', 'recentTransactions'));
    }
}
