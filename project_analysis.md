# Project Analysis: Synergy

Synergy adalah aplikasi *trading journal* dan *portfolio management* premium yang dibangun dengan stack Laravel modern. Aplikasi ini dirancang untuk membantu trader melacak performa, merencanakan perdagangan, dan memantau pasar secara *real-time*.

## Stack Teknologi
- **Backend**: Laravel 13 (PHP 8.3)
- **Frontend**: Vue 3 dengan Inertia.js 2.0
- **Styling**: Tailwind CSS 4.0
- **Database**: MySQL (Password root: `root123`)
- **Real-time Data**: Polling via Backend Proxy ke OKX & Yahoo Finance
- **Charts**: TradingView Lightweight Charts (terindikasi dari kode `usePriceFeed`) & ApexCharts

## Arsitektur Aplikasi

### 1. Sistem Harga Live (Price Feed)
Aplikasi memiliki sistem pengambilan harga yang sangat fleksibel:
- **Frontend**: Menggunakan Composable `usePriceFeed.js` yang melakukan polling ke backend setiap 3 detik.
- **Backend Proxy**: `SymbolController@getLivePrices` bertindak sebagai proxy untuk menghindari CORS dan menyembunyikan API keys.
- **Providers**: Menggunakan pola provider di `app/Services/` untuk mengambil data dari:
    - **Crypto**: OKX (Utama), CoinGecko (Fallback).
    - **Stock/Forex/Metal**: Yahoo Finance (Utama), ExchangeRate-Host (Fallback).

### 2. Struktur Data (Database)
- **Users**: Menggunakan Laravel Breeze untuk autentikasi. Memiliki kolom `tier`.
- **Portfolios**: Pengguna bisa memiliki banyak akun/portofolio.
- **Trades**: Menyimpan detail transaksi (symbol, quantity, entry/exit price, PnL, status).
- **JournalEntries**: Catatan psikologi dan rencana trading yang terhubung dengan tanggal.
- **Watchlists**: Daftar pantau kustom.
- **Symbols**: Cache metadata simbol (nama, logo, tipe aset).

### 3. Komponen Utama & Fitur
- **Dashboard**: Menampilkan ringkasan statistik portofolio.
- **Trade History**: Riwayat transaksi yang sudah ditutup.
- **Live Watchlist**: Daftar pantau dengan harga yang terus diperbarui.
- **Trading Journal**: Kalender atau daftar catatan trading.

## Analisis Struktur Folder
- `app/Services`: Berisi logika integrasi API eksternal (Crypto, Forex, Stock providers).
- `resources/js/Composables`: Berisi logika state management frontend yang reusable (e.g., `usePriceFeed`, `useFormatter`).
- `resources/js/Pages`: Komponen Inertia untuk setiap halaman (Dashboard, Trades, Journal, dll).
- `routes/web.php`: Definisi entry point aplikasi dan middleware.

## Temuan Menarik
- **Multi-Provider Fallback**: Aplikasi sangat tangguh dalam mengambil data harga; jika satu provider gagal, otomatis mencoba provider lain.
- **Symbol Normalization**: Ada logika canggih untuk menormalkan format simbol dari berbagai provider agar konsisten di UI (misal: USDT -> USD untuk charting).
- **Tailwind 4.0**: Menggunakan versi terbaru Tailwind yang terintegrasi langsung dengan Vite.

---
*Dibuat oleh Antigravity pada 2026-04-19*
