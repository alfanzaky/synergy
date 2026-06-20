<?php

namespace App\Listeners;

/**
 * RecalculatePortfolioBalance
 *
 * @deprecated Use InvalidateTradeAnalyticsCache instead.
 *
 * This class is kept as a thin alias ONLY for backward compatibility with
 * queue workers that have the old FQCN serialized in their jobs table.
 * Removing this file would cause those jobs to fail on dequeue.
 *
 * When the jobs table has been drained and no workers reference this class,
 * it is safe to delete this file and update any remaining references.
 * @see InvalidateTradeAnalyticsCache
 */
class RecalculatePortfolioBalance extends InvalidateTradeAnalyticsCache
{
    // Intentionally empty — all behaviour lives in the parent class.
}
