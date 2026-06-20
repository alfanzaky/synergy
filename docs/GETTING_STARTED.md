# Getting Started - Synergy Development

Selamat datang di tim pengembangan Synergy! Dokumen ini akan membantu Anda menyiapkan lingkungan pengembangan lokal.

## Persyaratan Sistem

Pastikan mesin Anda memiliki dependensi berikut:
- **PHP**: `^8.3` (sesuai `composer.json`; audit lokal 15 Mei 2026 berjalan di PHP 8.4)
- **Node.js** dan **NPM**
- **Composer**
- **Database**: MySQL direkomendasikan jika Anda ingin mengikuti workflow lokal yang sama dengan test suite
- **Redis**: diperlukan jika environment Anda diarahkan ke Redis atau Anda ingin menjalankan workflow realtime/maintenance yang mendekati production

## Langkah Instalasi

1. **Clone Repository**
   ```bash
   git clone <repository-url>
   cd synergy
   ```

2. **Instal Dependensi Backend**
   ```bash
   composer install
   ```

3. **Instal Dependensi Frontend**
   ```bash
   npm install
   ```

4. **Konfigurasi Environment**
   Salin file `.env.example` ke `.env` lalu generate app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Default penting dari `.env.example` saat ini:
   - `DB_CONNECTION=sqlite`
   - `SESSION_DRIVER=database`
   - `QUEUE_CONNECTION=database`
   - `CACHE_STORE=database`
   - `BROADCAST_CONNECTION=log`

