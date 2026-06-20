# MetaTrader 5 (MT5) UltraSync v2

Dokumentasi ini menjelaskan cara menginstal dan mengonfigurasi Expert Advisor (EA) **UltraSync v2** untuk mensinkronisasi data akun MT5 ke dashboard **UltraTrader Pro**.

UltraSync v2 memakai tiga flow:

1. **Account Bootstrap Sync**: berjalan saat pertama kali portfolio/account dihubungkan. EA mengirim account snapshot, identitas broker, posisi terbuka, pending orders, seluruh historical deals, deposit, withdrawal, charge/credit/commission/swap, dan data untuk rekonstruksi closed trades.
2. **Live Incremental Sync**: setelah bootstrap selesai, EA hanya mengirim account state, open positions, active pending orders, harga, dan deal baru sejak cursor terakhir.
3. **Symbol Specs Sync**: dikirim terpisah hanya saat Synergy meminta specs simbol tertentu. EA tidak mengirim semua symbol specs di setiap timer.

## Linux / Wine quick install

Jika Anda menjalankan MT5 lewat Wine di Linux, file MT5 biasanya tersimpan di dalam Wine prefix. Cara termudah adalah memakai installer bawaan paket ini agar EA dan include files masuk ke folder MT5 yang benar.

1.  Extract `ultrasync-v2.zip`.
2.  Buka terminal di dalam folder hasil extract `ultrasync-v2`.
3.  Jalankan:

    ```bash
    chmod +x install-ultrasync-wine.sh
    ./install-ultrasync-wine.sh
    ```

4.  Pilih folder MT5 yang terdeteksi.
5.  Buka MT5, tekan F4 / buka MetaEditor, lalu compile `Experts/webhookdata_v2_optimized.mq5`.

Jika folder MT5 tidak terdeteksi otomatis:

1.  Buka MT5.
2.  Pilih **File** > **Open Data Folder**.
3.  Buka folder `MQL5`.
4.  Jalankan installer dengan target manual:

    ```bash
    ./install-ultrasync-wine.sh --target "/path/to/MQL5"
    ```

Manual fallback:

-   Copy `webhookdata_v2_optimized.mq5` ke `MQL5/Experts/`.
-   Copy folder `Include/synergy/` ke `MQL5/Include/synergy/`.

##  Langkah Instalasi

1.  **Buka Folder Data MT5**:
    -   Di MetaTrader 5, buka menu **File** > **Open Data Folder**.

2.  **Salin File ke Struktur yang Benar**:
    -   **EA (Expert Advisor)**: 
        -   Masuk ke folder `MQL5/Experts`.
        -   Salin file `webhookdata_v2_optimized.mq5` langsung ke folder `MQL5/Experts/`.
    -   **Include Files (PENTING)**:
        -   Masuk ke folder `MQL5/Include`.
        -   Buat folder baru bernama `synergy` (huruf kecil semua).
        -   Salin semua file `.mqh` dari folder `mql5/Include` di repository ini ke dalam folder `MQL5/Include/synergy/`.
        -   *Struktur akhir harus: `MQL5/Include/synergy/WebhookData_Config.mqh`, dst.*

3.  **Kompilasi EA**:
    -   Kembali ke MT5, buka jendela **Navigator** (Ctrl+N).
    -   Klik kanan pada bagian **Experts** dan pilih **Refresh**.
    -   Cari `webhookdata_v2_optimized`, klik kanan dan pilih **Modify** (ini akan membuka MetaEditor).
    -   Di MetaEditor, tekan **F7** (Compile). Pastikan muncul pesan *"0 errors, 0 warnings"* di bagian Toolbox.

## Konfigurasi Webhook

Agar MT5 dapat mengirim data ke server, Anda harus mengizinkan URL server di pengaturan keamanan:

1.  Buka menu **Tools** > **Options** (Ctrl+O).
2.  Pilih tab **Expert Advisors**.
3.  Centang **Allow WebRequest for listed URL**.
4.  Tambahkan URL server Anda:
    -   Untuk Local (Development): `http://127.0.0.1:8000`
    -   Tambahkan app base URL saja, bukan full endpoint `/webhook/mt5`.
    -   *Catatan: Jika menggunakan IP lokal lain (contoh: `http://192.168.1.10`), pastikan firewall mengizinkan koneksi.*

## Menjalankan EA

