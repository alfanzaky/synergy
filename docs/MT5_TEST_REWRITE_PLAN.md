# Rencana Rewrite Test MT5

Dokumen ini merangkum rencana rewrite test untuk alur MT5 yang saat ini aktif di codebase Synergy.
Dokumen ini disusun dari inspeksi kode saat ini dan **bukan** dari asumsi arsitektur lama.

## 1. Ringkasan Arsitektur MT5 Saat Ini

Alur MT5 yang aktif saat ini adalah:

1. EA / script MT5 mengirim payload ke endpoint publik:
   - `POST /webhook/mt5`
   - `POST /webhook/mt5/import`
2. `MetaTraderWebhookController`:
   - membaca `X-Webhook-Token` atau `webhook_token`
   - mencari `Portfolio` berdasarkan `webhook_token`
   - meng-update `last_sync_at`
   - menyimpan raw event via `Mt5RawEvent::updateOrCreate(...)`
   - menulis payload ke cache:
     - `mt5_payload_{portfolioId}_{payloadId}`
     - `mt5_payload_{portfolioId}`
     - `mt5_latest_ingested_payload_id_{portfolioId}`
   - melakukan selective low-latency broadcast untuk `prices`
   - me-dispatch `SyncMT5DataJob`
3. `SyncMT5DataJob`:
   - unik per `portfolioId` melalui `ShouldBeUniqueUntilProcessing`
   - membaca payload dari cache unik
   - memakai strategi **latest wins / coalescing**
   - memanggil `MetaTrader\SyncService::sync($portfolio, $payload)`
   - menghapus payload cache hanya setelah sinkronisasi berhasil
   - membersihkan cache pada permanent failure melalui `failed()`
4. `MetaTrader\SyncService`:
   - lock `Portfolio` lebih awal di dalam transaksi database
   - menjalankan urutan:
     - `PositionSyncService::sync(...)`
     - `HistorySyncService::sync(...)`
     - `AccountSyncService::sync(...)`
   - me-register broadcast account/trades di `DB::afterCommit(...)`
   - flush cache summary portfolio/dashboard setelah transaksi
5. `AccountSyncService`:
   - overwrite balance broker
   - update credit
   - update equity dengan monotonic timestamp check via `Portfolio::updateEquityFromBroker(...)`
   - memaksa equity = balance + credit jika tidak ada open positions
   - mencatat snapshot finansial via `recordFinancialSnapshot(...)`
6. `PositionSyncService`:
   - upsert open positions ke tabel `trades`
   - memakai unique key `(portfolio_id, external_id)`
7. `HistorySyncService`:
   - memproses history deals
   - menutup open trade yang cocok
   - membuat cold-start closed trade bila open trade belum ada
   - menulis deposit/withdrawal ke `broker_transactions`
8. Broadcast aktif saat ini:
   - `MT5DataStreamed` ke channel privat `portfolio-{id}-{type}` dengan event name `mt5.updated`
   - `PortfolioFinancialSnapshotUpdated` ke channel privat `portfolio-{id}` dengan event name `financial.snapshot`

Catatan penting:
- `HistoryImportController` masih memiliki logika import history yang terpisah dari `HistorySyncService`.
- Jalur legacy `MetaApiService` / `SyncBrokerTradesJob` masih ada, tetapi **bukan** arsitektur MT5 utama yang perlu dijadikan baseline rewrite test ini.

## 2. Daftar Test Lama yang Sudah Outdated

### A. `tests/Feature/Feature/MetaTrader/SyncServiceTest.php`

Test ini sudah tidak merepresentasikan kontrak saat ini karena:

- Memanggil method yang sudah tidak menjadi API publik `SyncService`, seperti:
  - `syncPortfolioBalance(...)`
  - `syncOpenPositions(...)`
  - `processHistoryDeals(...)`
  - `recordBrokerTransaction(...)`
- `SyncService` saat ini hanya mengekspos satu entry point utama: `sync(Portfolio $portfolio, array $data): void`
- Tanggung jawab lama tersebut sekarang dipindahkan ke sub-service:
  - `AccountSyncService`
  - `PositionSyncService`
  - `HistorySyncService`
- Path file juga tidak rapi (`tests/Feature/Feature/...`) dan sebaiknya dinormalisasi saat rewrite.

### B. `tests/Feature/MT5DataStreamedBroadcastTest.php`

Test ini hanya **sebagian** masih relevan.