5. **Setup Database**
   Pilih salah satu pendekatan berikut:

   - **SQLite minimum setup**
     Pastikan file SQLite tersedia lalu sesuaikan `DB_DATABASE` bila perlu:
     ```bash
     touch database/database.sqlite
     ```

   - **MySQL setup (direkomendasikan untuk parity dengan test suite)**
     Sesuaikan `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

   Setelah database siap, jalankan migrasi dan seed:
   ```bash
   php artisan migrate --seed
   ```

6. **Menjalankan Development Stack**
   Cara termudah adalah memakai script Composer berikut:
   ```bash
   composer dev
   ```
   Script ini akan menjalankan:
   - `php artisan serve`
   - `php artisan queue:listen --tries=1 --timeout=0`
   - `php artisan pail --timeout=0`
   - `npm run dev`
   - `php artisan reverb:start`

7. **Opsional: Bootstrap Cepat**
   Jika Anda ingin workflow bootstrap satu perintah setelah `.env` siap, tersedia juga:
   ```bash
   composer setup
   ```

## Infrastruktur Lokal

### Queue, Vite, Reverb, dan Logs
Jika tidak menggunakan `composer dev`, jalankan service berikut secara manual di terminal terpisah:
- `php artisan serve`
- `php artisan queue:listen --tries=1 --timeout=0`
- `php artisan reverb:start`
- `npm run dev`

Perintah build frontend tetap:
```bash
npm run build
```

### Broadcast / Reverb
Frontend realtime saat ini memakai `resources/js/bootstrap.js` dengan Echo + Reverb. Jika Anda ingin live update websocket berjalan lokal, lengkapi `.env` dengan variabel yang dipakai oleh `config/broadcasting.php` dan Vite:
- `BROADCAST_CONNECTION=reverb`
- `REVERB_APP_ID`
- `REVERB_APP_KEY`
- `REVERB_APP_SECRET`
- `REVERB_HOST`
- `REVERB_PORT`
- `REVERB_SCHEME`
- `VITE_REVERB_APP_KEY`
- `VITE_REVERB_HOST`
- `VITE_REVERB_PORT`
- `VITE_REVERB_SCHEME`

Jika Anda tetap memakai `.env.example` apa adanya, broadcast default masih `log`, bukan Reverb.

### Redis
`.env.example` sudah menyediakan variabel `REDIS_*`, tetapi aplikasi minimum masih bisa boot dengan queue/cache database default. Namun ada beberapa alur yang memang relevan dengan Redis:
- command maintenance `mt5:clean-orphans` menggunakan Redis scan
- environment yang diarahkan ke Redis akan gagal jika service Redis tidak berjalan

Pada audit 15 Mei 2026, Boost juga menangkap error runtime `Connection refused [tcp://127.0.0.1:6379]` ketika environment menunjuk ke Redis lokal yang belum aktif. Jika Anda memilih setup Redis, pastikan servicenya benar-benar berjalan.

## Akun Demo
Setelah menjalankan `db:seed`, akun demo yang saat ini tersedia di `DatabaseSeeder` adalah:
- `free@synergy.test` / `password`
- `pro@synergy.test` / `password`

## Pengujian Lokal

Perintah utama untuk test:
```bash
composer test
php artisan test
```

Perhatikan bahwa `phpunit.xml` saat ini meng-overwrite environment test menjadi:
- `DB_CONNECTION=mysql`
- `DB_DATABASE=synergy_test`
- `DB_USERNAME=root`
- `DB_PASSWORD=root123`
- `QUEUE_CONNECTION=sync`
- `CACHE_STORE=array`
- `SESSION_DRIVER=array`

`phpunit.xml` tidak meng-overwrite `DB_HOST` dan `DB_PORT`, jadi untuk koneksi MySQL test suite akan fallback ke konfigurasi default Laravel saat ini:
- `DB_HOST=127.0.0.1`
- `DB_PORT=3306`

### Setup Database Test MySQL

Workflow paling aman saat ini adalah menyiapkan database test terpisah bernama `synergy_test` dan **jangan** mengarahkan test ke database development utama Anda.

1. Buat database test sekali:
   ```bash
   mysql -u root -p
   ```
   Lalu di prompt MySQL:
   ```sql
   CREATE DATABASE IF NOT EXISTS synergy_test
   CHARACTER SET utf8mb4
   COLLATE utf8mb4_unicode_ci;
   ```

2. Pastikan user/kredensial yang diasumsikan oleh `phpunit.xml` benar-benar bisa mengakses database itu:
   - username: `root`
   - password: `root123`

3. Verifikasi database test sudah ada:
   ```bash
   mysql -u root -p -e "SHOW DATABASES LIKE 'synergy_test';"
   ```

Jika password root lokal Anda berbeda dari `root123`, test suite tidak akan bisa connect sampai akses MySQL lokal Anda diselaraskan dengan asumsi repo saat ini.

### Reset Schema Database Test dengan Aman

Jika Anda ingin membersihkan schema test secara manual sebelum menjalankan suite besar atau setelah migration drift, gunakan command berikut agar reset hanya menyasar database test:

```bash
DB_CONNECTION=mysql \
DB_HOST=127.0.0.1 \
DB_PORT=3306 \
DB_DATABASE=synergy_test \
DB_USERNAME=root \
DB_PASSWORD=root123 \
php artisan migrate:fresh --force
```

Jika Anda memang ingin mengisi database test dengan data seeder untuk inspeksi manual, gunakan:

```bash
DB_CONNECTION=mysql \
DB_HOST=127.0.0.1 \
DB_PORT=3306 \
DB_DATABASE=synergy_test \
DB_USERNAME=root \
DB_PASSWORD=root123 \
php artisan migrate:fresh --seed --force
```

> [!WARNING]
> Jangan menjalankan `php artisan migrate:fresh` tanpa env inline di atas jika `.env` Anda menunjuk ke database development utama, karena command tersebut akan bekerja terhadap koneksi aktif environment lokal Anda.

### Menjalankan Focused Tests

Contoh focused test run:

```bash
php artisan test tests/Feature/TradeCreationFlowTest.php
php artisan test tests/Feature/TradeJournalOwnershipScopingTest.php
php artisan test --filter=SyncMT5DataJobTest
```

Untuk reliabilitas, anggap focused test yang memakai database tetap membutuhkan `synergy_test` siap dipakai, kecuali file test tersebut secara eksplisit mengoverride koneksi database sendiri.

### Menjalankan Full Suite

Untuk seluruh suite:

```bash
composer test
php artisan test
```

`composer test` saat ini hanya:
1. membersihkan config cache
2. menjalankan `php artisan test`

Artinya, full suite tetap memakai asumsi `phpunit.xml` untuk `synergy_test`, `root`, dan `root123`.

---
> [!IMPORTANT]
> Pastikan `APP_URL` di `.env` sesuai dengan alamat yang benar-benar Anda gunakan, misalnya `http://127.0.0.1:8000` saat menjalankan `php artisan serve`, karena Inertia.js dan Ziggy bergantung pada referensi URL ini.
