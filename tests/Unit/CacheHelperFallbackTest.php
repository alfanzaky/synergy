<?php

namespace Tests\Unit;

use App\Helpers\CacheHelper;
use App\Services\AnalyticsService;
use App\Services\TimeMetricsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * CacheHelperFallbackTest
 *
 * Verifies CacheHelper::flushTags() behaviour on tagless drivers (array/file).
 * In CI and unit tests, CACHE_STORE=array which does NOT support tags.
 * All tests in this class run under that driver explicitly.
 */
class CacheHelperFallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Ensure we use the tagless array driver (same as CI/phpunit.xml)
        config(['cache.default' => 'array']);
    }

    // ──────────────────────────────────────────────────────────
    // CacheHelper::flushTags — core behaviour
    // ──────────────────────────────────────────────────────────

    public function test_flush_tags_forgets_fallback_keys_when_driver_has_no_tag_support(): void
    {
        // Seed two explicit keys into the array cache
        Cache::put('test_key_alpha', 'value_alpha', 300);
        Cache::put('test_key_beta', 'value_beta', 300);

        $this->assertNotNull(Cache::get('test_key_alpha'));
        $this->assertNotNull(Cache::get('test_key_beta'));

        // Flush via tag (no-op on array) + fallback keys
        CacheHelper::flushTags(
            ['some_tag'],
            ['test_key_alpha', 'test_key_beta']
        );

        $this->assertNull(Cache::get('test_key_alpha'), 'Fallback key alpha should be forgotten');
        $this->assertNull(Cache::get('test_key_beta'), 'Fallback key beta should be forgotten');
    }

    public function test_flush_tags_logs_warning_when_no_fallback_keys_and_driver_has_no_tags(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->with(
                'Cache tags not supported by current driver. Cache flush skipped.',
                \Mockery::subset(['driver' => 'array'])
            );

        CacheHelper::flushTags(['some_tag']); // no fallback keys → warning
    }

    public function test_flush_tags_does_not_log_warning_when_fallback_keys_are_provided(): void
    {
        Log::shouldReceive('warning')->never();

        CacheHelper::flushTags(['some_tag'], ['any_key']);
    }

    public function test_flush_tags_is_idempotent_for_missing_keys(): void
    {
        // Should not throw even if the keys don't exist
        CacheHelper::flushTags(['tag'], ['non_existent_key_1', 'non_existent_key_2']);
        $this->assertTrue(true); // if we reach here, no exception was thrown
    }

    // ──────────────────────────────────────────────────────────
    // AnalyticsService::clearCache — deterministic fallback keys
    // ──────────────────────────────────────────────────────────

    public function test_analytics_clear_cache_removes_daily_pnl_keys_on_array_driver(): void
    {
        $userId = 99;

        // Seed the exact keys that clearCache() should forget
        Cache::put("user_{$userId}_daily_pnl_7d", ['labels' => [], 'data' => []], 300);
        Cache::put("user_{$userId}_daily_pnl_30d", ['labels' => [], 'data' => []], 300);
        Cache::put("user_{$userId}_basic_analytics_free", ['total_trades' => 5], 300);
        Cache::put("user_{$userId}_basic_analytics_pro", ['total_trades' => 5], 300);

        $this->assertNotNull(Cache::get("user_{$userId}_daily_pnl_7d"));
        $this->assertNotNull(Cache::get("user_{$userId}_daily_pnl_30d"));

        $service = app(AnalyticsService::class);
        $service->clearCache($userId);

        $this->assertNull(Cache::get("user_{$userId}_daily_pnl_7d"), '7d pnl should be cleared');
        $this->assertNull(Cache::get("user_{$userId}_daily_pnl_30d"), '30d pnl should be cleared');
        $this->assertNull(Cache::get("user_{$userId}_basic_analytics_free"), 'free analytics should be cleared');
        $this->assertNull(Cache::get("user_{$userId}_basic_analytics_pro"), 'pro analytics should be cleared');
    }

    // ──────────────────────────────────────────────────────────
    // TimeMetricsService::clearCache — deterministic fallback key
    // ──────────────────────────────────────────────────────────

    public function test_time_metrics_clear_cache_removes_base_key_on_array_driver(): void
    {
        $userId = 77;

        Cache::put("user_{$userId}_time_metrics", ['winRateByDuration' => []], 300);
        $this->assertNotNull(Cache::get("user_{$userId}_time_metrics"));

        $service = app(TimeMetricsService::class);
        $service->clearCache($userId);

        $this->assertNull(Cache::get("user_{$userId}_time_metrics"), 'Time metrics key should be cleared');
    }

    // ──────────────────────────────────────────────────────────
    // CacheHelper::supportsTags — driver detection
    // ──────────────────────────────────────────────────────────

    public function test_supports_tags_returns_false_for_array_driver(): void
    {
        config(['cache.default' => 'array']);
        $this->assertFalse(CacheHelper::supportsTags());
    }

    public function test_supports_tags_returns_false_for_file_driver(): void
    {
        config(['cache.default' => 'file']);
        $this->assertFalse(CacheHelper::supportsTags());
    }

    public function test_supports_tags_returns_true_for_redis_driver(): void
    {
        config(['cache.default' => 'redis']);
        $this->assertTrue(CacheHelper::supportsTags());
    }

    public function test_supports_tags_returns_true_for_memcached_driver(): void
    {
        config(['cache.default' => 'memcached']);
        $this->assertTrue(CacheHelper::supportsTags());
    }
}