Bagian yang outdated:
- Test channel broadcast masih mengasumsikan channel lama `private-portfolio.99`
- Event saat ini broadcast ke channel privat terpartisi:
  - `private-portfolio-99-prices`
  - `private-portfolio-99-account`
  - `private-portfolio-99-trades`

Bagian yang masih relevan:
- `broadcastQueue = 'broadcast'`
- `broadcastAs() = 'mt5.updated'`
- `broadcastWith()` hanya mengembalikan `type` dan `payload`

### C. `tests/Feature/SyncMT5DataJobTest.php`

File ini **campuran**: sebagian relevan, sebagian perlu ditulis ulang.

Bagian yang masih sejalan:
- constructor menyimpan `portfolioId` dan `payloadId`
- retry/backoff config
- cache miss skip
- cleanup saat portfolio hilang
- cleanup di `failed()`
- response webhook mengembalikan `payload_id`

Bagian yang outdated atau terlalu lemah:
- test coalescing yang mengharapkan payload lama **tidak** memanggil `sync()` sama sekali
  - implementasi saat ini justru beralih ke payload terbaru jika tersedia di cache
- test dispatch failure compensation saat ini tidak benar-benar mengeksekusi path failure controller; hanya mensimulasikan `Cache::forget(...)` manual
- test interface uniqueness hanya mengunci `ShouldBeUnique`, padahal kontrak riil sekarang adalah `ShouldBeUniqueUntilProcessing`

### D. Test yang tidak outdated tetapi belum cukup

`tests/Feature/WebhookRateLimitTest.php` masih sesuai dengan `AppServiceProvider`, tetapi cakupannya hanya rate limiting. Test ini belum mengunci kontrak intake webhook yang lebih penting seperti:
- response shape
- raw event persistence
- cache key writes
- dispatch `SyncMT5DataJob`
- selective price broadcast

## 3. Kontrak Publik Saat Ini yang Perlu Diuji

Kontrak yang layak dikunci oleh test rewrite adalah:

### HTTP / Webhook
- `POST /webhook/mt5`
  - menerima token dari header atau body
  - mengembalikan `401` jika token kosong / invalid
  - mengembalikan `200` + `payload_id` saat berhasil
  - menyimpan raw event
  - menulis cache key yang benar
  - me-dispatch `SyncMT5DataJob`
- `POST /webhook/mt5/import`
  - menerima token dari header atau body
  - menolak batch > 500
  - mengembalikan hasil import batch
  - melakukan `heal()` dan cache flush pada batch terakhir

### Queue Job
- `SyncMT5DataJob`
  - unik per portfolio
  - membaca payload dari cache unik
  - memproses payload terbaru jika meta-key menunjuk ke payload yang lebih baru
  - tidak menghapus payload saat `sync()` gagal
  - menghapus payload saat sukses / permanent failure

### Service Orchestrator
- `SyncService::sync(...)`
  - lock `Portfolio`
  - memanggil sub-service dengan urutan saat ini
  - register broadcast account/trades di `afterCommit`
  - flush cache setelah transaksi

### Sub-service
- `AccountSyncService::sync(...)`
- `AccountSyncService::broadcast(...)`
- `PositionSyncService::sync(...)`
- `PositionSyncService::broadcast(...)`
- `HistorySyncService::sync(...)`

### Broadcast / Channel
- `MT5DataStreamed`
- `PortfolioFinancialSnapshotUpdated`
- channel auth `portfolio-{id}-{type}`
- channel auth `portfolio-{id}`

## 4. Usulan File Test Baru

Struktur file yang disarankan:

- `tests/Feature/Webhook/MetaTraderWebhookControllerTest.php`
- `tests/Feature/Webhook/HistoryImportControllerTest.php`
- `tests/Feature/Jobs/SyncMT5DataJobTest.php`
- `tests/Feature/MetaTrader/SyncServiceTest.php`
- `tests/Feature/MetaTrader/AccountSyncServiceTest.php`
- `tests/Feature/MetaTrader/PositionSyncServiceTest.php`
- `tests/Feature/MetaTrader/HistorySyncServiceTest.php`
- `tests/Unit/Events/MT5DataStreamedTest.php`
- `tests/Unit/Events/PortfolioFinancialSnapshotUpdatedTest.php`
- `tests/Feature/Broadcasting/PortfolioChannelAuthorizationTest.php`

