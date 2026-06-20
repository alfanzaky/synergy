# ROADMAP

This roadmap is based on the current Synergy codebase as audited on May 15, 2026.
It focuses on stabilizing what already exists in the Laravel + Inertia + Vue architecture.

## Suggested Phases

- `Phase 1`: Close correctness, authorization, and test-environment gaps first.
- `Phase 2`: Stabilize MT5 sync behavior and portfolio/trade invariants.
- `Phase 3`: Fix caching and dashboard consistency issues.
- `Phase 4`: Consolidate incomplete or duplicated UX flows.
- `Phase 5`: Improve maintainability, scheduling, and onboarding.

## Completed Since This Audit

- `Completed on May 15, 2026`: The `TimeMetricsService` runtime error (`Call to a member function count() on int`) was fixed and covered by `tests/Unit/TimeMetricsServiceTest.php`.
- `Completed on May 15, 2026`: Manual trade creation now uses one canonical payload contract across the modal and dedicated page, and is covered by `tests/Feature/TradeCreationFlowTest.php`.
- `Completed on May 15, 2026`: Ownership scoping for trade creation and journal trade-linking was fixed and covered by `tests/Feature/TradeJournalOwnershipScopingTest.php`.
- `Completed on May 23, 2026`: Phase 1 stabilization complete. Item 2.1 (test coverage for TradeController lifecycle, PortfolioController, DashboardController, BalanceMutationService) covered by `TradeLifecycleTest`, `PortfolioControllerTest`, `DashboardControllerTest`, `BalanceMutationServiceTest`. Item 2.2 (MT5 test drift) verified — existing `SyncServiceTest` and `MT5DataStreamedBroadcastTest` still match current architecture, no rewrite needed. Item 2.3 (test environment) already stable. Item 7.1 (request-layer ownership scoping) hardened: `SwitchPortfolioRequest` now scopes `portfolio_id` to authenticated user, `UpdatePortfolioRequest` created and wired into `PortfolioController`. Bonus fix: `CloseTradeRequest` and `UpdateTradeRequest` had a bug comparing `TradeStatus` enum to a raw string — fixed to use `$trade->isOpen()`. Full suite: 133 tests, 881 assertions, all green.

## 1. Stability and correctness

### 1.1 Manual trade creation flow regression guard
- `Status`: `completed on May 15, 2026`
- `Problem`: This was fixed during Phase 1. `TradeController@create` now renders a real `Trade/Create.vue` page, and the modal/page share one canonical manual trade payload via a shared form component. Keep this item as a regression guard so future UI work does not reintroduce payload drift.
- `Why it matters`: Manual trade entry is a core workflow, so regression coverage is still important even after the Phase 1 fix.
- `Files likely involved`: `app/Http/Controllers/Trade/TradeController.php`, `app/Http/Requests/Trade/StoreTradeRequest.php`, `resources/js/Components/Domain/Trade/AddTradeModal.vue`, `resources/js/Components/Domain/Trade/ManualTradeForm.vue`, `resources/js/Pages/Trade/Create.vue`, `tests/Feature/TradeCreationFlowTest.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Preserve focused feature tests for `GET /trades/create`, valid and invalid `POST /trades`, and route smoke tests for trade entry points.
- `Suggested implementation order`: `Completed`

### 1.2 Legacy MetaApi sync path has drifted from the current MT5 webhook architecture
- `Problem`: `BrokerController`, `MetaApiService`, and `SyncBrokerTradesJob` implement a separate broker sync path that bypasses the newer `MetaTrader\\SyncService` flow. This path also performs direct balance/status updates and the controller dispatches `SyncBrokerTradesJob` with an argument even though the job constructor takes no arguments.
- `Why it matters`: Two competing sync architectures make behavior harder to reason about and increase the chance of silent balance drift, inconsistent live state, or broken legacy routes.
- `Files likely involved`: `app/Http/Controllers/Broker/BrokerController.php`, `app/Jobs/SyncBrokerTradesJob.php`, `app/Services/MetaApiService.php`, `routes/web.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Feature tests for broker connect and sync endpoints; unit or feature tests for `SyncBrokerTradesJob`; regression tests proving balance/status changes follow the current sanctioned sync path.
- `Suggested implementation order`: `Phase 2` → `Completed on May 23, 2026` (deprecated BrokerController + SyncBrokerTradesJob; fixed dispatch() bug; routed balance write through BalanceMutationService::overwriteFromBroker())

