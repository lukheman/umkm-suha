<?php

namespace App\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Core\Controller;

class AdminController extends Controller
{
    private function admin()
    {
        $u = isset($_SESSION['user']) ? User::find($_SESSION['user']) : null;
        if (! $u || $u->role !== 'admin') {
            header('Location: '.app_url('login'));

            return null;
        }

        return $u;
    }

    private function adminView($tpl, $menu, $data = [])
    {
        $data['menu'] = $menu;
        $data['chrome'] = 'admin';
        $data['panel'] = 'Admin';
        $this->view($tpl, $data);
    }

    private function usernameOk($username)
    {
        return $username !== '' && preg_match('/^[A-Za-z0-9_.-]+$/', $username);
    }

    private function phoneOk($phone)
    {
        return $phone === '' || preg_match('/^[+0-9][0-9 \-]{7,17}$/', $phone);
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

    private function uploadErrorMessage($error)
    {
        return ['besar' => 'Foto terlalu besar (maks 2MB).', 'tipe' => 'Format foto harus JPG, PNG, WebP, atau GIF.', 'gagal' => 'Upload foto gagal, coba lagi.'][$error] ?? 'Upload foto gagal, coba lagi.';
    }

    public function index()
    {
        if (! $this->admin()) {
            return;
        }
        $this->adminView('admin/dashboard', 'dashboard', [
            'title' => 'Admin',
            'sellers' => User::where('role', 'seller')->count(),
            'stores' => Store::count(),
            'products' => Product::count(),
            'orders' => Order::count(),
            'revenue' => (float) Order::where('status', '!=', 'Dibatalkan')->sum('total'),
        ]);
    }

    public function sellers()
    {
        if (! $this->admin()) {
            return;
        }
        $rows = User::where('role', 'seller')->orderBy('id')->get();
        foreach ($rows as $u) {
            $store = Store::where('user_id', $u->id)->first();
            $u->store = $store;
            $u->store_name = $store->name ?? null;
            $u->store_id = $store ? $store->id : null;
            $u->store_approved = $store ? (bool) $store->approved : false;
            $u->product_count = $store ? Product::where('store_id', $store->id)->count() : 0;
        }
        $this->adminView('admin/sellers', 'sellers', ['title' => 'Kelola Penjual', 'sellers' => $rows]);
    }

    public function storeSeller()
    {
        if (! $this->admin()) {
            return;
        }
        $name = substr(trim($_POST['name'] ?? ''), 0, 100);
        $username = substr(trim($_POST['username'] ?? ''), 0, 50);
        $password = $_POST['password'] ?? '';
        $storeName = substr(trim($_POST['store_name'] ?? ''), 0, 100);
        $phone = substr(trim($_POST['phone'] ?? ''), 0, 20);
        if ($name !== '' && $this->usernameOk($username) && $this->phoneOk($phone) && $password !== '' && ! User::where('username', $username)->exists()) {
            $u = User::create([
                'name' => $name,
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'seller',
                'phone' => $phone !== '' ? $phone : null,
            ]);
            Store::create([
                'user_id' => $u->id,
                'name' => $storeName !== '' ? $storeName : 'Toko '.$name,
                'approved' => true,
            ]);
            $this->toast('Penjual berhasil ditambahkan.');
        } else {
            $this->toast('Gagal menambahkan. Username sudah terdaftar atau data tidak valid.', 'danger');
        }
        header('Location: '.app_url('admin/sellers'));
    }

    public function updateSeller($id)
    {
        if (! $this->admin()) {
            return;
        }
        $u = User::where('id', (int) $id)->where('role', 'seller')->first();
        if (! $u) {
            $this->toast('Penjual tidak ditemukan.', 'danger');
            header('Location: '.app_url('admin/sellers'));

            return;
        }
        $name = substr(trim($_POST['name'] ?? $u->name), 0, 100);
        $username = substr(trim($_POST['username'] ?? $u->username), 0, 50);
        $data = ['name' => $name !== '' ? $name : $u->name];
        $phone = substr(trim($_POST['phone'] ?? ''), 0, 20);
        if ($this->phoneOk($phone)) {
            $data['phone'] = $phone !== '' ? $phone : null;
        }
        if ($this->usernameOk($username)) {
            $exists = User::where('username', $username)->where('id', '!=', $u->id)->exists();
            if (! $exists) {
                $data['username'] = $username;
            }
        }
        if (trim($_POST['password'] ?? '') !== '') {
            $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        $u->update($data);

        $store = Store::where('user_id', $u->id)->first();
        $storeData = [
            'name' => substr(trim($_POST['store_name'] ?? ($store->name ?? 'Toko '.$data['name'])), 0, 100),
            'approved' => true,
        ];
        if ($store) {
            $store->update($storeData);
        } else {
            $storeData['user_id'] = $u->id;
            Store::create($storeData);
        }
        $this->toast('Penjual berhasil diubah.');
        header('Location: '.app_url('admin/sellers'));
    }

    private function deleteWithStore($u)
    {
        $store = Store::where('user_id', $u->id)->first();
        if ($store) {
            foreach (Product::where('store_id', $store->id)->get() as $p) {
                if ($p->image && str_starts_with($p->image, '/uploads/')) {
                    @unlink(__DIR__.'/../../public'.$p->image);
                }
                $p->delete();
            }
            $store->delete();
        }
        $u->delete();
    }

    public function delSeller($id)
    {
        if (! $this->admin()) {
            return;
        }
        $u = User::where('id', (int) $id)->where('role', 'seller')->first();
        if ($u) {
            $this->deleteWithStore($u);
            $this->toast('Penjual beserta toko & produknya berhasil dihapus.');
        }
        header('Location: '.app_url('admin/sellers'));
    }

    public function toggleStore($id)
    {
        if (! $this->admin()) {
            return;
        }
        $s = Store::find((int) $id);
        if ($s) {
            $s->update(['approved' => ! $s->approved]);
            if (($_GET['format'] ?? '') === 'json') {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'approved' => (bool) $s->approved]);

                return;
            }
            $this->toast($s->approved ? 'Toko ditampilkan di katalog.' : 'Toko disembunyikan dari katalog.');
        }
        header('Location: '.app_url('admin/sellers'));
    }