Catatan:
- `WebhookRateLimitTest.php` dapat dipertahankan, lalu dipindah/dirapikan kemudian jika diinginkan.
- File `tests/Feature/Feature/MetaTrader/SyncServiceTest.php` sebaiknya tidak dipertahankan dalam bentuk sekarang; coverage-nya perlu dipecah ke level orkestrator dan sub-service.

## 5. Test Case untuk Webhook Intake

### `MetaTraderWebhookController`

Test yang disarankan:

1. Token valid via header diterima dan menghasilkan:
   - `200`
   - JSON `{ success: true, queued: true, payload_id: ... }`
2. Token valid via body (`webhook_token`) juga diterima.
3. Token kosong mengembalikan `401` dengan error yang sesuai.
4. Token invalid mengembalikan `401`, log warning, dan tidak menulis cache/job.
5. Request sukses:
   - update `last_sync_at`
   - persist `Mt5RawEvent`
   - tulis tiga cache key
   - dispatch `SyncMT5DataJob`
6. Jika payload mengandung `symbols`, event `MT5DataStreamed` tipe `prices` di-dispatch.
7. Jika payload tidak mengandung `symbols`, price broadcast tidak di-dispatch.
8. Jika `broker_sequence` sama masuk dua kali untuk portfolio yang sama:
   - raw event tidak dobel karena `updateOrCreate(...)`
9. Jika dispatch job gagal:
   - controller menghapus cache key terkait
   - response `500` dengan `{ queued: false }`

### `HistoryImportController`

Test yang disarankan:

1. Token valid diterima.
2. Token invalid ditolak `401`.
3. Payload `history` kosong mengembalikan success dengan imported/skipped = 0.
4. Batch > 500 mengembalikan `422`.
5. Batch terakhir memanggil `BalanceMutationService::heal(...)`.
6. Batch non-terakhir belum memanggil `heal(...)`.
7. Import deposit/withdrawal menulis `broker_transactions`.
8. Import close deal:
   - menutup open trade bila ada
   - membuat closed trade bila open trade tidak ada
9. Idempotency berdasarkan `mt5_deal_ticket` tetap terjaga.

## 6. Test Case untuk Payload Coalescing `SyncMT5DataJob`

Test yang disarankan:

1. `uniqueId()` mengembalikan `portfolioId` sebagai string.
2. Job implement `ShouldBeUniqueUntilProcessing`.
3. Job membaca payload dari `mt5_payload_{portfolioId}_{payloadId}`.
4. Jika meta-key menunjuk ke payload yang lebih baru dan payload baru ada di cache:
   - payload lama dibersihkan
   - `sync()` dipanggil dengan payload terbaru
5. Jika meta-key menunjuk ke payload yang lebih baru tetapi payload baru tidak ada:
   - job fallback ke payload asli yang masih tersedia
6. Jika payload cache hilang:
   - job skip gracefully
   - `sync()` tidak dipanggil
7. Jika portfolio sudah hilang:
   - payload dihapus
   - tidak retry
8. Jika `sync()` throw exception:
   - payload tetap ada untuk retry
9. Jika sukses:
   - payload cache dihapus
10. Jika `failed()` dipanggil setelah seluruh retry habis:
    - payload cache dihapus
    - latest meta-key ikut dibersihkan bila menunjuk ke payload gagal

## 7. Test Case untuk `SyncService::sync()`

Test yang disarankan:

1. Service memanggil sub-service dalam urutan saat ini:
   - positions
   - history
   - account
2. `PositionSyncService::sync(...)` menerima `positions` dari payload atau array kosong.
3. `HistorySyncService::sync(...)` menerima `history` dari payload dan `activeExternalIds` hasil positions.
4. `AccountSyncService::sync(...)` menerima payload penuh.
5. Broadcast account dan trades diregister via `DB::afterCommit(...)`.
6. Jika salah satu sub-service gagal:
   - transaksi rollback
   - cache flush tidak berjalan seolah sukses
7. Setelah transaksi sukses:
   - cache tag `user_portfolio:{user_id}` dan fallback `dashboard_summary:{user_id}` dibersihkan

Catatan:
- Test orkestrator sebaiknya fokus pada urutan, transaksi, dan integration contract.
- Jangan mengulang semua detail logic sub-service di file ini.

## 8. Test Case untuk `AccountSyncService`

Test yang disarankan:

1. Payload dengan data account:
   - overwrite balance broker
   - update credit
   - set `connection_status=connected`
   - upgrade `connection_type` dari `manual` ke `broker`
