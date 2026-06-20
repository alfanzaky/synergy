<?php

namespace App\Services\Trading;

use App\Enums\TradePlanBias;
use App\Enums\TradePlanStatus;
use App\Models\TradePlan;
use App\Models\User;

class TradePlanService
{
    public function create(array $data, User $user): TradePlan
    {
        $status = $data['status'] ?? TradePlanStatus::DRAFT->value;

        // If bias is "not_sure", auto-set status to watching
        if (isset($data['market_bias']) && $data['market_bias'] === TradePlanBias::NOT_SURE->value) {
            $status = TradePlanStatus::WATCHING->value;
        }

        $plan = new TradePlan(array_merge($data, [
            'user_id' => $user->id,
            'status'  => $status,
        ]));

        // Sync legacy fields for backward compat
        $this->syncLegacyFields($plan, $data);

        if ($status === TradePlanStatus::PLANNED->value || $status === TradePlanStatus::WAITING->value) {
            $plan->planned_at = now();
        }

        $metrics = $this->calculateMetrics($plan);
        $plan->rr_ratio      = $metrics['rr_ratio'];
        $plan->score         = $metrics['legacy_score'];
        $plan->planning_score = $metrics['planning_score'];

        $plan->save();

        return $plan;
    }

    public function update(TradePlan $plan, array $data): TradePlan
    {
        $plan->fill($data);

        $this->syncLegacyFields($plan, $data);

        if (array_key_exists('status', $data)) {
            $newStatus = is_string($data['status']) ? $data['status'] : $data['status']?->value;

            if (in_array($newStatus, [TradePlanStatus::PLANNED->value, TradePlanStatus::WAITING->value])) {
                if (! $plan->planned_at) {
                    $plan->planned_at = now();
                }
            } elseif ($newStatus === TradePlanStatus::DRAFT->value) {
                $plan->planned_at = null;
            } elseif ($newStatus === TradePlanStatus::INVALID->value) {
                $plan->invalidated_at = now();
            } elseif ($newStatus === TradePlanStatus::EXPIRED->value) {
                $plan->expired_at = now();
            }
        }

        $metrics = $this->calculateMetrics($plan);
        $plan->rr_ratio       = $metrics['rr_ratio'];
        $plan->score          = $metrics['legacy_score'];
        $plan->planning_score = $metrics['planning_score'];

        $plan->save();

        return $plan;
    }

    public function cancel(TradePlan $plan): TradePlan
    {
        $plan->update([
            'status'       => TradePlanStatus::CANCELLED,
            'cancelled_at' => now(),
        ]);

        return $plan;
    }

    public function invalidate(TradePlan $plan): TradePlan
    {
        $plan->update([
            'status'         => TradePlanStatus::INVALID,
            'invalidated_at' => now(),
        ]);

        return $plan;
    }