### 1.3 MT5 history import logic is duplicated in a controller instead of staying in the domain sync services
- `Problem`: `HistoryImportController` contains large batch-processing logic that overlaps with `MetaTrader\\HistorySyncService`, including deal parsing, idempotency handling, broker transaction recording, and post-import healing.
- `Why it matters`: Duplicate sync rules drift over time. Fixing one path but not the other can create different outcomes for the same MT5 history data.
- `Files likely involved`: `app/Http/Controllers/Webhook/HistoryImportController.php`, `app/Services/MetaTrader/HistorySyncService.php`, `app/Services/MetaTrader/SyncService.php`, `app/Services/BalanceMutationService.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Feature tests for history import batch limits, idempotency, cold-start closed trades, existing open-trade closure, and broker transaction import.
- `Suggested implementation order`: `Phase 2` → `Completed on May 23, 2026` (created HistoryImportService; HistoryImportController is now a thin adapter; 11 feature tests cover all import paths)

## 2. Test coverage

### 2.1 Critical business flows still have little or no direct test coverage
- `Problem`: Current tests focus mostly on auth, watchlists, webhook rate limits, MT5 payload jobs, and one symbol resolver. There is no focused coverage for `TradeController`, `PortfolioController`, `DashboardController`, `JournalController`, `BalanceMutationService`, `AnalyticsService`, or `TimeMetricsService`.
- `Why it matters`: The least-tested areas are also the areas with business rules, financial effects, and user-owned resources.
- `Files likely involved`: `tests/Feature`, `tests/Unit`, plus the controllers and services above.
- `Risk level`: `high`
- `Suggested test coverage`: Add domain feature tests for trade, portfolio, dashboard, and journal flows; add unit tests for balance mutation, analytics, time metrics, and cache invalidation behavior.
- `Suggested implementation order`: `Phase 1` → `Completed on May 23, 2026`

### 2.2 MT5 test files no longer match the current sync implementation
- `Problem`: `tests/Feature/Feature/MetaTrader/SyncServiceTest.php` still targets methods like `syncPortfolioBalance`, `syncOpenPositions`, `processHistoryDeals`, and `recordBrokerTransaction`, but the current `SyncService` exposes a unified `sync()` flow with specialized sub-services. `MT5DataStreamedBroadcastTest` also still asserts the old unpartitioned channel shape.
- `Why it matters`: Refactor drift in tests creates false confidence and makes future MT5 changes harder to verify safely.
- `Files likely involved`: `tests/Feature/Feature/MetaTrader/SyncServiceTest.php`, `tests/Feature/MT5DataStreamedBroadcastTest.php`, `app/Services/MetaTrader/SyncService.php`, `app/Services/MetaTrader/AccountSyncService.php`, `app/Services/MetaTrader/PositionSyncService.php`, `app/Services/MetaTrader/HistorySyncService.php`, `app/Events/MT5DataStreamed.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Rewrite MT5 tests around the current `sync()` contract, split coverage per sub-service, and assert current broadcast channel/type behavior.
- `Suggested implementation order`: `Phase 1` → `Completed on May 23, 2026` (verified — tests match current architecture, no rewrite needed)

### 2.3 The test environment is brittle and currently assumes a live MySQL test database
- `Problem`: `phpunit.xml` is pinned to MySQL credentials for `synergy_test`. A targeted run of `tests/Feature/Feature/MetaTrader/SyncServiceTest.php` failed during database connection before reaching assertions.
- `Why it matters`: Contributors and CI can be blocked before they even reach application logic, which slows every stabilization effort.
- `Files likely involved`: `phpunit.xml`, `docs/GETTING_STARTED.md`, `composer.json`.
- `Risk level`: `medium`
- `Suggested test coverage`: A minimal test-environment smoke check and a documented local/CI bootstrap path; once stable, rerun targeted suites before broader MT5 refactors.
- `Suggested implementation order`: `Phase 1` → `Completed on May 23, 2026` (verified — already stable, no changes needed)

## 3. MT5 sync reliability

