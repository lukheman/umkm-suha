# UMKM Lokal — Marketplace UMKM

Aplikasi ini adalah **marketplace publik untuk UMKM**: pembeli menemukan banyak
toko UMKM dalam satu katalog, memesan tanpa perlu akun, dan menerima pesanan
dengan dua cara — **ambil di toko** atau **diantar lokal**.

## 1. Pembeli tanpa login

- Pembeli **tidak perlu daftar / login**. Cukup jelajahi katalog → tambah ke
  keranjang → checkout.
- Identitas pesanan = **nama pemesan** (wajib) + **no. WA**.
- Lacak status tanpa akun lewat halaman **Lacak** (`/home/track`) memakai kode
  grup atau kode pesanan (contoh: `T1-001`).
- Akun hanya untuk **penjual/UMKM** (kelola toko, produk, pesanan) dan **admin**.

## 2. Ambil di toko atau diantar (per toko, saat checkout)

- Setiap toko memilih saat checkout: **Ambil di toko** atau **Diantar**.
- Toko yang belum mengaktifkan antar (`delivery_fee` = `null` di Profil Toko)
  hanya menawarkan ambil di toko.
- Ongkir antar adalah **flat per toko**, diatur penjual di Profil Toko
  (`0` = gratis antar). Biaya masuk ke total pesanan dan tersimpan di
  `orders.shipping_cost`.
- Untuk pesanan antar, **alamat dan No. WA wajib diisi** — penjual perlu
  menghubungimu dan tahu tujuan antar. Satu checkout dengan beberapa toko
  boleh berbeda cara terima per toko; alamat antar yang diisi dipakai untuk
  semua pesanan yang diantar.
- Satu pesanan = satu toko, dengan satu kode pesanan (`T{store_id}-{urutan}`).

## 3. Metode pembayaran: QRIS + Tunai

| Metode | Cara kerja |
|---|---|
| **QRIS** | Pembeli scan QR milik toko, lalu mengunggah foto/struk bukti pembayaran di halaman **Detail Pesanan**. Bukti tampil di dashboard penjual dan admin untuk diverifikasi, lalu penjual menekan **Tandai lunas**. |
| **Tunai** | Bayar cash saat ambil di toko, atau saat pesanan diantar. |

Status bayar per pesanan: `Belum bayar` → `Lunas` (diverifikasi penjual).
Bukti pembayaran disimpan di `orders.payment_proof` (file di folder `uploads/`)
dengan waktu unggah `orders.payment_proof_at`. Bukti hanya bisa diunggah untuk
pesanan QRIS yang belum lunas dan belum dibatalkan; mengunggah ulang akan
mengganti bukti sebelumnya.

## 4. Status pesanan (per toko)

- Ambil di toko: `Menunggu` → `Diproses` → `Siap Diambil` → `Selesai`
- Diantar: `Menunggu` → `Diproses` → `Dikirim` → `Selesai`
- Atau `Dibatalkan`.

Di dashboard penjual, tombol aksi menyesuaikan jenis pesanan (tombol **Kirim**
untuk antar, **Siap diambil** untuk ambil).

## 5. Yang perlu disiapkan penjual/UMKM

- [ ] Lengkapi **alamat toko** dan **jam buka** di Profil Toko (`/seller/store`).
- [ ] Aktifkan **antar lokal** dan tentukan ongkirnya (atau gratis).
- [ ] Pasang gambar **QRIS** toko di Profil Toko bila menerima QRIS.
- [ ] Pastikan produk aktif dan stok benar — stok berkurang otomatis saat checkout.

## 6. Migrasi dari skema expo lama

Kolom lama (`stores.booth_number`, `orders.pickup_code`, `group_code`) tetap ada
agar data lama tidak rusak, tetapi tidak lagi ditampilkan. Jalankan migrasi
baru (`009_umkm_delivery`) untuk menambah `stores.address`,
`stores.opening_hours`, `stores.delivery_fee`, dan `orders.shipping_cost`.
Toko lama akan berstatus ambil-di-toko sampai penjual mengisi Profil Toko.
