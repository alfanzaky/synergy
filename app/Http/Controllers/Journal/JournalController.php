<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Journal\StoreJournalRequest;
use App\Http\Requests\Journal\UpdateJournalRequest;
use App\Http\Resources\JournalEntryResource;
use App\Http\Resources\TradeResource;
use App\Models\JournalEntry;
use App\Services\JournalService;
use App\Services\MistakeAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, JournalService $journalService, MistakeAnalyticsService $mistakeAnalytics): Response
    {
        $filters = [
            'search' => $request->filled('search') ? $request->string('search')->toString() : null,
            'date_from' => $request->filled('date_from') ? $request->string('date_from')->toString() : null,
            'date_to' => $request->filled('date_to') ? $request->string('date_to')->toString() : null,
            'trade_id' => $request->filled('trade_id') ? (int) $request->input('trade_id') : null,
            'symbol' => $request->filled('symbol') ? $request->string('symbol')->toString() : null,
            'type' => $request->filled('type') ? $request->string('type')->toString() : null,
            'view' => $request->filled('view') ? $request->string('view')->toString() : 'all',
            'trade_type' => $request->filled('trade_type') ? $request->string('trade_type')->toString() : null,
        ];

        $entries = $journalService->getEntriesForUser($request->user()->id, $filters)
            ->withQueryString();

        $unreviewedTrades = $request->user()->trades()
            ->closed()
            ->whereDoesntHave('journalEntries')
            ->orderBy('closed_at', 'desc')
            ->paginate(5, ['*'], 'unreviewed_page')
            ->withQueryString();

        return Inertia::render('Journal/Index', [
            'entries' => Inertia::defer(fn () => JournalEntryResource::collection($entries)),
            'stats' => Inertia::defer(fn () => $journalService->getStatsForUser($request->user()->id)),
            'mistakeAnalytics' => Inertia::defer(fn () => $mistakeAnalytics->summarize($request->user()->id)),
            'unreviewedTrades' => Inertia::defer(fn () => TradeResource::collection($unreviewedTrades)),
            'filters' => array_merge($filters, [
                'page' => $request->input('page'),
                'unreviewed_page' => $request->input('unreviewed_page'),
            ]),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $user = $request->user();
        $selectedTradeId = $request->filled('trade_id') ? (int) $request->input('trade_id') : null;

        return Inertia::render('Journal/Create', [
            'trades' => $user->trades()
                ->select(
                    'id',
                    'symbol',
                    'status',
                    'type',
                    'volume',
                    'entry_price',
                    'exit_price',
                    'sl',
                    'tp',
                    'profit_loss',
                    'swap',
                    'commission',
                    'opened_at',
                    'closed_at'
                )
                ->closed()
                ->orderBy('opened_at', 'desc')
                ->limit(50)
                ->get(),
            'defaults' => [
                'type' => $selectedTradeId ? 'trade_review' : $request->input('type', 'trade_review'),
                'trade_id' => $selectedTradeId && $user->trades()->closed()->whereKey($selectedTradeId)->exists()
                    ? $selectedTradeId
                    : null,
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreJournalRequest $request, JournalService $journalService): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $journalService->createEntry($data, $request->file('screenshot'));

        return redirect()->route('journal.index')
            ->with('success', 'Journal entry created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, JournalEntry $journal): Response
    {
        $this->authorize('view', $journal);

        $user = $request->user();

        return Inertia::render('Journal/Edit', [
            'entry' => new JournalEntryResource($journal),
            'trades' => $user->trades()
                ->select(
                    'id',
                    'symbol',
                    'status',
                    'type',
                    'volume',
                    'entry_price',
                    'exit_price',
                    'sl',
                    'tp',
                    'profit_loss',
                    'swap',
                    'commission',
                    'opened_at',
                    'closed_at'
                )
                ->where(function ($query) use ($journal) {
                    $query->where('status', 'closed');

                    if ($journal->trade_id) {
                        $query->orWhere('id', $journal->trade_id);
                    }
                })
                ->orderBy('opened_at', 'desc')
                ->limit(50)
                ->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateJournalRequest $request, JournalEntry $journal, JournalService $journalService): RedirectResponse
    {
        $this->authorize('update', $journal);

        $data = $request->validated();

        $journalService->updateEntry($journal, $data, $request->file('screenshot'));

        return redirect()->route('journal.index')
            ->with('success', 'Journal entry updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, JournalEntry $journal): RedirectResponse
    {
        $this->authorize('delete', $journal);

        // Delete screenshot if exists
        if ($journal->screenshot_path) {
            Storage::disk('public')->delete($journal->screenshot_path);
        }

        $journal->delete();

        return redirect()->route('journal.index')
            ->with('success', 'Journal entry deleted successfully.');
    }
}
