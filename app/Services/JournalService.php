<?php

namespace App\Services;

use App\Models\JournalEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class JournalService
{
    /**
     * Get paginated journal entries for a user using the current index filters.
     */
    public function getEntriesForUser(int $userId, array $filters): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $tradeId = $filters['trade_id'] ?? null;
        $symbol = $filters['symbol'] ?? null;
        $view = $filters['view'] ?? 'all';
        $tradeType = $filters['trade_type'] ?? $filters['type'] ?? null;

        return JournalEntry::with('trade')
            ->where('user_id', $userId)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%");
                });
            })
            ->when($dateFrom, fn ($query) => $query->whereDate('entry_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('entry_date', '<=', $dateTo))
            ->when($tradeId, fn ($query) => $query->where('trade_id', $tradeId))
            ->when($symbol, function ($query) use ($symbol) {
                $query->whereHas('trade', fn ($tradeQuery) => $tradeQuery->where('symbol', $symbol));
            })
            ->when($view, function ($query) use ($view) {
                match ($view) {
                    'trade_reviews' => $query->where(fn ($q) => $q->where('type', 'trade_review')->orWhereNull('type')),
                    'daily_notes' => $query->where('type', 'daily_note'),
                    'free_notes' => $query->where('type', 'free_note'),
                    'mistakes' => $query->whereNotNull('mistake_tags')->where(function ($q) {
                        $driver = DB::connection()->getDriverName();
                        if ($driver === 'sqlite') {
                            $q->whereRaw('json_array_length(mistake_tags) > 0');
                        } else {
                            $q->whereRaw('json_length(mistake_tags) > 0');
                        }
                    }),
                    default => $query,
                };
            })
            ->when($tradeType, function ($query) use ($tradeType) {
                if (in_array($tradeType, ['buy', 'sell'])) {
                    $query->whereHas('trade', fn ($tradeQuery) => $tradeQuery->where('type', $tradeType));
                }
            })
            ->orderBy('entry_date', 'desc')
            ->paginate(10);
    }

    /**
     * Create a structured journal entry.
     */
    public function createEntry(array $data, ?UploadedFile $screenshot = null): JournalEntry
    {
        $normalized = $this->normalizeData($data);

        if ($screenshot) {
            $path = $screenshot->store('journal-screenshots', 'public');
            $normalized['screenshot_path'] = $path;
        }

        return JournalEntry::create($normalized);
    }

    /**
     * Update a structured journal entry.
     */
    public function updateEntry(JournalEntry $entry, array $data, ?UploadedFile $screenshot = null): JournalEntry
    {
        $normalized = $this->normalizeData($data);

        if ($screenshot) {
            if ($entry->screenshot_path) {
                Storage::disk('public')->delete($entry->screenshot_path);
            }

            $path = $screenshot->store('journal-screenshots', 'public');
            $normalized['screenshot_path'] = $path;
        }

        $entry->update($normalized);

        return $entry;
    }

    /**
     * Normalize empty inputs and data types.
     */
    private function normalizeData(array $data): array
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            if ($value === '') {
                $normalized[$key] = null;
            } else {
                $normalized[$key] = $value;
            }
        }

        $normalized['type'] = $normalized['type'] ?? 'trade_review';

        if (array_key_exists('mistake_tags', $normalized)) {
            $tags = $normalized['mistake_tags'];
            if (is_array($tags)) {
                $tags = array_filter(array_map('trim', $tags), fn ($t) => $t !== '');
                $normalized['mistake_tags'] = empty($tags) ? null : array_values($tags);
            } else {
                $normalized['mistake_tags'] = null;
            }
        }

        foreach (['followed_plan', 'respected_risk', 'overtraded', 'revenge_traded'] as $boolKey) {
            if (array_key_exists($boolKey, $normalized)) {
                if ($normalized[$boolKey] === null) {
                    if (in_array($boolKey, ['overtraded', 'revenge_traded'])) {
                        $normalized[$boolKey] = false;
                    }
                } else {
                    $normalized[$boolKey] = filter_var($normalized[$boolKey], FILTER_VALIDATE_BOOLEAN);
                }
            }
        }

        return $normalized;
    }

    /**
     * Get trading journal stats for the user.
     */
    public function getStatsForUser(int $userId): array
    {
        $totalEntries = JournalEntry::where('user_id', $userId)->count();

        $tradeReviewsCount = JournalEntry::where('user_id', $userId)
            ->where(fn ($q) => $q->where('type', 'trade_review')->orWhereNull('type'))
            ->count();

        $dailyNotesCount = JournalEntry::where('user_id', $userId)
            ->where('type', 'daily_note')
            ->count();

        $avgDiscipline = JournalEntry::where('user_id', $userId)
            ->whereNotNull('discipline_score')
            ->avg('discipline_score');

        $allMistakeTags = JournalEntry::where('user_id', $userId)
            ->whereNotNull('mistake_tags')
            ->pluck('mistake_tags');

        $counts = [];
        foreach ($allMistakeTags as $tags) {
            if (is_array($tags)) {
                foreach ($tags as $tag) {
                    if (is_string($tag) && $tag !== '') {
                        $counts[$tag] = ($counts[$tag] ?? 0) + 1;
                    }
                }
            }
        }

        if (empty($counts)) {
            $topMistake = '—';
        } else {
            arsort($counts);
            $topMistake = array_key_first($counts);
        }

        return [
            'total_entries' => $totalEntries,
            'trade_reviews_count' => $tradeReviewsCount,
            'daily_notes_count' => $dailyNotesCount,
            'avg_discipline' => $avgDiscipline !== null ? round((float) $avgDiscipline, 1) : null,
            'top_mistake' => $topMistake,
        ];
    }
}