2. Jika `connection_type` sudah `broker`, service tidak menurunkannya kembali.
3. Paket fresh dengan `broker_timestamp_ms` lebih baru:
   - update equity
4. Paket stale (`timestamp` lebih dari 30 detik lama):
   - tidak menimpa equity normal
5. Integrity guard tanpa open positions:
   - equity dipaksa menjadi `balance + credit`
6. `recordFinancialSnapshot(...)` dipanggil dengan source `mt5`.
7. `broadcast(...)` mengirim payload account dengan field saat ini:
   - `balance`
   - `credit`
   - `equity`
   - `profit`
   - `margin`
   - `free_margin`
   - `currency`
   - `connected`
   - `broker_sequence`
   - `broker_timestamp_ms`

## 9. Test Case untuk `PositionSyncService`

Test yang disarankan:

1. Payload positions kosong mengembalikan array kosong.
2. Entry tanpa `ticket` di-skip.
3. Position valid:
   - membuat / upsert open trade
   - `symbol` di-uppercase
   - `type` dinormalisasi ke `buy` / `sell`
   - `opened_at` dikonversi via `TimezoneService`
4. Upsert tidak membuat duplikasi untuk `(portfolio_id, external_id)` yang sama.
5. `activeExternalIds` yang dikembalikan cocok dengan ticket positions valid.
6. `broadcast(...)`:
   - tidak mengirim event bila `positions` tidak ada di payload
   - mengirim event `trades` bila ada
   - payload positions yang dibroadcast memakai shape saat ini

## 10. Test Case untuk `HistorySyncService`

Test yang disarankan:

1. History > 500 item dipotong ke 500 deal terakhir.
2. Deal `balance`:
   - ditulis sebagai `broker_transactions`
   - tipe `deposit` / `withdrawal` sesuai sign amount
3. Deal non `buy` / `sell` di-skip.
4. Deal `entry=in` di-skip.
5. Deal yang `position_id`-nya masih ada di `activeExternalIds` di-skip.
6. Deal dengan `mt5_deal_ticket` yang sudah terekam di-skip.
7. Jika open trade cocok ditemukan:
   - trade di-close
   - `exit_price`, `profit_loss`, `swap`, `commission`, `closed_at`, `mt5_deal_ticket` terisi
8. Jika open trade tidak ada tetapi entry pair ada di `history`:
   - buat closed trade auto-paired
   - `entry_price` dan `opened_at` diambil dari deal pembuka
   - `notes = Imported from history (Auto-Paired)`
9. Jika open trade tidak ada dan entry pair tidak ada:
   - buat cold-start closed trade
   - `entry_price = 0`
   - `notes = Imported from history (Cold-start)`
10. `insertOrIgnore(...)` broker transactions tetap idempoten.

## 11. Broadcast / Channel Contract Tests

### `MT5DataStreamed`

Test yang disarankan:

1. `broadcastQueue` adalah `broadcast`
2. `broadcastAs()` adalah `mt5.updated`
3. `broadcastOn()` mengembalikan:
   - `private-portfolio-{id}-prices`
   - `private-portfolio-{id}-account`
   - `private-portfolio-{id}-trades`
   sesuai type
4. `broadcastWith()` hanya mengembalikan:
   - `type`
   - `payload`

### `PortfolioFinancialSnapshotUpdated`

Test yang disarankan:

1. `broadcastAs()` adalah `financial.snapshot`
2. `broadcastOn()` mengembalikan `private-portfolio-{id}`
3. `broadcastWith()` mengembalikan field saat ini:
   - `portfolio_id`
   - `balance`
   - `equity`
   - `timestamp`
   - `source`
   - `broker_sequence`

### Channel Authorization

Test yang disarankan:

1. Owner portfolio boleh subscribe ke `portfolio-{id}-{type}`
2. Non-owner ditolak untuk `portfolio-{id}-{type}`
3. Owner portfolio boleh subscribe ke `portfolio-{id}`
4. Non-owner ditolak untuk `portfolio-{id}`

## 12. Factory / Fixture yang Dibutuhkan

### Factory yang sudah tersedia

- `UserFactory`
- `PortfolioFactory`
  - state `connectedBroker()`
  - state `asDefault()`

### Gap factory saat ini

Factory berikut **belum ditemukan** di `database/factories`:

- `TradeFactory`
- `BrokerTransactionFactory`
- `Mt5RawEventFactory`
- `PortfolioFinancialSnapshotFactory`

### Fixture / Builder yang disarankan

