# UMKM Lokal — Marketplace UMKM Multi-Vendor (MVP)

Marketplace Bahasa Indonesia untuk UMKM berbasis PHP MVC, Twig, Bootstrap, dan Eloquent. Pembeli menjelajahi katalog banyak toko, pesan tanpa akun, lalu **ambil di toko atau diantar lokal** (ongkir flat per toko). MVP mencakup katalog, pencarian/filter, autentikasi penjual, keranjang, checkout per toko, dan dashboard penjual.

## Menjalankan lokal

1. Pastikan PHP 7.4+, Composer, dan MySQL aktif.
2. Salin `.env.example` menjadi `.env`, lalu isi kredensial database.
3. Install dependensi:
   ```bash
   composer install
   ```
4. Buat database dan tabel:
   ```bash
   php setup_db.php
   php public/migrate.php
   php database/seed.php
   ```
5. Jalankan (cukup perintah pendek ini):
   ```bash
   composer serve
   ```
   Setara dengan `php -S 0.0.0.0:8000 router.php`.
6. Buka `http://localhost:8000`.

Akun seed: `admin` / `password123` (ubah password setelah install). Dashboard penjual: `/seller` — penjual daftar lewat `/register` lalu disetujui admin.
Akun seed admin: `admin` / `password123`. Dashboard admin: `/admin` (persetujuan penjual, pengguna, kategori, produk, pesanan).

Checkout tanpa login: pembeli pilih produk dari satu toko, isi nama + WA, pilih **ambil di toko** atau **diantar** (alamat + ongkir flat toko), lalu dapat kode pesanan dan bayar QRIS atau tunai (tanpa payment gateway — verifikasi manual oleh penjual). Untuk QRIS, pembeli dapat mengunggah foto/struk bukti pembayaran di halaman detail pesanan; bukti tampil ke penjual dan admin untuk diverifikasi sebelum **Tandai lunas**. Lihat `UMKM.md` untuk skema lengkap.

## Menjalankan langsung (tanpa Docker/Podman)

Aplikasi berjalan langsung dengan PHP built-in server (`composer serve`) dan
terhubung ke MySQL/MariaDB lokal melalui `.env`. Untuk deployment di
subdirectory, set `APP_BASE_PATH=/nama-folder` (contoh: `APP_BASE_PATH=/umkm`).
Bila MySQL berjalan di port selain 3306, isi `DB_PORT` di `.env`.
Folder `uploads/` di root proyek harus bisa ditulis oleh user web server
Apache/Nginx (mis. `chmod 775 uploads`) agar foto produk, foto toko, QRIS, dan
foto kategori hasil upload tampil di situs.

## 🚀 Fitur

- **Arsitektur MVC**: Pemisahan logika yang bersih (Model-View-Controller).
- **Twig Template Engine**: Templating yang cepat, aman, dan fleksibel.
- **Eloquent ORM**: Implementasi ActiveRecord yang kuat dari Laravel untuk interaksi database.
- **Sistem Migrasi**: Manajemen skema database yang sederhana dan kompatibel dengan Eloquent.
- **Integrasi Bootstrap 5**: Komponen UI responsif yang siap digunakan.
- **Routing Tanpa Konfigurasi**: Routing otomatis berdasarkan nama controller dan method (`/controller/method/param`).

## 📦 Instalasi

1. **Clone repositori**:
   ```bash
   git clone <url-repositori> umkm
   cd umkm
   ```

2. **Install Dependensi**:
   ```bash
   composer install
   ```

3. **Konfigurasi Database**:
   Edit file `config/config.php` dengan kredensial database Anda:
   ```php
   return [
       'host' => '127.0.0.1',
       'dbname' => 'nama_database_anda',
       'user' => 'root',
       'pass' => '',
   ];
   ```

4. **Setup Database**:
   Jalankan skrip pembatu untuk membuat database jika belum ada:
   ```bash
   php setup_db.php
   ```

5. **Jalankan Migrasi**:
   ```bash
   php public/migrate.php
   ```

6. **Jalankan Aplikasi**:
   ```bash
   php -S localhost:8000 -t . router.php
   ```
   Buka `http://localhost:8000` di browser Anda.

## 📁 Struktur Direktori

- `app/`: Kode aplikasi Anda.
    - `Controllers/`: Menangani logika dan mengembalikan tampilan (views).
    - `Models/`: Model Eloquent (Tabel Database).
    - `Views/`: Template Twig.
- `config/`: File konfigurasi.
- `core/`: File inti framework (Jangan diubah kecuali Anda tahu apa yang Anda lakukan).
- `database/migrations/`: Definisi skema database.
 - `public/`: Penyimpanan file publik seperti logo, upload, dan skrip migrasi.
 - `index.php`: Titik masuk web aplikasi.

## 🛠 Penggunaan

### Controller
Buat controller baru di `app/Controllers/`. Nama class harus diakhiri dengan `Controller`.

```php
namespace App\Controllers;
use Core\Controller;

class BlogController extends Controller
{
    public function index()
    {
        $this->view('blog/index', ['title' => 'Blog Saya']);
    }
}
```

### Routing
Route mengikuti pola: `http://localhost:8000/NamaController/NamaMethod/Parameter`.
- `/user` -> `UserController::index()`
- `/user/create` -> `UserController::create()`
- `/blog/show/1` -> `BlogController::show(1)`

### Model
Buat model Eloquent di `app/Models/`.

```php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $table = 'posts';
    protected $fillable = ['title', 'content'];
}
```

### View
Buat template Twig di `app/Views/`. Anda bisa mewarisi (extend) layout utama.

```twig
{% extends "layout.twig" %}

{% block content %}
    <h1>{{ title }}</h1>
{% endblock %}
```

### Migrasi
Buat file migrasi di `database/migrations/`. 

```php
use Illuminate\Database\Capsule\Manager as Capsule;

class _002_create_posts
{
    public function up()
    {
        Capsule::schema()->create('posts', function ($table) {
            $table->increments('id');
            $table->string('title');
            $table->text('content');
            $table->timestamps();
        });
    }
}
```

## ✨ Format kode

- PHP: Laravel Pint (`pint.json`) — `composer format` / `composer format:test`
- Twig: Twig CS Fixer (`.twig-cs-fixer.php`) — `composer format:twig` / `composer format:twig:test`
- HTML di dalam Twig: Prettier + `@zackad/prettier-plugin-twig` (`.prettierrc.json`, butuh `npm install`) — `npm run format:twig` / `npm run format:twig:check`

## 📜 Lisensi
NORION adalah perangkat lunak open-source di bawah lisensi MIT.