    public function users()
    {
        if (! $this->admin()) {
            return;
        }
        $this->adminView('admin/users', 'users', ['title' => 'Kelola Pengguna', 'users' => User::orderBy('id')->get()]);
    }

    public function storeUser()
    {
        if (! $this->admin()) {
            return;
        }
        $name = substr(trim($_POST['name'] ?? ''), 0, 100);
        $username = substr(trim($_POST['username'] ?? ''), 0, 50);
        $password = $_POST['password'] ?? '';
        $phone = substr(trim($_POST['phone'] ?? ''), 0, 20);
        $role = in_array($_POST['role'] ?? 'seller', ['admin', 'seller', 'buyer'], true) ? $_POST['role'] : 'seller';
        if ($name !== '' && $this->usernameOk($username) && $this->phoneOk($phone) && $password !== '' && ! User::where('username', $username)->exists()) {
            User::create([
                'name' => $name,
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
                'phone' => $phone !== '' ? $phone : null,
            ]);
            $this->toast('Pengguna berhasil ditambahkan.');
        } else {
            $this->toast('Gagal menambahkan. Username sudah terdaftar atau data tidak valid.', 'danger');
        }
        header('Location: '.app_url('admin/users'));
    }

    public function updateUser($id)
    {
        if (! $this->admin()) {
            return;
        }
        $u = User::find((int) $id);
        if ($u) {
            $name = substr(trim($_POST['name'] ?? $u->name), 0, 100);
            $username = substr(trim($_POST['username'] ?? $u->username), 0, 50);
            $phone = substr(trim($_POST['phone'] ?? ''), 0, 20);
            $data = ['name' => $name !== '' ? $name : $u->name];
            if ($this->phoneOk($phone)) {
                $data['phone'] = $phone !== '' ? $phone : null;
            }
            if ($this->usernameOk($username) && ! User::where('username', $username)->where('id', '!=', $u->id)->exists()) {
                $data['username'] = $username;
            }
            $role = $_POST['role'] ?? $u->role;
            if (in_array($role, ['admin', 'seller', 'buyer'], true)) {
                // Admin tidak bisa menurunkan perannya sendiri lewat form ini.
                $data['role'] = ((int) $_SESSION['user'] === (int) $u->id) ? $u->role : $role;
            }
            if (trim($_POST['password'] ?? '') !== '') {
                $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            $u->update($data);
            $this->toast('Pengguna berhasil diubah.');
        }
        header('Location: '.app_url('admin/users'));
    }

    public function delUser($id)
    {
        if (! $this->admin()) {
            return;
        }
        $u = User::find((int) $id);
        if (! $u) {
            header('Location: '.app_url('admin/users'));

            return;
        }
        if ((int) $_SESSION['user'] === (int) $u->id) {
            $this->toast('Kamu tidak bisa menghapus akunmu sendiri.', 'danger');
            header('Location: '.app_url('admin/users'));

            return;
        }
        if ($u->role === 'seller') {
            $this->deleteWithStore($u);
        } else {
            $u->delete();
        }
        $this->toast('Pengguna berhasil dihapus.');
        header('Location: '.app_url('admin/users'));
    }

    public function categories()
    {
        if (! $this->admin()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim($_POST['name'] ?? '') !== '') {
            $name = substr(trim($_POST['name']), 0, 50);
            $image = $this->uploadImage($_FILES['photo'] ?? null, $uploadError);
            if ($uploadError) {
                $this->toast($this->uploadErrorMessage($uploadError), 'danger');
                header('Location: '.app_url('admin/categories'));

                return;
            }
            Category::firstOrCreate(['name' => $name], ['slug' => strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)), 'image' => $image]);
            $this->toast('Kategori berhasil ditambahkan.');
            header('Location: '.app_url('admin/categories'));

            return;
        }
        $this->adminView('admin/categories', 'categories', ['title' => 'Kelola Kategori', 'categories' => Category::orderBy('id')->get()]);
    }

    public function updateCategory($id)
    {
        if (! $this->admin()) {
            return;
        }
        $c = Category::find((int) $id);
        if ($c) {
            $name = substr(trim($_POST['name'] ?? $c->name), 0, 50);
            $image = $this->uploadImage($_FILES['photo'] ?? null, $uploadError);
            if ($uploadError) {
                $this->toast($this->uploadErrorMessage($uploadError), 'danger');
                header('Location: '.app_url('admin/categories'));

                return;
            }
            $data = [];
            if ($name !== '') {
                $data['name'] = $name;
                $data['slug'] = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
            }
            if ($image) {
                $this->removeLocalImage($c->image);
                $data['image'] = $image;
            }
            $c->update($data);
            $this->toast('Kategori berhasil diubah.');
        }
        header('Location: '.app_url('admin/categories'));
    }

    public function delCategory($id)
    {
        if (! $this->admin()) {
            return;
        }
        if (! Product::where('category_id', (int) $id)->exists()) {
            $c = Category::find((int) $id);
            if ($c) {
                $this->removeLocalImage($c->image);
                $c->delete();
            }
            $this->toast('Kategori berhasil dihapus.');
        } else {
            $this->toast('Kategori masih dipakai produk, tidak bisa dihapus.', 'danger');
        }
        header('Location: '.app_url('admin/categories'));
    }

    public function products()
    {
        if (! $this->admin()) {
            return;
        }
        $rows = Product::orderBy('id', 'desc')->limit(200)->get();
        $stores = Store::orderBy('name')->get();
        $storeMap = [];
        foreach ($stores as $s) {
            $storeMap[$s->id] = $s->name;
        }
        foreach ($rows as $p) {
            $p->store_name = $storeMap[$p->store_id] ?? 'Toko '.$p->store_id;
        }
        $this->adminView('admin/products', 'products', [
            'title' => 'Moderasi Produk',
            'products' => $rows,
            'stores' => $stores,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function storeProduct()
    {
        if (! $this->admin()) {
            return;
        }
        $storeId = (int) ($_POST['store_id'] ?? 0);
        $name = substr(trim($_POST['name'] ?? ''), 0, 100);
        if ($storeId > 0 && $name !== '' && Store::where('id', $storeId)->exists()) {
            Product::create([
                'store_id' => $storeId,
                'category_id' => ($_POST['category_id'] ?? '') !== '' && Category::find((int) $_POST['category_id']) ? (int) $_POST['category_id'] : null,
                'name' => $name,
                'description' => substr(trim($_POST['description'] ?? ''), 0, 500),
                'price' => max(0, (int) ($_POST['price'] ?? 0)),
                'stock' => max(0, (int) ($_POST['stock'] ?? 0)),
                'image' => substr(trim($_POST['image'] ?? ''), 0, 255) ?: null,
                'active' => true,
            ]);
            $this->toast('Produk berhasil ditambahkan.');
        } else {
            $this->toast('Gagal menambahkan. Toko atau nama produk tidak valid.', 'danger');
        }
        header('Location: '.app_url('admin/products'));
    }

    public function toggleProduct($id)
    {
        if (! $this->admin()) {
            return;
        }
        $p = Product::find((int) $id);
        if ($p) {
            $p->update(['active' => ! $p->active]);
            if (($_GET['format'] ?? '') === 'json') {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'active' => (bool) $p->active, 'label' => $p->active ? 'Aktif' : 'Nonaktif']);

                return;
            }
            $this->toast($p->active ? 'Produk berhasil diaktifkan.' : 'Produk berhasil dinonaktifkan.');
        }
        header('Location: '.app_url('admin/products'));
    }

    public function updateProduct($id)
    {
        if (! $this->admin()) {
            return;
        }
        $p = Product::find((int) $id);
        if ($p) {
            $image = $this->uploadImage($_FILES['photo'] ?? null, $uploadError);
            if ($uploadError) {
                $this->toast($this->uploadErrorMessage($uploadError), 'danger');
                header('Location: '.app_url('admin/products'));

                return;
            }
            $name = substr(trim($_POST['name'] ?? $p->name), 0, 100);
            $storeId = (int) ($_POST['store_id'] ?? $p->store_id);
            $url = substr(trim($_POST['image'] ?? ''), 0, 255);
            $newImage = $image ?? ($url !== '' ? $url : $p->image);
            if ($image && $newImage !== $p->image) {
                $this->removeLocalImage($p->image);
            }
            $p->update([
                'store_id' => Store::find($storeId) ? $storeId : $p->store_id,
                'category_id' => ($_POST['category_id'] ?? '') !== '' && Category::find((int) ($_POST['category_id'] ?? 0)) ? (int) $_POST['category_id'] : null,
                'name' => $name !== '' ? $name : $p->name,
                'description' => substr(trim($_POST['description'] ?? $p->description), 0, 500),
                'price' => max(0, (int) ($_POST['price'] ?? $p->price)),
                'stock' => max(0, (int) ($_POST['stock'] ?? $p->stock)),
                'image' => $newImage,
            ]);
            $this->toast('Produk berhasil diubah.');
        }
        header('Location: '.app_url('admin/products'));
    }

    public function deleteProduct($id)
    {
        if (! $this->admin()) {
            return;
        }
        $p = Product::find((int) $id);
        if ($p) {
            $this->removeLocalImage($p->image);
            $p->delete();
            $this->toast('Produk berhasil dihapus.');
        }
        header('Location: '.app_url('admin/products'));
    }

    public function orders()
    {
        if (! $this->admin()) {
            return;
        }
        $status = $_GET['status'] ?? '';
        $query = Order::orderBy('id', 'desc')->limit(200);
        if (in_array($status, ['Menunggu', 'Diproses', 'Siap Diambil', 'Dikirim', 'Selesai', 'Dibatalkan'], true)) {
            $query->where('status', $status);
        }
        $rows = $query->get();
        $storeMap = [];
        foreach (Store::all() as $s) {
            $storeMap[$s->id] = $s->name;
        }
        foreach ($rows as $o) {
            $o->store_name = $storeMap[$o->store_id] ?? 'Toko '.$o->store_id;
        }
        $this->adminView('admin/orders', 'orders', ['title' => 'Semua Pesanan', 'orders' => $rows, 'status' => $status]);
    }

    public function orderDetail($id)
    {
        if (! $this->admin()) {
            return;
        }
        $o = Order::with('items.product')->find((int) $id);
        if (! $o) {
            header('Location: '.app_url('admin/orders'));

            return;
        }
        $o->store_name = ($s = Store::find($o->store_id)) ? $s->name : 'Toko '.$o->store_id;
        $this->adminView('admin/order_detail', 'orders', ['title' => 'Detail Pesanan '.$o->pickup_code, 'o' => $o]);
    }

    public function orderStatus($id, $to)
    {
        if (! $this->admin()) {
            return;
        }
        $o = Order::find((int) $id);
        $to = urldecode($to);
        if ($o && $o->transitionTo($to)) {
            $this->toast('Status pesanan diubah menjadi '.$to.'.');
        } else {
            $this->toast('Transisi status tidak valid untuk pesanan ini.', 'danger');
        }
        header('Location: '.app_url(strpos($_SERVER['HTTP_REFERER'] ?? '', '/orderDetail/') !== false ? 'admin/orderDetail/'.$id : 'admin/orders'));
    }

    public function orderPaid($id)
    {
        if (! $this->admin()) {
            return;
        }
        $o = Order::find((int) $id);
        if ($o && $o->markPaid()) {
            $this->toast('Pesanan ditandai lunas.');
        } else {
            $this->toast('Pesanan tidak bisa ditandai lunas.', 'danger');
        }
        header('Location: '.app_url(strpos($_SERVER['HTTP_REFERER'] ?? '', '/orderDetail/') !== false ? 'admin/orderDetail/'.$id : 'admin/orders'));
    }

    public function reports()
    {
        if (! $this->admin()) {
            return;
        }
        $rate = 5;
        $rows = [];
        $gtotal = $gfee = 0.0;
        foreach (Store::orderBy('name')->get() as $s) {
            $q = Order::where('store_id', $s->id)->where('status', '!=', 'Dibatalkan');
            $total = (float) (clone $q)->sum('total');
            $count = (clone $q)->count();
            $fee = round($total * $rate / 100, 2);
            $rows[] = (object) ['store' => $s, 'count' => $count, 'total' => $total, 'fee' => $fee, 'net' => $total - $fee];
            $gtotal += $total;
            $gfee += $fee;
        }
        $this->adminView('admin/reports', 'reports', [
            'title' => 'Laporan Penjualan',
            'rate' => $rate,
            'rows' => $rows,
            'gtotal' => $gtotal,
            'gfee' => $gfee,
            'gnet' => $gtotal - $gfee,
        ]);
    }
}
