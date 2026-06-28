<?php

namespace App\Http\Controllers\Symbols;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Services\Symbols\SymbolSpecPayloadPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrokerSymbolSearchController extends Controller
{
    public function __construct(
        private readonly SymbolSpecPayloadPresenter $presenter
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $portfolio = $this->resolvePortfolio($request);

        if (! $portfolio) {
            return response()->json([]);
        }

        $search = strtoupper(trim((string) $request->query('query', '')));
        $limit = min(max($request->integer('limit', 50), 10), 100);

        $specs = SymbolSpec::query()
            ->where('portfolio_scope', $portfolio->id)
            ->when($search !== '', function ($builder) use ($search) {
                $like = "%{$search}%";

                $builder->where(function ($where) use ($like) {
                    $where->where('symbol_original', 'like', $like)
                        ->orWhere('symbol_key', 'like', $like)
                        ->orWhere('canonical_symbol', 'like', $like);
                });
            })
            ->orderByRaw('CASE WHEN last_synced_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('last_synced_at')
            ->orderBy('symbol_key')
            ->limit($limit)
            ->get();

        return response()->json(
            $specs->map(fn (SymbolSpec $spec) => $this->present($spec))->values()
        );
    }

    private function resolvePortfolio(Request $request): ?Portfolio
    {
        $user = $request->user();
        $portfolioId = $request->integer('portfolio_id');

        if ($portfolioId > 0) {
            return $user->portfolios()->findOrFail($portfolioId);
        }

        return $user->portfolios()
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->first();
    }

    private function present(SymbolSpec $spec): array
    {
        $symbol = $spec->symbol_original ?: $spec->symbol_key;
        $canonical = $spec->canonical_symbol ?: SymbolSpec::canonicalize($symbol);
        $status = $this->presenter->status($spec);

        return [
            'symbol' => $symbol,
            'display_symbol' => $symbol,
            'canonical_symbol' => $canonical,
            'api_ticker' => $symbol,
            'name' => $symbol,
            'type' => 'broker_symbol',
            'source' => $spec->source ?: 'MT5 Broker Specs',
            'source_logo' => '/images/broker-icon.png',
            'is_mt5' => true,
            'is_broker_symbol' => true,
            'broker_spec_status' => $status->value,
            'broker_spec_status_label' => $status->label(),
            'broker_spec_tone' => $status->tone(),
            'broker_spec_match' => 'exact_portfolio',
            'broker_spec' => $this->presenter->payload($spec),
        ];
    }
}
