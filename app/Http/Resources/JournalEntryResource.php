<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class JournalEntryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'trade_id' => $this->trade_id,
            'entry_date' => $this->entry_date->format('Y-m-d'),
            'title' => $this->title,
            'content' => $this->content,
            'screenshot_url' => $this->screenshot_path ? Storage::url($this->screenshot_path) : null,
            'type' => $this->type ?? 'trade_review',
            'setup_type' => $this->setup_type,
            'session' => $this->session,
            'market_condition' => $this->market_condition,
            'market_bias' => $this->market_bias,
            'trading_plan' => $this->trading_plan,
            'emotion' => $this->emotion,
            'mistake_tags' => $this->mistake_tags ?? [],
            'discipline_score' => $this->discipline_score,
            'followed_plan' => $this->followed_plan,
            'respected_risk' => $this->respected_risk,
            'overtraded' => (bool) $this->overtraded,
            'revenge_traded' => (bool) $this->revenge_traded,
            'net_pnl' => $this->net_pnl,
            'total_trades' => $this->total_trades,
            'lesson' => $this->lesson,
            'tomorrow_focus' => $this->tomorrow_focus,
            'trade' => new TradeResource($this->whenLoaded('trade')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
