<?php

namespace App\Http\Controllers;

use App\Http\Resources\BalanceLedgerEntryResource;
use App\Models\BalanceLedgerEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BalanceLedgerController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $filters = [
            'portfolio_id' => $request->filled('portfolio_id') ? (int) $request->input('portfolio_id') : null,
            'source' => $request->filled('source') ? $request->string('source')->toString() : null,
        ];

        $entries = BalanceLedgerEntry::query()
            ->with(['portfolio:id,name,currency', 'trade:id,symbol,type,profit_loss,closed_at'])
            ->where('user_id', $user->id)
            ->when($filters['portfolio_id'], function ($query) use ($filters, $user) {
                $query->whereIn('portfolio_id', $user->portfolios()->whereKey($filters['portfolio_id'])->select('id'));
            })
            ->when($filters['source'], fn ($query) => $query->where('source', $filters['source']))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('BalanceLedger/Index', [
            'entries' => BalanceLedgerEntryResource::collection($entries),
            'filters' => $filters,
            'portfolios' => $user->portfolios()
                ->select('id', 'name', 'currency')
                ->orderBy('is_default', 'desc')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