### 3.1 Financial snapshot broadcasting does not currently follow the same after-commit rule as the rest of MT5 sync
- `Problem`: `PortfolioFinancialSnapshotUpdated` is `ShouldBroadcastNow` and is emitted from `Portfolio::recordFinancialSnapshot()` inside transactional flows. At the same time, `MetaTrader\\SyncService` explicitly uses `DB::afterCommit()` for other stateful MT5 broadcasts.
- `Why it matters`: The frontend can observe balance/equity updates before the transaction is fully committed, which weakens the sync guarantees the newer MT5 pipeline is trying to enforce.
- `Files likely involved`: `app/Models/Portfolio.php`, `app/Events/PortfolioFinancialSnapshotUpdated.php`, `app/Services/BalanceMutationService.php`, `app/Services/MetaTrader/AccountSyncService.php`, `app/Services/MetaTrader/SyncService.php`, `resources/js/Composables/useSidebar.js`.
- `Risk level`: `high`
- `Suggested test coverage`: Transaction rollback tests, after-commit ordering tests, and event contract tests for sidebar financial updates.
- `Suggested implementation order`: `Phase 2` → `Completed on May 23, 2026` (PortfolioFinancialSnapshotUpdated changed to ShouldBroadcast; event() wrapped in DB::afterCommit() in Portfolio::recordFinancialSnapshot())

### 3.2 MT5 maintenance schedule is easy to miss in code and docs
- `Problem`: Scheduler registration does exist in `bootstrap/app.php`, but it is easy to miss because `routes/console.php` still looks empty and there is no dedicated test or onboarding documentation that locks this operational contract down.
- `Why it matters`: The commands are no longer purely manual, but contributors can still miss the fact that symbol syncs, orphan MT5 cleanup, and balance healing are part of the scheduled runtime behavior.
- `Files likely involved`: `bootstrap/app.php`, `app/Console/Commands/HealPortfolioBalance.php`, `app/Console/Commands/CleanOrphanMt5Payloads.php`, `docs/GETTING_STARTED.md`, `docs/ARCHITECTURE.md`.
- `Risk level`: `medium`
- `Suggested test coverage`: Console command smoke tests and scheduler registration tests that lock down the current scheduled behavior.
- `Suggested implementation order`: `Phase 5`

### 3.3 The MT5 channel contract needs one stable, tested source of truth
- `Problem`: The current event class broadcasts on partitioned channels like `portfolio-{id}-{type}`, and `useMt5.js` listens accordingly. Existing tests still assert older channel expectations.
- `Why it matters`: Live updates are easy to break during refactors unless the current channel contract is locked down in tests.
- `Files likely involved`: `app/Events/MT5DataStreamed.php`, `routes/channels.php`, `resources/js/Composables/useMt5.js`, `tests/Feature/MT5DataStreamedBroadcastTest.php`.
- `Risk level`: `medium`
- `Suggested test coverage`: Event contract tests for channel name, broadcast name, payload shape, and all supported MT5 data types.
- `Suggested implementation order`: `Phase 2` → `Completed on May 23, 2026` (MT5EventContractTest locks down channel names, broadcast names, payload shapes for both MT5DataStreamed and PortfolioFinancialSnapshotUpdated)

## 4. Portfolio and trade lifecycle safety

### 4.1 Ownership scoping regression guard for trade and journal write flows
- `Status`: `completed on May 15, 2026`
- `Problem`: This Phase 1 issue was fixed for the primary trade/journal write paths. `StoreTradeRequest`, `TradeController@store`, `StoreJournalRequest`, and `UpdateJournalRequest` now scope or authorize ownership correctly. Keep this item as a regression guard for future write flows.
- `Why it matters`: These write paths affect user-owned financial records, so ownership regressions remain high impact even after the initial fix.
- `Files likely involved`: `app/Http/Requests/Trade/StoreTradeRequest.php`, `app/Http/Controllers/Trade/TradeController.php`, `app/Http/Requests/Journal/StoreJournalRequest.php`, `app/Http/Requests/Journal/UpdateJournalRequest.php`, `tests/Feature/TradeJournalOwnershipScopingTest.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Preserve focused feature tests that reject other users’ `portfolio_id` and `trade_id` values, plus authorization tests for any new create/update flows.
- `Suggested implementation order`: `Completed`

### 4.2 Balance healing still ignores deposits and withdrawals
- `Problem`: `BalanceMutationService::heal()` recalculates manual balance from closed trade PnL only and still contains a TODO for integrating deposit/withdrawal behavior.
- `Why it matters`: A healing pass can produce a deterministic but wrong balance whenever broker transactions are part of the portfolio history.
- `Files likely involved`: `app/Services/BalanceMutationService.php`, `app/Models/BrokerTransaction.php`, `app/Http/Controllers/Broker/BrokerTransactionController.php`, `app/Http/Controllers/Webhook/HistoryImportController.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Unit tests for manual portfolios with deposits, withdrawals, and closed trades; regression tests for post-import healing.
- `Suggested implementation order`: `Phase 2` → `Completed on May 23, 2026` (heal() now includes broker_transactions: balance = closed_pnl + deposits - withdrawals; 3 new unit tests)

