# Arsitektur Projek - Synergy

Dokumen ini merangkum struktur teknis dan alur data yang saat ini aktif di codebase Synergy.

## Struktur Foldering

Aplikasi ini menggunakan pola **Domain-Driven Organization** untuk controller dan **service/action pattern** untuk logika bisnis.

### 1. Controllers (`app/Http/Controllers/`)
Controller dikelompokkan berdasarkan domain fungsionalitas:
- `Broker/`: Alur broker legacy, koneksi akun MT5 lama, dan riwayat transaksi broker.
- `Dashboard/`: Ringkasan portofolio, statistik utama, dan deferred props dashboard.
- `Journal/`: Catatan trading, psikologi, dan trade-linked journal entries.
- `Market/`: Watchlist, validasi simbol, dan pencarian data pasar.
- `Portfolio/`: Pengaturan portofolio, switching, token webhook, dan detail koneksi.
- `Profile/`: Edit profil pengguna.
- `Sync/`: Halaman onboarding/status sinkronisasi MT5.
- `Trade/`: Live trades, riwayat trade, manual trade entry, dan close/update/delete trade.
- `Webhook/`: Endpoint publik untuk ingest payload MT5.

### 2. Services (`app/Services/`)
Logika bisnis utama berada di service layer, bukan di controller:
- `TradeService`: Lifecycle trade manual dan close/update/delete trade.
- `WatchlistService`: Validasi simbol, item watchlist, cache, dan duplicate checks.
- `AnalyticsService`: Ringkasan dashboard, PnL, win rate, profit factor, dan agregasi statistik.
- `TimeMetricsService`: Metode durasi/holding time dan metrik waktu trading.
- `BalanceMutationService`: Mutasi balance portofolio melalui domain service yang terpusat.
- `MetaTrader/SyncService`: Orkestrator sinkronisasi MT5 dalam transaksi database.
- `MetaTrader/AccountSyncService`, `PositionSyncService`, `HistorySyncService`: Sub-service sinkronisasi account, open positions, dan history/deals.
- `Provider/`: Integrasi provider harga pasar seperti Yahoo, OKX, dan GoldAPI.

### 3. Frontend (`resources/js/Pages/`)
Struktur page frontend mengikuti domain backend:
- `resources/js/Pages/Trade/` merespons route di `TradeController`.
- `resources/js/Pages/Portfolio/` merespons route di `PortfolioController`.
- `resources/js/Pages/Sync/` merespons route di `SyncController`.
- `resources/js/Pages/Market/Watchlist/` merespons route di `WatchlistController`.

### 4. Pengiriman Data
Synergy menggunakan **Inertia.js** untuk menjembatani Laravel dan Vue 3. Halaman dirender lewat `Inertia::render(...)`, dan data yang dikirim ke page sebaiknya melalui **Eloquent Resources** agar shape props konsisten.

## Alur Data Utama

### Sinkronisasi MT5 yang Aktif Saat Ini
Alur MT5 yang saat ini aktif di aplikasi adalah:

1. EA / script MT5 mengirim payload ke endpoint publik:
   - `POST /webhook/mt5`
   - `POST /webhook/mt5/import`
2. `MetaTraderWebhookController` atau `HistoryImportController` membaca `X-Webhook-Token` atau `webhook_token`, lalu mencocokkannya ke `Portfolio`.
3. Endpoint webhook dibatasi dengan rate limit berbasis token webhook, bukan IP, melalui `AppServiceProvider`.
4. Payload mentah disimpan untuk audit/replay (`Mt5RawEvent`) dan payload terbaru di-cache.
5. `SyncMT5DataJob` dipanggil per portfolio dengan strategi **latest wins** / coalescing agar payload lama tidak menimpa state terbaru.
6. `MetaTrader\SyncService` mengunci portfolio di dalam transaksi database, lalu menjalankan:
   - `PositionSyncService`
   - `HistorySyncService`
   - `AccountSyncService`
7. Setelah transaksi berhasil commit, data stateful dibroadcast ke frontend melalui `DB::afterCommit()` pada channel privat Reverb/Echo:
   - `portfolio-{id}-prices`
   - `portfolio-{id}-account`
   - `portfolio-{id}-trades`
8. Snapshot finansial portfolio dibroadcast ke channel `portfolio-{id}` melalui event `financial.snapshot`.

### Manual Trade Flow
Alur trade manual sekarang memakai satu kontrak payload yang sama di modal dan halaman dedicated:

1. `GET /trades/create` merender page `Trade/Create`.
2. `POST /trades` divalidasi oleh `StoreTradeRequest`.
3. Payload canonical trade manual:
   - `portfolio_id`
   - `symbol`
   - `type`
   - `volume`
   - `entry_price`
   - `opened_at` (opsional)
   - `notes` (opsional)
4. `TradeController` tetap tipis dan mendelegasikan pembuatan trade ke `TradeService`.

### Live Prices
Harga pasar diambil melalui service/provider layer dan di-cache singkat agar UI tetap terasa real-time tanpa memukul provider eksternal terlalu agresif.

## Jalur Legacy yang Masih Ada

`MetaApiService` dan `SyncBrokerTradesJob` masih ada di codebase, terutama di domain `Broker`. Namun jalur tersebut bukan lagi arsitektur MT5 utama yang didokumentasikan di atas. Untuk pekerjaan baru, prioritaskan jalur webhook `MetaTraderWebhookController -> SyncMT5DataJob -> MetaTrader\SyncService`.
