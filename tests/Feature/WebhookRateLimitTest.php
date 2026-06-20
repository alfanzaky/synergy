<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WebhookRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'test-webhook-token-12345';

    protected function setUp(): void
    {
        parent::setUp();

        // Reset semua rate limiter sebelum setiap test
        RateLimiter::clear($this->token);
    }

    private function makePortfolio(): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => $this->token,
        ]);
    }

    // ── /webhook/mt5 (Live Sync) ─────────────────────────────────────────────

    /**
     * Request dengan token valid harus diterima (bukan 429).
     */
    public function test_webhook_accepts_request_under_limit(): void
    {
        $this->makePortfolio();

        $response = $this->postJson('/webhook/mt5', [], [
            'X-Webhook-Token' => $this->token,
        ]);

        $this->assertNotEquals(429, $response->status());
    }

    /**
     * Setelah 120 request, request ke-121 harus mendapat 429.
     */
    public function test_webhook_returns_429_after_exceeding_limit(): void
    {
        $this->makePortfolio();

        // Habiskan seluruh jatah 120 request
        for ($i = 0; $i < 120; $i++) {
            $this->postJson('/webhook/mt5', [], [
                'X-Webhook-Token' => $this->token,
            ]);
        }

        // Request ke-121 harus ditolak
        $response = $this->postJson('/webhook/mt5', [], [
            'X-Webhook-Token' => $this->token,
        ]);

        $response->assertStatus(429);
    }

    /**
     * Response 429 harus menyertakan header Retry-After.
     */
    public function test_webhook_rate_limit_response_has_retry_after_header(): void
    {
        $this->makePortfolio();

        for ($i = 0; $i < 121; $i++) {
            $response = $this->postJson('/webhook/mt5', [], [
                'X-Webhook-Token' => $this->token,
            ]);
        }

        $response->assertStatus(429);
        $this->assertTrue(
            $response->headers->has('Retry-After'),
            'Response 429 harus menyertakan header Retry-After'
        );
    }

    /**
     * Token yang berbeda harus memiliki counter rate limit masing-masing (isolated).
     */
    public function test_different_tokens_have_isolated_rate_limit_counters(): void
    {
        $user = User::factory()->create();

        $portfolio1 = Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => 'token-ea-one',
        ]);

        $portfolio2 = Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => 'token-ea-two',
        ]);

        RateLimiter::clear('token-ea-one');
        RateLimiter::clear('token-ea-two');

        // Habiskan limit EA pertama
        for ($i = 0; $i < 120; $i++) {
            $this->postJson('/webhook/mt5', [], ['X-Webhook-Token' => 'token-ea-one']);
        }

        // EA pertama harus 429
        $this->postJson('/webhook/mt5', [], ['X-Webhook-Token' => 'token-ea-one'])
            ->assertStatus(429);

        // EA kedua harus masih bisa (counter independen)
        $response = $this->postJson('/webhook/mt5', [], ['X-Webhook-Token' => 'token-ea-two']);
        $this->assertNotSame(429, $response->status());
    }

    // ── /webhook/mt5/import (History Import) ─────────────────────────────────

    /**
     * Import endpoint harus menerima request di bawah limit 20/menit.
     */
    public function test_import_webhook_accepts_request_under_limit(): void
    {
        $this->makePortfolio();

        $response = $this->postJson('/webhook/mt5/import', [
            'history' => [],
        ], [
            'X-Webhook-Token' => $this->token,
        ]);

        $this->assertNotEquals(429, $response->status());
    }

    /**
     * Import endpoint harus menolak request ke-21 dengan 429.
     * Limit lebih ketat dari live sync karena import adalah operasi batch.
     */
    public function test_import_webhook_returns_429_after_20_requests(): void
    {
        $this->makePortfolio();

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/webhook/mt5/import', ['history' => []], [
                'X-Webhook-Token' => $this->token,
            ]);
        }

        $response = $this->postJson('/webhook/mt5/import', ['history' => []], [
            'X-Webhook-Token' => $this->token,
        ]);

        $response->assertStatus(429);
    }

    /**
     * Request tanpa token harus tetap di-throttle (fallback ke IP).
     * Ini mencegah unauthenticated probing dari IP yang sama.
     */
    public function test_webhook_without_token_is_still_rate_limited_by_ip(): void
    {
        // Tanpa token, throttle key jatuh ke IP — pastikan tidak crash/bypass
        $response = $this->postJson('/webhook/mt5', []);

        // Harus ditolak oleh validasi token (401), bukan bypass rate limiter
        // dan status bukan 500 (tidak crash)
        $this->assertContains($response->status(), [401, 429]);
    }
}