Minimal helper fixture untuk rewrite:

1. `fullSyncPayload(...)`
   - payload lengkap account + positions + history + symbols
2. `pricesOnlyPayload(...)`
3. `accountOnlyPayload(...)`
4. `historyImportBatch(...)`
5. `mt5OpenPosition(...)`
6. `mt5ClosingDeal(...)`
7. `mt5BalanceDeal(...)`
8. `staleAccountPayload(...)`
9. `outOfOrderEquityPayload(...)`

### Catatan DB

Karena code sync saat ini bergantung pada:
- `upsert(...)`
- `insertOrIgnore(...)`
- unique index `(portfolio_id, external_id)`
- unique index `(portfolio_id, mt5_deal_ticket)`
- unique index `(portfolio_id, broker_sequence)` pada `mt5_raw_events`

maka test rewrite yang menyentuh persistence MT5 sebaiknya menganggap schema dan constraint tersebut sebagai bagian dari kontrak saat ini.

## 13. Urutan Implementasi yang Disarankan

1. Buat helper fixture / payload builder terlebih dahulu.
2. Rewrite test event + channel contract:
   - `MT5DataStreamed`
   - `PortfolioFinancialSnapshotUpdated`
   - channel authorization
3. Tambah dedicated webhook intake tests untuk `MetaTraderWebhookController`.
4. Rewrite `SyncMT5DataJobTest` terutama bagian coalescing dan dispatch compensation.
5. Pecah `SyncServiceTest` lama menjadi:
   - `SyncServiceTest`
   - `AccountSyncServiceTest`
   - `PositionSyncServiceTest`
   - `HistorySyncServiceTest`
6. Tambah `HistoryImportControllerTest`.
7. Terakhir, rapikan path / hapus test lama yang sudah benar-benar tergantikan.

## 14. Risiko

1. **Drift test vs kontrak riil**
   - Risiko terbesar adalah menulis test mengikuti arsitektur lama lagi.
2. **Brittle time assertions**
   - `TimezoneService` dan staleness guard memakai timestamp/timezone logic yang sensitif.
3. **Cache/coalescing race assumptions**
   - Test yang terlalu menyederhanakan “payload lama vs baru” mudah salah terhadap implementasi latest-wins saat ini.
4. **Schema-sensitive behavior**
   - Idempotency MT5 sangat bergantung pada unique index yang aktif di migration saat ini.
5. **Transaction / afterCommit behavior**
   - Test orkestrator perlu hati-hati agar tidak mengunci detail internal di luar kontrak yang benar-benar ingin dijaga.
6. **History import masih duplicated**
   - `HistoryImportController` belum sepenuhnya memakai `HistorySyncService`, jadi coverage controller dan service belum bisa diasumsikan identik.
7. **Environment**
   - `phpunit.xml` saat ini mengarah ke MySQL `synergy_test`; rewrite test yang menyentuh persistence MT5 perlu memperhatikan realitas environment tersebut.

## 15. Hal yang Belum Boleh Diubah

Saat mengerjakan rewrite test nanti, **jangan** mengubah hal-hal ini lebih dulu:

- jangan refactor production code MT5 hanya agar test lama bisa lulus
- jangan menghidupkan kembali method lama di `SyncService`
- jangan mengubah route publik MT5:
  - `/webhook/mt5`
  - `/webhook/mt5/import`
- jangan mengubah cache key contract saat ini
- jangan mengubah event name:
  - `mt5.updated`
  - `financial.snapshot`
- jangan mengubah channel name:
  - `portfolio-{id}-{type}`
  - `portfolio-{id}`
- jangan mengubah strategi latest-wins di `SyncMT5DataJob`
- jangan mengubah urutan orkestrasi `positions -> history -> account`
- jangan refactor `HistoryImportController` ke service layer dalam task rewrite test ini
- jangan mengubah jalur legacy broker/MetaApi dalam task rewrite test ini

## Ringkasan

Rewrite test MT5 sebaiknya mengunci **kontrak aktif** saat ini:
- webhook token auth
- raw event + cache write
- unique payload job + latest-wins coalescing
- `SyncService::sync(...)` sebagai entry point utama
- sub-service account/positions/history
- broadcast/channel contracts yang benar

Hal yang paling perlu diganti penuh adalah `SyncServiceTest` lama dan channel assertion lama pada `MT5DataStreamedBroadcastTest`.
Hal yang paling aman dipertahankan lalu diperluas adalah `WebhookRateLimitTest`.
