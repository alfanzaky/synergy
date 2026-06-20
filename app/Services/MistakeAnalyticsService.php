<?php

namespace App\Services;

use App\Models\JournalEntry;
use Illuminate\Support\Collection;

class MistakeAnalyticsService
{
    public function summarize(int $userId): array
    {
        $entries = JournalEntry::query()
            ->with('trade:id,symbol,profit_loss')
            ->where('user_id', $userId)
            ->whereNotNull('mistake_tags')
            ->get();

        $mistakes = $this->explodeMistakes($entries);

        return [
            'most_frequent' => $this->mostFrequent($mistakes),
            'most_expensive' => $this->mostExpensive($mistakes),
            'by_symbol' => $this->groupBy($mistakes, 'symbol'),
            'by_session' => $this->groupBy($mistakes, 'session'),
            'discipline_vs_pnl' => $this->disciplineVsPnl($entries),
        ];
    }

    private function explodeMistakes(Collection $entries): Collection
    {
        return $entries->flatMap(function (JournalEntry $entry) {
            return collect($entry->mistake_tags ?? [])
                ->filter(fn ($tag) => is_string($tag) && $tag !== '' && $tag !== 'No Mistake')
                ->map(fn ($tag) => [
                    'tag' => $tag,
                    'pnl' => (float) ($entry->trade?->profit_loss ?? $entry->net_pnl ?? 0),
                    'symbol' => $entry->trade?->symbol ?? 'Unlinked',
                    'session' => $entry->session ?: 'Unknown',
                ]);
        })->values();
    }

    private function mostFrequent(Collection $mistakes): ?array
    {
        return $mistakes
            ->groupBy('tag')
            ->map(fn ($items, $tag) => [
                'tag' => $tag,
                'count' => $items->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->first();
    }

    private function mostExpensive(Collection $mistakes): ?array
    {
        return $mistakes
            ->groupBy('tag')
            ->map(fn ($items, $tag) => [
                'tag' => $tag,
                'pnl' => round((float) $items->sum('pnl'), 2),
                'count' => $items->count(),
            ])
            ->sortBy('pnl')
            ->values()
            ->first();
    }

    private function groupBy(Collection $mistakes, string $field): array
    {
        return $mistakes
            ->groupBy($field)
            ->map(fn ($items, $key) => [
                $field => $key,
                'count' => $items->count(),
                'pnl' => round((float) $items->sum('pnl'), 2),
            ])
            ->sortByDesc('count')
            ->values()
            ->take(8)
            ->all();
    }

    private function disciplineVsPnl(Collection $entries): array
    {
        return $entries
            ->filter(fn (JournalEntry $entry) => $entry->discipline_score !== null)
            ->groupBy(fn (JournalEntry $entry) => (string) $entry->discipline_score)
            ->map(fn ($items, $score) => [
                'discipline_score' => (int) $score,
                'avg_pnl' => round((float) $items->avg(fn ($entry) => (float) ($entry->trade?->profit_loss ?? $entry->net_pnl ?? 0)), 2),
                'count' => $items->count(),
            ])
            ->sortBy('discipline_score')
            ->values()
            ->all();
    }
}
