<?php

namespace App\Http\Controllers\Broker;

use App\Http\Controllers\Controller;
use App\Models\BrokerTransaction;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BrokerTransactionController extends Controller
{
    public function __construct(
        private PortfolioService $portfolioService
    ) {}

    /**
     * Display list of broker transactions (deposits & withdrawals).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Portfolio aktif ditentukan oleh flag is_default yang diupdate saat switch
        $portfolio = $user->portfolios()->where('is_default', true)->first()
            ?? $user->portfolios()->first();

        if (! $portfolio) {
            return Inertia::render('Broker/Transactions/Index', [
                'transactions' => [],
                'summary' => ['total_deposits' => 0, 'total_withdrawals' => 0, 'net' => 0],
            ]);
        }

        $this->authorize('view', $portfolio);

        $perPage = $request->get('per_page', 15);
        $typeFilter = $request->get('type');   // 'deposit' | 'withdrawal'
        $search = $request->get('search');

        $query = BrokerTransaction::where('portfolio_id', $portfolio->id)
            ->orderBy('transacted_at', 'desc');

        if ($typeFilter) {
            $query->where('type', $typeFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhere('external_id', 'like', "%{$search}%");
            });
        }

        $transactions = $query->paginate($perPage)->withQueryString();

        // Summary stats
        $all = BrokerTransaction::where('portfolio_id', $portfolio->id);
        $totalDeposits = (clone $all)->where('type', 'deposit')->sum('amount');
        $totalWithdrawals = (clone $all)->where('type', 'withdrawal')->sum('amount');

        $summary = [
            'total_deposits' => (float) $totalDeposits,
            'total_withdrawals' => (float) $totalWithdrawals,
            'net' => (float) ($totalDeposits - $totalWithdrawals),
            'currency' => $portfolio->currency ?? 'USD',
        ];

        return Inertia::render('Broker/Transactions/Index', [
            'transactions' => Inertia::defer(fn () => $transactions),
            'summary' => Inertia::defer(fn () => $summary),
            'filters' => [
                'type' => $typeFilter,
                'search' => $search,
            ],
        ]);
    }
}