    public function markExpired(TradePlan $plan): TradePlan
    {
        $plan->update([
            'status'     => TradePlanStatus::EXPIRED,
            'expired_at' => now(),
        ]);

        return $plan;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Score Calculation
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @return array{sl_distance: float, tp_distance: float, rr_ratio: float|null, legacy_score: int, planning_score: int}
     */
    public function calculateMetrics(TradePlan $plan): array
    {
        $entry      = (float) $plan->entry_price;
        $sl         = (float) $plan->stop_loss;
        $tp         = (float) $plan->take_profit;
        $slDistance = abs($entry - $sl);
        $tpDistance = abs($tp - $entry);
        $rrRatio    = $slDistance > 0 ? round($tpDistance / $slDistance, 2) : null;

        return [
            'sl_distance'    => $slDistance,
            'tp_distance'    => $tpDistance,
            'rr_ratio'       => $rrRatio,
            'legacy_score'   => $this->calcLegacyScore($plan, $rrRatio),
            'planning_score' => $this->calcPlanningScore($plan),
        ];
    }

    /**
     * New comprehensive planning score (0–100).
     *
     * | Category         | Max | Criteria                                  |
     * |------------------|-----|-------------------------------------------|
     * | Bias             |  10 | Non-neutral / non-not_sure bias            |
     * | Bias Reasons     |  20 | ≥2 reasons = 10 pts; ≥4 = 20 pts          |
     * | HTF Analysis     |  10 | Non-unknown HTF type                       |
     * | LTF Analysis     |  10 | Non-unknown LTF type                       |
     * | Key Levels       |  10 | At least 2 key levels filled               |
     * | Entry Trigger    |  15 | At least 1 trigger selected                |
     * | Invalidation     |  15 | invalidation_rule not empty                |
     * | Risk             |   5 | risk_percent ≤ 2%                          |
     * | Emotion Check    |   5 | emotion_reason = setup_valid               |
     */
    private function calcPlanningScore(TradePlan $plan): int
    {
        $score = 0;

        // ── Bias (10 pts) ──────────────────────────────────────────────────
        $effectiveBias = $plan->market_bias?->value ?? $plan->bias?->value;
        if ($effectiveBias && ! in_array($effectiveBias, [
            TradePlanBias::NOT_SURE->value,
            TradePlanBias::NEUTRAL->value,
        ])) {
            $score += 10;
        }

        // ── Bias Reasons (20 pts) ──────────────────────────────────────────
        $biasReasons = is_array($plan->bias_reasons) ? $plan->bias_reasons : [];
        $reasonCount = count($biasReasons);
        if ($reasonCount >= 4) {
            $score += 20;
        } elseif ($reasonCount >= 2) {
            $score += 10;
        }

        // ── HTF Analysis (10 pts) ──────────────────────────────────────────
        if (! empty($plan->htf_type) && $plan->htf_type !== 'unknown') {
            $score += 10;
        }

        // ── LTF Analysis (10 pts) ──────────────────────────────────────────
        if (! empty($plan->ltf_type) && $plan->ltf_type !== 'unknown') {
            $score += 10;
        }

        // ── Key Levels (10 pts) ────────────────────────────────────────────
        $keyLevels = array_filter([
            $plan->support_level,
            $plan->resistance_level,
            $plan->supply_zone,
            $plan->demand_zone,
            $plan->liquidity_zone,
        ]);
        if (count($keyLevels) >= 2) {
            $score += 10;
        }

        // ── Entry Trigger (15 pts) ─────────────────────────────────────────
        $triggers = [];
        if (is_array($plan->entry_trigger_json)) {
            $triggers = $plan->entry_trigger_json['selected'] ?? [];
        }
        if (! empty($plan->entry_trigger) || ! empty($triggers)) {
            $score += 15;
        }

        // ── Invalidation (15 pts) ──────────────────────────────────────────
        $invalidation = $plan->invalidation_rule ?? $plan->invalidation_reason;
        if (! empty($invalidation)) {
            $score += 15;
        }

        // ── Risk (5 pts) ───────────────────────────────────────────────────
        $riskPercent = (float) $plan->risk_percent;
        if ($riskPercent > 0 && $riskPercent <= 2.0) {
            $score += 5;
        }

        // ── Emotion Check (5 pts) ──────────────────────────────────────────
        if ($plan->emotion_reason === 'setup_valid') {
            $score += 5;
        }

        return min($score, 100);
    }

    /**
     * Legacy score (kept for backward compat with old plans).
     */
    private function calcLegacyScore(TradePlan $plan, ?float $rrRatio): int
    {
        $score = 0;

        if ($rrRatio !== null && $rrRatio >= 2.0) {
            $score += 25;
        }

        $riskPercent = (float) $plan->risk_percent;
        if ($riskPercent > 0 && $riskPercent <= 2.0) {
            $score += 15;
        }

        if (! empty($plan->notes)) {
            $score += 10;
        }

        $invalidation = $plan->invalidation_rule ?? $plan->invalidation_reason;
        if (! empty($invalidation)) {
            $score += 10;
        }

        if (! empty($plan->setup_type)) {
            $score += 10;
        }

        if (! empty($plan->timeframe)) {
            $score += 5;
        }

        if ($plan->bias && $plan->bias !== TradePlanBias::NEUTRAL) {
            $score += 5;
        }

        return min($score, 100);
    }

    /**
     * Sync legacy fields from guided-planner data for backward compat.
     */
    private function syncLegacyFields(TradePlan $plan, array $data): void
    {
        // Sync bias → market_bias if only old field provided
        if (! empty($data['bias']) && empty($data['market_bias'])) {
            $plan->market_bias = $plan->bias;
        }
        // Sync market_bias → bias for legacy reads
        if (! empty($data['market_bias']) && empty($data['bias'])) {
            $plan->bias = $plan->market_bias;
        }

        // Sync invalidation fields
        if (! empty($data['invalidation_rule']) && empty($data['invalidation_reason'])) {
            $plan->invalidation_reason = $plan->invalidation_rule;
        }
    }
}
