# Design System — UMKM Lokal

Tema **hijau segar UMKM** dengan gaya **bersih minimalis**: whitespace lega,
shadow sangat tipis (garis tepi yang memisahkan kartu), radius konsisten.
Fondasi di `app/Views/layout.twig` — variabel di `:root` (terang) dan
`[data-theme="dark"]` (gelap). Pilihan tema tersimpan di `localStorage`
(`umkm-theme`), default mengikuti `prefers-color-scheme`.

## Warna (terang)

| Token | Nilai | Peran |
|---|---|---|
| `--primary` | `#117A43` | Hijau segar — CTA, harga, status aktif |
| `--secondary` | `#0C3B2A` | Hijau hutan — banner, teks brand |
| `--accent` | `#F2B33D` | Kunyit — aksen kecil & ring fokus |
| `--bg` | `#F5F7F3` | Latar halaman |
| `--surface` | `#FFFFFF` | Kartu, header, sidebar, panel |
| `--surface2` / `--bg2` | `#EDF3EC` | Chip, hover, kepala tabel |
| `--ink` | `#132219` | Teks utama |
| `--muted` | `#5C6F62` | Teks sekunder |
| `--line` / `--line-soft` | `#DFE7DC` / `#E8EFE6` | Garis tepi |
| danger / info | `#B42318` / `#14666B` | Error-hapus / status Dikirim |

## Warna (gelap)

Latar `#0E1512`, permukaan `#16211B`, permukaan-2 `#203126`, teks `#EAF2EC`,
muted `#A3B8AA`. `--primary` diterangkan menjadi `#3DBD78` agar kontras di
latar gelap; teks di atas tombol hijau terang memakai hijau sangat gelap
(`#06130C`), bukan putih.

## Tipografi & bentuk

- Font: **Plus Jakarta Sans**. Judul ketat, target sentuh ≥44px.
- Sudut **tajam** (radius 0) di semua komponen dan **tanpa border dekoratif** —
  pemisahan memakai kontras latar permukaan dan shadow. Pengecualian kecil
  hanya sakelar (switch) dan radio agar tetap terbaca sebagai kontrol. Input
  dibedakan lewat isian `surface2` dan ring fokus, bukan garis border.
- Kartu produk terangkat halus (`translateY(-2px)`) saat hover; harga memakai
  `.gf-price` (hijau primer, tebal).

## Komponen

- **Toggle tema**: tombol pill di header publik dan panel penjual/admin
  (ikon bulan/matahari + label Gelap/Terang). Script inisial di `<head>`
  mencegah kedipan saat halaman dimuat.
- **Kartu produk**: foto, nama 1 baris, toko • kategori, info antar, stok,
  harga hijau + Tambah.
- **Checkout**: pilihan Ambil/Diantar per toko, ringkasan ongkir langsung
  berubah; alamat + WA wajib bila diantar.
- **Status**: ambil = …→ Siap Diambil → Selesai; antar = …→ Dikirim → Selesai.
- **Panel**: sidebar off-canvas di HP; di gelap sidebar/tabel/panel login
  menyesuaikan lewat variabel — jangan hardcode `#fff/#000` di template baru,
  pakai `var(--surface)`, `var(--ink)`, `var(--line)`.

## Logo

Marka teks + ikon `bi-shop-window` kotak hijau (fill favicon `#117A43`):
`UMKM` hijau hutan + `Lokal` hijau primer.
