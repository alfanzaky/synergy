<?php

namespace Tests\Unit;

use App\Services\TimeMetricsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class TimeMetricsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'array']);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Cache::flush();
        Mockery::close();

        parent::tearDown();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_get_time_metrics_returns_empty_metrics_when_no_closed_trades_exist(): void
    {
        $tradeModel = Mockery::mock('alias:App\Models\Trade');
        $baseQuery = Mockery::mock();

        $tradeModel->shouldReceive('where')
            ->once()
            ->with('user_id', 7)
            ->andReturn($baseQuery);

        $baseQuery->shouldReceive('when')
            ->once()
            ->with(null, Mockery::type('callable'))
            ->andReturnSelf();
        $baseQuery->shouldReceive('where')
            ->once()
            ->with('status', 'closed')
            ->andReturnSelf();
        $baseQuery->shouldReceive('whereNotNull')
            ->once()
            ->with('opened_at')
            ->andReturnSelf();
        $baseQuery->shouldReceive('whereNotNull')
            ->once()
            ->with('closed_at')
            ->andReturnSelf();
        $baseQuery->shouldReceive('whereBetween')
            ->once()
            ->with('closed_at', Mockery::type('array'))
            ->andReturnSelf();
        $baseQuery->shouldReceive('get')
            ->once()
            ->andReturn(collect());

        $metrics = (new TimeMetricsService)->getTimeMetrics(7);

        $this->assertSame(0, $metrics['winRateByDuration'][0]['value']);
        $this->assertSame(0, $metrics['winRateByDuration'][1]['value']);
        $this->assertSame('0s', $metrics['avgHoldTimeByResult'][0]['value']);
        $this->assertSame('0s', $metrics['avgHoldTimeByResult'][1]['value']);
        $this->assertSame(array_fill(0, 24, 0), $metrics['hourOfDay']['trades']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_get_time_metrics_formats_duration_groups_without_crashing(): void
    {
        $tradeModel = Mockery::mock('alias:App\Models\Trade');
        $baseQuery = Mockery::mock();

        $tradeModel->shouldReceive('where')
            ->once()
            ->with('user_id', 99)
            ->andReturn($baseQuery);

        $this->expectBaseTradesQuery($baseQuery, collect([
            $this->makeTrade(125.50, 'buy', '2026-05-11 09:00:00', '2026-05-11 09:30:00'),
            $this->makeTrade(-40.00, 'sell', '2026-05-12 10:00:00', '2026-05-12 10:10:00'),
        ]));

        $metrics = (new TimeMetricsService)->getTimeMetrics(99);

        $this->assertSame(50, $metrics['winRateByDuration'][0]['value']);
        $this->assertSame(0, $metrics['winRateByDuration'][1]['value']);
        $this->assertSame('30m', $metrics['avgHoldTimeByResult'][0]['value']);
        $this->assertSame('10m', $metrics['avgHoldTimeByResult'][1]['value']);
        $this->assertSame('30m', $metrics['avgHoldTimeBySide'][0]['value']);
        $this->assertSame('10m', $metrics['avgHoldTimeBySide'][1]['value']);
        $this->assertSame(1, $metrics['dayOfWeek']['trades'][0]);
        $this->assertSame(1, $metrics['dayOfWeek']['trades'][1]);
        $this->assertSame(1, $metrics['hourOfDay']['trades'][9]);
        $this->assertSame(100.0, $metrics['hourOfDay']['winRate'][9]);
        $this->assertSame(0.0, $metrics['hourOfDay']['winRate'][10]);
    }

    public function test_scalar_trade_groups_are_treated_as_empty_for_count_and_duration_calculations(): void
    {
        $service = new class extends TimeMetricsService
        {
            public function publicCountTradeGroup(mixed $group): int
            {
                return $this->countTradeGroup($group);
            }

            public function publicCalculateWinRate(mixed $group): int
            {
                return $this->calculateWinRate($group);
            }

            public function publicAverageDurationSeconds(mixed $group): int
            {
                return $this->averageDurationSeconds($group);
            }
        };

        $this->assertSame(0, $service->publicCountTradeGroup(3));
        $this->assertSame(0, $service->publicCalculateWinRate(3));
        $this->assertSame(0, $service->publicAverageDurationSeconds(3));
    }

    private function expectBaseTradesQuery(object $query, Collection $result): void
    {
        $query->shouldReceive('when')
            ->once()
            ->with(null, Mockery::type('callable'))
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with('status', 'closed')
            ->andReturnSelf();
        $query->shouldReceive('whereNotNull')
            ->once()
            ->with('opened_at')
            ->andReturnSelf();
        $query->shouldReceive('whereNotNull')
            ->once()
            ->with('closed_at')
            ->andReturnSelf();
        $query->shouldReceive('whereBetween')
            ->once()
            ->with('closed_at', Mockery::type('array'))
            ->andReturnSelf();
        $query->shouldReceive('get')
            ->once()
            ->andReturn($result);
    }

    private function expectDayOfWeekQuery(object $query, Collection $result): void
    {
        $query->shouldReceive('when')
            ->once()
            ->with(null, Mockery::type('callable'))
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with('status', 'closed')
            ->andReturnSelf();
        $query->shouldReceive('selectRaw')
            ->once()
            ->with(Mockery::pattern('/DAYOFWEEK\(opened_at\)/'))
            ->andReturnSelf();
        $query->shouldReceive('groupBy')
            ->once()
            ->with('dow')
            ->andReturnSelf();
        $query->shouldReceive('orderBy')
            ->once()
            ->with('dow')
            ->andReturnSelf();
        $query->shouldReceive('get')
            ->once()
            ->andReturn($result);
    }

    private function expectHourOfDayQuery(object $query, Collection $result): void
    {
        $query->shouldReceive('when')
            ->once()
            ->with(null, Mockery::type('callable'))
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with('status', 'closed')
            ->andReturnSelf();
        $query->shouldReceive('selectRaw')
            ->once()
            ->with(Mockery::pattern('/HOUR\(opened_at\)\s+as hour/i'))
            ->andReturnSelf();
        $query->shouldReceive('groupBy')
            ->once()
            ->with('hour')
            ->andReturnSelf();
        $query->shouldReceive('get')
            ->once()
            ->andReturn($result);
    }

    private function makeTrade(float $profitLoss, string $type, string $openedAt, string $closedAt): object
    {
        return (object) [
            'profit_loss' => $profitLoss,
            'type' => $type,
            'opened_at' => Carbon::parse($openedAt),
            'closed_at' => Carbon::parse($closedAt),
        ];
    }
}
