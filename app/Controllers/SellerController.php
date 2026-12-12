<?php

namespace App\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Core\Controller;

class SellerController extends Controller
{
    private function user()
    {
        return isset($_SESSION['user']) ? User::find($_SESSION['user']) : null;
    }

    private function seller()
    {
        $u = $this->user();
        if (! $u || $u->role !== 'seller') {
            header('Location: '.app_url('login'));

            return [null, null];
        }

        return [$u, Store::where('user_id', $u->id)->first()];
    }

    private function sellerView($tpl, $menu, $store, $data = [])
    {
        $data['menu'] = $menu;
        $data['chrome'] = 'seller';
        $data['panel'] = 'Kelola Toko';
        $data['store'] = $store;
        $data['activeOrders'] = $store ? Order::where('store_id', $store->id)->whereIn('status', ['Menunggu', 'Diproses'])->count() : 0;
        $this->view($tpl, $data);
    }

    public function index()
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $orders = $s ? Order::with('items.product')->where('store_id', $s->id)->orderBy('id', 'desc')->limit(20)->get() : [];
        $today = date('Y-m-d');
        $this->sellerView('seller/dashboard', 'dashboard', $s, [
            'title' => 'Dashboard Penjual',
            'orders' => $orders,
            'revenueToday' => $s ? (float) Order::where('store_id', $s->id)->whereDate('created_at', $today)->where('status', '!=', 'Dibatalkan')->sum('total') : 0,
            'revenueTotal' => $s ? (float) Order::where('store_id', $s->id)->where('status', '!=', 'Dibatalkan')->sum('total') : 0,
            'doneCount' => $s ? Order::where('store_id', $s->id)->where('status', 'Selesai')->count() : 0,
            'productCount' => $s ? Product::where('store_id', $s->id)->where('active', true)->count() : 0,
        ]);
    }

    public function orders()
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $status = $_GET['status'] ?? '';
        $query = Order::with('items.product')->where('store_id', $s->id)->orderBy('id', 'desc')->limit(200);
        if (in_array($status, ['Menunggu', 'Diproses', 'Siap Diambil', 'Dikirim', 'Selesai', 'Dibatalkan'], true)) {
            $query->where('status', $status);
        }
        $this->sellerView('seller/orders', 'orders', $s, ['title' => 'Pesanan Masuk', 'orders' => $query->get(), 'status' => $status]);
    }

    private function ownOrder($id)
    {
        [$u,$s] = [$this->user(), null];
        if (! $u || $u->role !== 'seller') {
            return null;
        }
        $s = Store::where('user_id', $u->id)->first();
        if (! $s) {
            return null;
        }

        return Order::where('id', $id)->where('store_id', $s->id)->first();
    }

    public function status($id, $to)
    {
        $to = urldecode($to);
        $o = $this->ownOrder($id);
        if ($o && $o->transitionTo($to)) {
            $this->toast('Status pesanan diubah menjadi '.$to.'.');
        } else {
            $this->toast('Transisi status tidak valid untuk pesanan ini.', 'danger');
        }
        header('Location: '.app_url(strpos($_SERVER['HTTP_REFERER'] ?? '', '/detail/') !== false ? 'seller/detail/'.$id : 'seller/orders'));
    }

    public function paid($id)
    {
        $o = $this->ownOrder($id);
        if ($o && $o->markPaid()) {
            $this->toast('Pesanan ditandai lunas.');
        } else {
            $this->toast('Pesanan tidak bisa ditandai lunas.', 'danger');
        }
        header('Location: '.app_url(strpos($_SERVER['HTTP_REFERER'] ?? '', '/detail/') !== false ? 'seller/detail/'.$id : 'seller/orders'));
    }

    public function products()
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $this->sellerView('seller/products', 'products', $s, [
            'title' => 'Kelola Produk',
            'products' => $s ? Product::where('store_id', $s->id)->orderBy('id', 'desc')->get() : [],
        ]);
    }

    private function uploadImage($file, &$error)
    {
        $error = null;
        if (! $file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'gagal';

            return null;
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            $error = 'besar';

            return null;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $mime = $finfo->file($file['tmp_name']);
        if (! isset($map[$mime]) || ! @getimagesize($file['tmp_name'])) {
            $error = 'tipe';

            return null;
        }
        $dir = __DIR__.'/../../public/uploads';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = bin2hex(random_bytes(12)).'.'.$map[$mime];
        if (! move_uploaded_file($file['tmp_name'], $dir.'/'.$name)) {
            $error = 'gagal';

            return null;
        }

        return '/uploads/'.$name;
    }

    private function removeLocalImage($path)
    {
        if ($path && str_starts_with($path, '/uploads/')) {
            @unlink(__DIR__.'/../../public'.$path);
        }
    }

    public function save()
    {
        [$u,$s] = [$this->user(), null];
        if (! $u || $u->role !== 'seller') {
            header('Location: '.app_url('seller'));

            return;
        }
        $s = Store::firstOrCreate(['user_id' => $u->id], ['name' => trim($_POST['store'] ?? 'Toko '.$u->name) ?: 'Toko '.$u->name, 'approved' => true]);
        $name = substr(trim($_POST['name'] ?? ''), 0, 100);
        if ($name === '') {
            $this->toast('Nama produk wajib diisi.', 'danger');
            header('Location: '.app_url('seller/create'));

            return;
        }
        $catId = ($_POST['category'] ?? '') !== '' && Category::find((int) $_POST['category']) ? (int) $_POST['category'] : null;
        $image = $this->uploadImage($_FILES['photo'] ?? null, $uploadError);
        if ($uploadError) {
            header('Location: '.app_url('seller/create?upload='.$uploadError));

            return;
        }
        Product::create([
            'store_id' => $s->id,
            'category_id' => $catId,
            'name' => $name,
            'description' => substr(trim($_POST['description'] ?? ''), 0, 500),
            'price' => max(0, (int) ($_POST['price'] ?? 0)),
            'stock' => max(0, (int) ($_POST['stock'] ?? 0)),
            'image' => $image ?? (substr(trim($_POST['image'] ?? ''), 0, 255) ?: null),
            'active' => true,
        ]);
        $this->toast('Produk berhasil ditambahkan.');
        header('Location: '.app_url('seller/products'));
    }

    public function create()
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $uploadMsg = ['besar' => 'Foto terlalu besar (maks 2MB).', 'tipe' => 'Format foto harus JPG, PNG, WebP, atau GIF.', 'gagal' => 'Upload foto gagal, coba lagi.'][$_GET['upload'] ?? ''] ?? null;
        $this->sellerView('seller/product_create', 'products', $s, ['title' => 'Tambah Produk', 'categories' => Category::all(), 'uploadMsg' => $uploadMsg]);
    }

    public function edit($id)
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $p = Product::where('id', (int) $id)->where('store_id', $s->id)->first();
        if (! $p) {
            header('Location: '.app_url('seller/products'));

            return;
        }
        $this->sellerView('seller/product_form', 'products', $s, ['title' => 'Ubah Produk', 'p' => $p, 'categories' => Category::all(), 'uploadMsg' => ['besar' => 'Foto terlalu besar (maks 2MB).', 'tipe' => 'Format foto harus JPG, PNG, WebP, atau GIF.', 'gagal' => 'Upload foto gagal, coba lagi.'][$_GET['upload'] ?? ''] ?? null]);
    }

    public function update($id)
    {
        [$u,$s] = [$this->user(), null];
        if (! $u || $u->role !== 'seller') {
            header('Location: '.app_url('seller'));

            return;
        }
        $s = Store::where('user_id', $u->id)->first();
        $p = Product::where('id', (int) $id)->where('store_id', $s->id)->first();
        if ($p) {
            $name = substr(trim($_POST['name'] ?? $p->name), 0, 100);
            if ($name === '') {
                $this->toast('Nama produk wajib diisi.', 'danger');
                header('Location: '.app_url('seller/edit/'.$p->id));

                return;
            }
            $catId = ($_POST['category'] ?? '') !== '' && Category::find((int) $_POST['category']) ? (int) $_POST['category'] : null;
            $image = $this->uploadImage($_FILES['photo'] ?? null, $uploadError);
            if ($uploadError) {
                header('Location: '.app_url('seller/edit/'.$p->id.'?upload='.$uploadError));

                return;
            }
            $url = substr(trim($_POST['image'] ?? ''), 0, 255);
            $newImage = $image ?? ($url !== '' ? $url : $p->image);
            if ($image && $newImage !== $p->image) {
                $this->removeLocalImage($p->image);
            }
            $p->update([
                'category_id' => $catId,
                'name' => $name,
                'description' => substr(trim($_POST['description'] ?? ''), 0, 500),
                'price' => max(0, (int) ($_POST['price'] ?? $p->price)),
                'stock' => max(0, (int) ($_POST['stock'] ?? $p->stock)),
                'image' => $newImage,
            ]);
            $this->toast('Produk berhasil diubah.');
        }
        header('Location: '.app_url('seller/products'));
    }

    public function toggle($id)
    {
        [$u,$s] = [$this->user(), null];
        if (! $u || $u->role !== 'seller') {
            header('Location: '.app_url('seller'));

            return;
        }
        $s = Store::where('user_id', $u->id)->first();
        $p = Product::where('id', (int) $id)->where('store_id', $s->id)->first();
        if ($p) {
            $p->update(['active' => ! $p->active]);
            if (($_GET['format'] ?? '') === 'json') {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'active' => (bool) $p->active, 'label' => $p->active ? 'Aktif' : 'Nonaktif']);

                return;
            }
            $this->toast($p->active ? 'Produk berhasil diaktifkan.' : 'Produk berhasil dinonaktifkan.');
        }
        header('Location: '.app_url('seller/products'));
    }

    public function delete($id)
    {
        [$u,$s] = [$this->user(), null];
        if (! $u || $u->role !== 'seller') {
            header('Location: '.app_url('seller'));

            return;
        }
        $s = Store::where('user_id', $u->id)->first();
        $p = Product::where('id', (int) $id)->where('store_id', $s->id)->first();
        if ($p) {
            $this->removeLocalImage($p->image);
            $p->delete();
            $this->toast('Produk berhasil dihapus.');
        }
        header('Location: '.app_url('seller/products'));
    }

    public function store()
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $uploadMsg = ['besar' => 'Foto terlalu besar (maks 2MB).', 'tipe' => 'Format foto harus JPG, PNG, WebP, atau GIF.', 'gagal' => 'Upload foto gagal, coba lagi.'][$_GET['upload'] ?? ''] ?? null;
        $this->sellerView('seller/store', 'store', $s, ['title' => 'Profil Toko', 'uploadMsg' => $uploadMsg]);
    }

    public function updateStore()
    {
        [$u,$s] = [$this->user(), null];
        if (! $u || $u->role !== 'seller') {
            header('Location: '.app_url('seller'));

            return;
        }
        $s = Store::firstOrCreate(['user_id' => $u->id], ['name' => 'Toko '.$u->name, 'approved' => true]);
        $qris = $this->uploadImage($_FILES['qris'] ?? null, $uploadError);
        if ($uploadError) {
            header('Location: '.app_url('seller/store?upload='.$uploadError));

            return;
        }
        $photo = $this->uploadImage($_FILES['photo'] ?? null, $uploadError);
        if ($uploadError) {
            header('Location: '.app_url('seller/store?upload='.$uploadError));

            return;
        }
        $storeName = substr(trim($_POST['name'] ?? ''), 0, 100);
        $data = [
            'name' => $storeName !== '' ? $storeName : $s->name,
            'description' => substr(trim($_POST['description'] ?? ''), 0, 500),
            'address' => substr(trim($_POST['address'] ?? ''), 0, 255) ?: null,
            'opening_hours' => substr(trim($_POST['opening_hours'] ?? ''), 0, 100) ?: null,
            'delivery_fee' => ! empty($_POST['serves_delivery']) ? max(0, (int) ($_POST['delivery_fee'] ?? 0)) : null,
        ];
        if ($qris) {
            $this->removeLocalImage($s->qris_image);
            $data['qris_image'] = $qris;
        }
        if ($photo) {
            $this->removeLocalImage($s->photo);
            $data['photo'] = $photo;
        }
        $s->update($data);
        $this->toast('Profil toko berhasil disimpan.');
        header('Location: '.app_url('seller/store'));
    }

    public function detail($id)
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $o = $this->ownOrder($id);
        if (! $o) {
            header('Location: '.app_url('seller/orders'));

            return;
        }
        $o->load('items.product');
        $this->sellerView('seller/order_detail', 'orders', $s, ['title' => 'Detail Pesanan '.$o->pickup_code, 'o' => $o]);
    }

    public function profile()
    {
        [$u,$s] = $this->seller();
        if (! $u) {
            return;
        }
        $this->sellerView('seller/profile', 'profile', $s, ['title' => 'Akun Saya', 'u' => $u]);
    }

    public function updateProfile()
    {
        [$u,$s] = [$this->user(), null];
        if (! $u || $u->role !== 'seller') {
            header('Location: '.app_url('seller'));

            return;
        }
        $name = substr(trim($_POST['name'] ?? $u->name), 0, 100);
        $username = substr(trim($_POST['username'] ?? $u->username), 0, 50);
        $phone = substr(trim($_POST['phone'] ?? ''), 0, 20);
        $data = ['name' => $name !== '' ? $name : $u->name];
        if ($username !== '' && preg_match('/^[A-Za-z0-9_.-]+$/', $username) && ! User::where('username', $username)->where('id', '!=', $u->id)->exists()) {
            $data['username'] = $username;
        }
        if ($phone === '' || preg_match('/^[+0-9][0-9 \-]{7,17}$/', $phone)) {
            $data['phone'] = $phone !== '' ? $phone : null;
        }
        $password = $_POST['password'] ?? '';
        if ($password !== '' && strlen($password) >= 6) {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        } elseif ($password !== '') {
            $this->toast('Password baru minimal 6 karakter.', 'danger');
            header('Location: '.app_url('seller/profile'));

            return;
        }
        $u->update($data);
        $this->toast('Profil akun berhasil disimpan.');
        header('Location: '.app_url('seller/profile'));
    }
}
