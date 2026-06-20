# Panduan Pengembangan - Synergy

Patuhi pedoman ini untuk menjaga kualitas kode dan konsistensi struktur aplikasi.

## Aturan Penamaan (Naming Conventions)

### 1. Foldering & Namespace
- Gunakan **Singular** (Tunggal) untuk nama folder domain utama.
  -  `App/Http/Controllers/Trade/`
  -  `App/Http/Controllers/Trades/`
- Folder frontend di `resources/js/Pages/` harus mengikuti struktur controller.

### 2. Controller & Service
- Controller harus tipis (Thin Controllers). Pindahkan logika kompleks ke Service.
- Nama Method di Controller harus standar: `index`, `show`, `store`, `update`, `destroy`.

## Validasi dan Otorisasi

- Gunakan **Form Request** untuk validasi. Hindari validasi inline di method controller.
- Untuk foreign key milik user seperti `portfolio_id`, `trade_id`, atau ID sejenis, scope validasinya ke user aktif.
- Pola yang direkomendasikan adalah `Rule::exists(...)->where(...)` di Form Request, bukan `exists:` global tanpa ownership scope.
- Setelah resource dipilih, tetap lakukan otorisasi eksplisit melalui **Policy** atau `$this->authorize(...)` sebelum mutasi.

## Standar UI/UX (Aesthetics)

Synergy adalah aplikasi premium. Setiap komponen baru harus:
- Mengikuti tema **Dark Glassmorphism**.
- Menggunakan **Smooth Transitions** (Inertia progress bar + CSS transitions).
- Menghindari warna default browser (gunakan palet warna yang sudah ditetapkan di `index.css`).

## Pengiriman Data (Inertia Props)

Gunakan **Eloquent Resources** untuk mengirim data ke frontend guna memastikan transformasi data yang bersih:
```php
return Inertia::render('Trade/Index', [
    'trades' => TradeResource::collection($trades),
]);
```

## Git Workflow

1. Buat branch baru dari `main` atau `develop`.
2. Gunakan pesan commit yang deskriptif (contoh: `feat: add symbol pinning on watchlist`).
3. Pastikan sudah menjalankan `npm run build` sebelum final deployment jika diperlukan verifikasi aset manifest.

---
> [!TIP]
> Gunakan `php artisan make:request` untuk validasi form. Jangan melakukan validasi langsung di dalam method controller.
