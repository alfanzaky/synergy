# Synergy

Synergy adalah aplikasi *trading journal* dan *portfolio management* premium yang dikembangkan menggunakan arsitektur aplikasi berbasis web modern. Sistem ini dirancang untuk memfasilitasi para *trader* dalam melacak performa historis, merencanakan eksekusi perdagangan, dan memantau pergerakan pasar secara presisi dan seketika (*real-time*).

## Teknologi Utama

Sistem Synergy dibangun di atas landasan teknologi modern untuk memastikan stabilitas, kecepatan, dan skalabilitas yang tinggi:

*   **Backend:** Laravel 13 (Berbasis PHP 8.3)
*   **Frontend:** Vue 3 terintegrasi dengan Inertia.js 2.0
*   **Styling:** Tailwind CSS 4.0
*   **Sistem Basis Data:** MySQL
*   **Komunikasi Real-time:** Polling teroptimasi melalui Backend Proxy (OKX & Yahoo Finance)
*   **Visualisasi Data:** TradingView Lightweight Charts & ApexCharts

## Fitur Unggulan

Aplikasi Synergy menyediakan berbagai fitur analitik dan manajemen tingkat lanjut, meliputi:

1.  **Sinkronisasi Real-time dengan MetaTrader 5**
    Terdapat integrasi langsung dengan MetaTrader 5 melalui *Expert Advisor* (EA) UltraSync. Transaksi, margin, dan ekuitas terekam secara otomatis tanpa memerlukan penyegaran halaman.

2.  **Sistem Pemantauan Harga Tingkat Lanjut**
    Arsitektur penarikan harga (*price feed*) didesain tangguh menggunakan sistem *multi-provider fallback*. Aplikasi secara otomatis beralih antar penyedia data (seperti OKX, CoinGecko, Yahoo Finance, dan ExchangeRate-Host) untuk menjamin ketersediaan data secara berkesinambungan.

3.  **Analisis Performa Terstruktur**
    Platform ini mengalkulasi probabilitas keberhasilan secara matematis. Parameter analitik utama meliputi *Winrate*, *Risk-to-Reward Ratio (RR) Rata-rata*, hingga *Profit Factor*, disajikan dalam laporan komprehensif.

4.  **Jurnal Perdagangan Presisi**
    Modul jurnal memungkinkan dokumentasi rencana perdagangan yang terintegrasi dengan peninjauan kondisi psikologis pengguna, lengkap dengan kemampuan pelampiran tangkapan layar untuk kebutuhan evaluasi menyeluruh.

## Struktur dan Arsitektur Aplikasi

Synergy mengadopsi struktur direktori yang modular dan terkelola dengan baik:

*   `app/Services`: Komponen yang bertanggung jawab atas logika integrasi dengan berbagai antarmuka pemrograman aplikasi (API) eksternal.
*   `resources/js/Composables`: Penyimpanan pustaka fungsi *state management* pada sisi klien (*frontend*) yang dapat digunakan ulang.
*   `resources/js/Pages`: Komponen antarmuka pengguna berbasis Inertia untuk setiap halaman spesifik (misalnya, Dasbor, Riwayat Transaksi, Jurnal).

## Panduan Pengembang

Bagi tim teknis dan pengembang yang akan melakukan kontribusi atau konfigurasi lebih lanjut pada repositori Synergy, sangat disarankan untuk merujuk pada dokumen-dokumen teknis berikut yang tersedia pada direktori `docs/`:

*   **Persiapan Lingkungan Lokal:** Baca panduan instalasi di `docs/GETTING_STARTED.md`.
*   **Pedoman Pengembangan:** Ikuti standar penulisan kode di `docs/DEVELOPMENT_GUIDELINES.md`.
*   **Arsitektur Terperinci:** Pelajari alur data selengkapnya di `docs/ARCHITECTURE.md`.
*   **Rencana Pembaruan (Roadmap):** Lihat fokus pengembangan mendatang pada `docs/ROADMAP.md`.

---
*Dokumen ini dikelola secara internal untuk keperluan tim pengembang Synergy.*