### 4.3 Direct balance writes still exist outside the preferred mutation path
- `Problem`: The codebase still contains direct balance updates in legacy sync code and service flows, even though `BalanceMutationService` and `Portfolio::updateEquityFromBroker()` are meant to centralize financial state changes.
- `Why it matters`: The more write paths exist, the easier it becomes to bypass lock ordering, snapshots, and cache invalidation.
- `Files likely involved`: `app/Jobs/SyncBrokerTradesJob.php`, `app/Services/MetaTrader/AccountSyncService.php`, `app/Services/BalanceMutationService.php`, `app/Models/Portfolio.php`.
- `Risk level`: `medium`
- `Suggested test coverage`: Service tests proving supported manual and broker flows mutate balance/equity only through sanctioned APIs.
- `Suggested implementation order`: `Phase 3` → `Completed on May 23, 2026` (architecture guard in tests/Architecture/NoDirectPortfolioBalanceWritesTest.php catches any future rogue write; credit write in AccountSyncService documented as intentional; no rogue writes found)

### 4.4 MT5 sync logic is duplicated across HistorySyncService and HistoryImportService
- `Problem`: Deal classification, field extraction, and cold-start row building existed independently in both services.
- `Why it matters`: Any fix to deal logic (entry direction handling, type mapping, PnL calculation) had to be replicated in two places. HistoryImportService also had a correctness bug where entry_price was always 0 for cold-start deals.
- `Files involved`: `app/Services/MetaTrader/HistoryDealProcessor.php` [NEW], `app/Services/MetaTrader/HistorySyncService.php`, `app/Services/MetaTrader/HistoryImportService.php`, `app/Listeners/InvalidateTradeAnalyticsCache.php` [NEW], `app/Listeners/RecalculatePortfolioBalance.php` [deprecated alias], `app/Http/Controllers/Broker/BrokerController.php`, `app/Jobs/SyncBrokerTradesJob.php`, `config/app.php`.
- `Suggested implementation order`: `Phase 4` → `Completed on May 23, 2026`
  - `HistoryDealProcessor` extracted; `entry_price` gap fixed in `HistoryImportService` via Pass 0 entry map
  - `BrokerController` + `SyncBrokerTradesJob` disabled by default via `ENABLE_LEGACY_METAAPI` env flag
  - `config/app.php` now registers `enable_legacy_metaapi` reading `ENABLE_LEGACY_METAAPI` from `.env` (without this key, the env variable had no effect)
  - `RecalculatePortfolioBalance` renamed to `InvalidateTradeAnalyticsCache` with backward-compatible deprecated alias for in-flight queue jobs
  - 29 new tests: `HistoryDealProcessorTest` (20), `HistorySyncBehaviourParityTest` (9, including config key existence assertion)
  - Final suite: **209 tests, 1100 assertions — all green**


