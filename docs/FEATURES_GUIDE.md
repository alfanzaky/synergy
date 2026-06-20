# Panduan Fitur - Synergy

Dokumen ini menjelaskan fungsionalitas utama aplikasi dari sisi pengguna dan teknis.

## 1. Portfolio Management
Pengguna dapat mengelola beberapa akun trading (portofolio).
- **Default Portfolio**: Satu portofolio ditandai sebagai default untuk ditampilkan di dashboard saat login.
- **Switching**: Pengguna dapat berpindah portofolio melalui dropdown di navbar.

## 2. Manual Trade Entry
Trade manual dapat dibuat lewat dua entry point yang memakai kontrak payload yang sama:
- Modal `Add Trade`
- Halaman dedicated `GET /trades/create`

Payload trade manual yang dipakai keduanya:
- `portfolio_id`
- `symbol`
- `type` (`buy` / `sell`)
- `volume`
- `entry_price`
- `opened_at` (opsional)
- `notes` (opsional)

Trade manual tetap disimpan sebagai `Trade` biasa dan mengikuti lifecycle yang sama dengan flow trade lainnya.

## 3. Live Trade Sync (MT5 Integration)
Fitur utama yang membedakan Synergy.
- Menerima data real-time dari MetaTrader 5 melalui endpoint webhook aplikasi.
- Menyimpan raw event MT5 untuk audit/replay.
- Menjalankan sinkronisasi account, positions, history/deals, dan broker transactions di background job.
- Status trade tetap dipisahkan menjadi `open` (live) dan `closed` (history).
- Live update frontend dikirim melalui private channels Reverb/Echo per portfolio.

## 4. Market Watchlist & Analysis
- **Pinning**: Pengguna dapat menyematkan (pin) simbol tertentu agar selalu berada di posisi atas daftar pantauan.
- **Validation**: Pencarian simbol menggunakan agregasi data dari Yahoo Finance (Stocks/Forex) dan OKX (Crypto).
- **Live Prices**: Harga diperbarui secara berkala menggunakan polling atau websocket (dikontrol oleh `SymbolController`).

## 5. Trading Journal
Tempat pengguna merefleksikan kegiatan trading mereka.
- **Screenshot Support**: Pengguna dapat mengunggah gambar chart saat entry/exit.
- **Trade Linking**: Setiap entri jurnal dapat dihubungkan dengan record `Trade` internal milik pengguna, baik trade manual maupun trade hasil sinkronisasi broker.

---
> [!IMPORTANT]
> Sinkronisasi MT5 yang aktif saat ini bergantung pada webhook token, queue worker, dan broadcasting stack lokal. Jika state live tidak bergerak, cek `storage/logs/laravel.log`, proses queue worker, dan Reverb/Echo configuration Anda.