1.  Buka chart apa saja (rekomendasi: simbol yang sering Anda trade).
2.  Drag & Drop `webhookdata_v2_optimized` dari Navigator ke chart.
3.  Di jendela **Inputs**, masukkan parameter berikut:
    -   **InpWebhookUrl**: Alamat webhook lokal Anda (contoh: `http://127.0.0.1:8000/webhook/mt5`).
    -   **InpWebhookToken**: Token unik portfolio Anda (Open Synergy > MT5 Connection Center, select the portfolio, then click Reveal Token).
    -   **InpSyncInterval**: Interval sinkronisasi cadangan dalam detik (Default: 3 detik).

4.  Tekan **OK**. Pastikan icon topi di pojok kanan atas chart berwarna biru (AutoTrading ON).

Saat pertama attach, EA akan mengirim hello ke Synergy. Jika portfolio masih butuh bootstrap, EA otomatis mengirim Account Bootstrap Sync dalam batch berurutan. Setelah selesai, EA beralih ke Live Incremental Sync.

### Detail Parameter Input

| Parameter | Deskripsi | Contoh (Lokal) |
| :--- | :--- | :--- |
| **InpWebhookUrl** | URL endpoint API UltraTrader Pro. | `http://127.0.0.1:8000/webhook/mt5` |
| **InpWebhookToken** | Token unik untuk mengidentifikasi portfolio Anda. | *Reveal Token dari MT5 Connection Center* |
| **InpSyncInterval** | Jeda waktu sinkronisasi rutin (detik). | 3-5 detik |
| **InpIncludeSymbols** | Kirim data harga real-time (Bid/Ask). | `true` |
| **InpIncludeHistory** | Izinkan EA mengirim deal baru pada Live Incremental Sync. | `true` |
| **InpHistoryDays** | Rentang hari yang dicek untuk deal baru setelah bootstrap. | 7 hari |
| **InpSymbolsList** | List simbol harga spesifik (pisahkan koma). Kosongkan untuk Market Watch. | Kosongkan saja |
| **InpForceBootstrapSync** | Paksa Account Bootstrap Sync saat EA start. Gunakan hanya setelah klik Force Resync di Synergy. | `false` |
| **InpMaxSymbols** | Batas maksimal simbol yang dipantau (untuk performa). | 50 |
| **InpBootstrapBatchSize** | Jumlah deal per batch saat Account Bootstrap Sync. | 200 |
| **InpSkipSMA** | Lewati kalkulasi SMA (gunakan `true` jika MT5 terasa lambat). | `false` |

## Fitur UltraSync v2

-   **Instant Trade Detection**: Menggunakan event `OnTradeTransaction` untuk mendeteksi perubahan posisi (Entry/Exit) secara instan tanpa menunggu interval.
-   **Real-time Price Sync**: Mengirim update harga Bid/Ask setiap detik untuk kalkulasi floating PnL yang akurat di dashboard.
-   **Offline Queue System**: Jika koneksi internet terputus, data akan disimpan di antrean lokal dan dikirim kembali secara otomatis saat koneksi pulih.
-   **Account Bootstrap Sync**: Mengirim seluruh historical deals dalam batch berurutan dan menunggu ACK server. Jika batch gagal, bootstrap berhenti agar tidak ada batch yang hilang.
-   **Live Incremental Sync**: Setelah bootstrap, EA hanya mengirim deal baru sejak cursor terakhir, bukan full history di setiap timer.
-   **Symbol Specs Sync**: EA hanya mengirim specs untuk simbol yang diminta Synergy.

## Catatan Penting

-   **AutoTrading**: Pastikan tombol **Algo Trading** di toolbar atas MT5 berwarna hijau.
-   **One Chart Only**: Anda hanya perlu memasang EA ini di **satu chart saja** untuk memantau seluruh akun. Tidak perlu memasangnya di setiap chart.
-   **Force Resync**: Jika trade/deposit/withdrawal lama belum masuk, klik **Force Resync** di MT5 Connection Center, lalu restart EA atau aktifkan `InpForceBootstrapSync`.
-   **VPS**: Sangat direkomendasikan menjalankan MT5 di VPS agar sinkronisasi berjalan 24/7.
-   **Security**: Jaga kerahasiaan `InpWebhookToken` Anda.

---
*UltraTrader Pro - Premium Trading Journal & Analytics*