### 4.5 Trade Planner — pre-trade planning foundation
- `Problem`: No structured way to document setup rationale, risk parameters, and execution intent before entering a trade.
- `Why it matters`: Pre-trade discipline (R:R validation, invalidation criteria, bias documentation) reduces impulsive trading and enables post-trade analysis.
- `Files involved`: `app/Models/TradePlan.php` [NEW], `app/Enums/TradePlanStatus.php` [NEW], `app/Enums/TradePlanBias.php` [NEW], `database/migrations/2026_05_23_create_trade_plans_table.php` [NEW], `app/Policies/TradePlanPolicy.php` [NEW], `app/Http/Requests/TradePlan/StoreTradePlanRequest.php` [NEW], `app/Http/Requests/TradePlan/UpdateTradePlanRequest.php` [NEW], `app/Services/Trading/TradePlanService.php` [NEW], `app/Http/Controllers/TradePlanController.php` [NEW], `database/factories/TradePlanFactory.php` [NEW], `routes/web.php`.
- `Suggested implementation order`: `Phase 5` → `Completed on May 23, 2026`
  - `TradePlan` model with soft deletes, enum casts for `status` and `bias`, relationships to `User`, `Portfolio`, `Trade`
  - `TradePlanService::calculateMetrics()` computes `rr_ratio` and a 0–100 quality `score` on every create/update
  - `TradePlanPolicy` enforces lifecycle guards: executed plans are immutable; only draft/planned plans can be cancelled
  - 6 REST routes under `/trade-plans` returning JSON (Inertia page deferred to Phase 6 UI work)
  - 14 feature tests covering create, authorization, normalization, RR/score calculation, update guards, cancel, delete
  - Final suite: **223 tests, 1125 assertions — all green**

### 5.1 Cache invalidation silently weakens on cache drivers without tag support
- `Problem`: `CacheHelper::flushTags()` only clears explicit fallback keys when they are provided. Several callers, including `AnalyticsService::clearCache()`, `TimeMetricsService::clearCache()`, and `WatchlistService::flushUserCache()`, rely on tags alone.
- `Why it matters`: In local or test environments using drivers like `array` or `file`, stale dashboard, watchlist, or analytics data can persist even when the code believes cache was cleared.
- `Files likely involved`: `app/Helpers/CacheHelper.php`, `app/Services/AnalyticsService.php`, `app/Services/TimeMetricsService.php`, `app/Services/WatchlistService.php`, `app/Listeners/RecalculatePortfolioBalance.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Unit tests for tagless cache drivers, plus feature tests that verify trade updates invalidate dashboard analytics and watchlist-related cache.
- `Suggested implementation order`: `Phase 3` → `Completed on May 23, 2026` (AnalyticsService::clearCache() and TimeMetricsService::clearCache() now pass deterministic fallback keys to CacheHelper::flushTags(); 14 new tests cover tagless driver behaviour and cache invalidation via RecalculatePortfolioBalance listener)

### 5.2 Dashboard numbers are sourced from multiple layers that can drift from each other
- `Problem`: The app mixes shared `currentPortfolio` props, cached dashboard summary data, deferred analytics payloads, and live `financial.snapshot` sidebar updates.
- `Why it matters`: Users can see different balance/equity values across the sidebar, dashboard cards, and live MT5 state unless refresh and event boundaries are made more explicit.
- `Files likely involved`: `app/Http/Middleware/HandleInertiaRequests.php`, `app/Http/Controllers/Dashboard/DashboardController.php`, `app/Services/PortfolioService.php`, `app/Events/PortfolioFinancialSnapshotUpdated.php`, `resources/js/Composables/useSidebar.js`, `resources/js/Pages/Dashboard/Dashboard.vue`.
- `Risk level`: `medium`
- `Suggested test coverage`: Feature tests for dashboard props after trade close and after MT5 sync; event contract tests for live portfolio updates.
- `Suggested implementation order`: `Phase 3`

### 5.3 Analytics and resource formatting need regression coverage for boundary cases
- `Status update`: `The TimeMetricsService runtime crash on integer/count inputs was fixed and unit-tested on May 15, 2026. The broader boundary-case coverage in analytics and resources is still open.`
- `Problem`: Analytics, calendar, and time-metrics services rely on date aggregation and timezone conversion, while some resource formatters treat falsy numeric values as null.
- `Why it matters`: Break-even trades, zero-fee trades, and day-boundary cases are easy to regress without obvious runtime errors.
- `Files likely involved`: `app/Services/AnalyticsService.php`, `app/Services/CalendarService.php`, `app/Services/TimeMetricsService.php`, `app/Http/Resources/TradeResource.php`, `app/Http/Resources/DashboardSummaryResource.php`.
- `Risk level`: `medium`
- `Suggested test coverage`: Unit tests for zero PnL, zero fee, empty-state analytics, and timezone/date-range boundary cases.
- `Suggested implementation order`: `Phase 4`

## 6. Frontend UX polish

### 6.1 MT5 setup is duplicated across the sync page and portfolio connection page
- `Problem`: `/sync` and `Portfolio/Show` both present MT5 onboarding/setup flows, but they use different components, token handling patterns, and polling logic.
- `Why it matters`: MT5 setup changes must be made twice, and users may receive different instructions depending on where they enter the flow.
- `Files likely involved`: `app/Http/Controllers/Sync/SyncController.php`, `resources/js/Pages/Sync/Index.vue`, `resources/js/Pages/Portfolio/Show.vue`, `resources/js/Pages/Portfolio/Partials/PortfolioConnection.vue`, `resources/js/Composables/usePortfolioShow.js`.
- `Risk level`: `medium`
- `Suggested test coverage`: Feature tests for both pages’ props and status polling endpoints; route smoke tests to verify setup entry points remain functional.
- `Suggested implementation order`: `Phase 4`

### 6.2 The sync wizard still assumes direct access to `webhook_token`
- `Problem`: `resources/js/Pages/Sync/Index.vue` tries to render and copy `portfolio?.webhook_token`, while the `Portfolio` model hides that attribute and the portfolio page already relies on a throttled reveal endpoint.
- `Why it matters`: A core setup screen can show blank or inconsistent token instructions, and the UX currently disagrees with the project’s safer token-reveal pattern.
- `Files likely involved`: `app/Http/Controllers/Sync/SyncController.php`, `resources/js/Pages/Sync/Index.vue`, `app/Models/Portfolio.php`, `resources/js/Pages/Portfolio/Partials/PortfolioConnection.vue`, `resources/js/Composables/usePortfolioShow.js`.
- `Risk level`: `medium`
- `Suggested test coverage`: Feature tests proving tokens are not embedded in page props, plus tests around the audited reveal endpoint flow.
- `Suggested implementation order`: `Phase 2` → `Completed on May 23, 2026` (SyncController now provides revealTokenUrl prop; webhook_token excluded from page props; SyncControllerTest verifies no token leakage)

### 6.3 CTA consistency for manual trade entry points
- `Status`: `largely completed on May 15, 2026`
- `Problem`: The missing `Trade/Create` page and mismatched manual trade modal were fixed during Phase 1. Keep this item only as a regression guard for future CTA additions so new entry points continue to share the same manual trade contract.
- `Why it matters`: The app’s premium UI feels less trustworthy when primary actions end in placeholders or inconsistent workflows.
- `Files likely involved`: `resources/js/Pages/Journal/Index.vue`, `resources/js/Components/Domain/Trade/AddTradeModal.vue`, `resources/js/Components/Layout/TopNavbar.vue`, `resources/js/Pages/Trade/Create.vue`, `tests/Feature/TradeCreationFlowTest.php`.
- `Risk level`: `medium`
- `Suggested test coverage`: Route smoke tests and feature tests for the primary CTA behavior from the journal and top navbar flows.
- `Suggested implementation order`: `Completed`

## 7. Security hardening

### 7.1 Resource identifiers should be ownership-scoped at validation time, not only later in controller logic
- `Status update`: `Trade/journal ownership scoping was completed on May 15, 2026, but broader request-layer hardening is still incomplete.`
- `Problem`: The highest-risk cases around `portfolio_id` and `trade_id` in trade/journal flows were fixed, but other request paths still use broader or mixed ownership validation patterns, such as `SwitchPortfolioRequest` and `MoveWatchlistItemRequest`.
- `Why it matters`: Request-level scoping closes cross-account write vectors earlier and reduces the chance that a future controller change forgets an authorization step.
- `Files likely involved`: `app/Http/Requests/Trade/StoreTradeRequest.php`, `app/Http/Requests/Journal/StoreJournalRequest.php`, `app/Http/Requests/Journal/UpdateJournalRequest.php`, `app/Http/Requests/Portfolio/SwitchPortfolioRequest.php`, `app/Http/Requests/Watchlist/MoveWatchlistItemRequest.php`, `app/Http/Requests/Dashboard/DashboardIndexRequest.php`.
- `Risk level`: `high`
- `Suggested test coverage`: Validation tests that reject another user’s IDs; feature tests asserting `403` or validation failures for cross-account submissions.
- `Suggested implementation order`: `Phase 1` → `Completed on May 23, 2026` (SwitchPortfolioRequest scoped, UpdatePortfolioRequest created, PortfolioController refactored)

### 7.2 Authenticated debug endpoints should be reduced or explicitly gated
- `Problem`: `PortfolioController::syncDebug()` exposes cached sync payload data through `/api/portfolios/sync-debug`, and the current implementation reads a global cache key rather than a caller-scoped portfolio payload.
- `Why it matters`: Debug surfaces tend to outlive their original purpose and can widen data exposure or confuse future maintenance.
- `Files likely involved`: `app/Http/Controllers/Portfolio/PortfolioController.php`, `routes/web.php`, `app/Services/MQ5Service.php`.
- `Risk level`: `medium`
- `Suggested test coverage`: Feature tests for route gating by auth, environment, or explicit ability; tests verifying portfolio scoping if the endpoint is kept.
- `Suggested implementation order`: `Phase 2` → `Completed on May 23, 2026` (syncDebug gated with abort_unless(app()->environment('local', 'staging'), 403); cache key scoped to user_id)

### 7.3 Webhook token handling should have one approved path
- `Problem`: The codebase currently mixes hidden model attributes, direct prop expectations, and a throttled reveal endpoint with audit logging.
- `Why it matters`: Secret handling becomes harder to reason about and easier to regress during UI or controller changes.
- `Files likely involved`: `app/Models/Portfolio.php`, `app/Http/Controllers/Portfolio/PortfolioController.php`, `app/Http/Controllers/Sync/SyncController.php`, `resources/js/Pages/Sync/Index.vue`, `resources/js/Composables/usePortfolioShow.js`.
- `Risk level`: `medium`
- `Suggested test coverage`: Tests proving no serialized portfolio props contain the token; rate-limit tests for reveal; audit-log or response-shape tests for the reveal endpoint.
- `Suggested implementation order`: `Phase 2`

## 8. Developer experience

### 8.1 Scheduled maintenance should be explicit in code and docs
- `Problem`: The execution model is now visible in `bootstrap/app.php`, but it still is not obvious enough from the surrounding docs and tests.
- `Why it matters`: New contributors can still miss which maintenance tasks are expected to run automatically in non-local environments.
- `Files likely involved`: `bootstrap/app.php`, `app/Console/Commands/HealPortfolioBalance.php`, `app/Console/Commands/CleanOrphanMt5Payloads.php`, `docs/GETTING_STARTED.md`, `docs/ARCHITECTURE.md`.
- `Risk level`: `medium`
- `Suggested test coverage`: Command smoke tests and scheduler registration checks that lock down the existing schedule.
- `Suggested implementation order`: `Phase 5`

### 8.2 Project conventions still drift between controllers, requests, services, and raw Inertia props
- `Problem`: The codebase mixes thin-controller patterns with controller-heavy flows, Form Requests with inline validation, and Eloquent Resources with raw model props.
- `Why it matters`: Contributors have to reverse-engineer which pattern is preferred for a given task, which slows safe implementation.
- `Files likely involved`: `app/Http/Controllers/Portfolio/PortfolioController.php`, `app/Http/Controllers/Broker/BrokerController.php`, `app/Http/Controllers/Webhook/HistoryImportController.php`, `app/Http/Middleware/HandleInertiaRequests.php`, relevant request and resource classes.
- `Risk level`: `medium`
- `Suggested test coverage`: Feature tests that lock down request validation, authorization, and serialized response contracts after refactors.
- `Suggested implementation order`: `Phase 5`

### 8.3 Local test and infrastructure assumptions should be easier to reproduce
- `Problem`: PHPUnit expects MySQL, live MT5 workflows depend on queue/reverb/cache behavior, and cache-tag semantics vary by driver.
- `Why it matters`: Stabilization work takes longer when local setup is harder than the application changes themselves.
- `Files likely involved`: `phpunit.xml`, `composer.json`, `docs/GETTING_STARTED.md`, `app/Helpers/CacheHelper.php`.
- `Risk level`: `medium`
- `Suggested test coverage`: Minimal environment smoke tests and one documented happy-path test workflow that contributors can run reliably.
- `Suggested implementation order`: `Phase 5`
