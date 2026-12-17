<?php

namespace App\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Core\Controller;
use Illuminate\Database\Capsule\Manager as Capsule;

class HomeController extends Controller
{
    // Keranjang belanja (session): [product_id => qty], checkout dikelompokkan per toko.
    private function cartGroups()
    {
        $cart = $_SESSION['cart'] ?? [];
        if (! $cart) {
            return [[], 0];
        }
        $ids = array_map('intval', array_keys($cart));
        $byId = [];
        foreach (Product::whereIn('id', $ids)->where('active', true)->get() as $p) {
            $byId[$p->id] = $p;
        }
        $storeIds = [];
        foreach ($byId as $p) {
            $storeIds[] = $p->store_id;
        }
        $storeMap = [];
        if ($storeIds) {
            foreach (Store::whereIn('id', array_unique($storeIds))->get() as $s) {
                $storeMap[$s->id] = $s;
            }
        }
        $groups = [];
        $grand = 0;
        foreach ($cart as $pid => $qty) {
            $pid = (int) $pid;
            $p = $byId[$pid] ?? null;
            if (! $p) {
                continue;
            }
            $qty = max(1, min(99, (int) $qty));
            $p->qty = $qty;
            $p->subtotal = (float) $p->price * $qty;
            $p->store_name = $storeMap[$p->store_id]->name ?? 'Toko '.$p->store_id;
            $sid = $p->store_id;
            if (! isset($groups[$sid])) {
                $groups[$sid] = ['store_id' => $sid, 'store' => $storeMap[$sid] ?? null, 'items' => [], 'subtotal' => 0];
            }
            $groups[$sid]['items'][] = $p;
            $groups[$sid]['subtotal'] += $p->subtotal;
            $grand += $p->subtotal;
        }

        return [array_values($groups), $grand];
    }

    public function cart()
    {
        [$groups,$grand] = $this->cartGroups();
        $this->view('home/cart', ['title' => 'Keranjang', 'groups' => $groups, 'grand' => $grand]);
    }

    public function cartAdd()
    {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, min(99, (int) ($_POST['qty'] ?? 1)));
        $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
        $p = Product::find($pid);
        if (! $p || ! $p->active) {
            if ($ajax) {
                $this->cartJson(false, 'Produk tidak tersedia.');

                return;
            }
            $this->toast('Produk tidak tersedia.', 'danger');
            header('Location: '.app_url(''));

            return;
        }
        $cart = $_SESSION['cart'] ?? [];
        $new = min(99, ($cart[$pid] ?? 0) + $qty);
        if ($new > $p->stock) {
            if ($ajax) {
                $this->cartJson(false, 'Stok tidak cukup. Sisa: '.$p->stock.'.');

                return;
            }
            $this->toast('Stok tidak cukup. Sisa: '.$p->stock.'.', 'danger');
            header('Location: '.app_url('home/store/'.$p->store_id));

            return;
        }
        $cart[$pid] = $new;
        $_SESSION['cart'] = $cart;
        if ($ajax) {
            $this->cartJson(true, $p->name.' ditambahkan ke keranjang.', $pid, $new);

            return;
        }
        $this->toast($p->name.' ditambahkan ke keranjang.');
        header('Location: '.app_url('home/store/'.$p->store_id));
    }

    private function cartJson($ok, $message, $pid = 0, $qty = 0)
    {
        [$count,$total] = $this->cartSummary();
        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok, 'message' => $message, 'count' => $count, 'total' => $total, 'pid' => $pid, 'qty' => $qty]);
    }

    private function cartSummary()
    {
        $cart = $_SESSION['cart'] ?? [];
        $count = array_sum($cart);
        $total = 0;
        if ($cart) {
            $ids = array_map('intval', array_keys($cart));
            foreach (Product::whereIn('id', $ids)->where('active', true)->get() as $p) {
                $total += (float) $p->price * max(1, min(99, (int) ($cart[$p->id] ?? 0)));
            }
        }

        return [$count, $total];
    }

    public function cartUpdate()
    {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = (int) ($_POST['qty'] ?? 1);
        $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
        $cart = $_SESSION['cart'] ?? [];
        $p = $pid ? Product::find($pid) : null;
        $msg = '';
        if ($qty <= 0 || ! $p || ! $p->active || $p->stock < 1) {
            unset($cart[$pid]);
            $msg = 'Item dihapus dari keranjang.';
            if (! $ajax) {
                $this->toast($msg);
            }
        } else {
            $new = min($qty, 10, $p->stock);
            $cart[$pid] = $new;
            if ($new < $qty) {
                $msg = 'Stok tersisa '.$p->stock.'.';
            }
        }
        $_SESSION['cart'] = $cart;
        if ($ajax) {
            $this->cartJson(true, $msg, $pid, $cart[$pid] ?? 0);

            return;
        }
        header('Location: '.app_url('home/cart'));
    }

    public function cartRemove($id)
    {
        $cart = $_SESSION['cart'] ?? [];
        unset($cart[(int) $id]);
        $_SESSION['cart'] = $cart;
        $this->toast('Item dihapus dari keranjang.');
        header('Location: '.app_url('home/cart'));
    }

    public function index()
    {
        $q = $_GET['q'] ?? '';
        $cat = $_GET['category'] ?? '';
        try {
            $query = Product::where('active', true)
                ->when($q, function ($x) use ($q) {
                    $x->where('name', 'like', '%'.$q.'%');
                })
                ->when($cat, function ($x) use ($cat) {
                    $x->where('category_id', $cat);
                });
            $products = $query->orderBy('id', 'desc')->get();
            $stores = Store::where('approved', true)->get();
            $approvedIds = [];
            foreach ($stores as $s) {
                $approvedIds[] = $s->id;
            }
            $products = $products->filter(fn ($p) => in_array($p->store_id, $approvedIds))->values();
            $categories = Category::all();
            $storeMap = [];
            $deliveryMap = [];
            foreach ($stores as $s) {
                $storeMap[$s->id] = $s->name;
                $deliveryMap[$s->id] = $s->delivery_fee ?? null;
            }
            $catMap = [];
            foreach ($categories as $c) {
                $catMap[$c->id] = $c->name;
            }
            $catImages = [];
            foreach ($categories as $c) {
                if ($c->image) {
                    $catImages[$c->id] = $c->image;
                } else {
                    $first = Product::where('category_id', $c->id)->where('active', true)->first();
                    $catImages[$c->id] = $first && $first->image ? $first->image : 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=200&q=60&auto=format&fit=crop';
                }
            }
            foreach ($products as $p) {
                $p->store_name = $storeMap[$p->store_id] ?? 'Toko';
                $p->category_name = $catMap[$p->category_id] ?? '';
                $p->store_delivery_fee = $deliveryMap[$p->store_id] ?? null;
            }
        } catch (\Throwable $e) {
            $products = [];
            $stores = [];
            $categories = [];
            $catImages = [];
            $db_error = 'Database belum siap. Jalankan migrasi.';
        }
        $this->view('home/index', [
            'title' => 'UMKM Lokal — Marketplace UMKM',
            'products' => $products, 'stores' => $stores, 'categories' => $categories,
            'cat_images' => $catImages ?? [],
            'q' => $q, 'cat' => $cat,
            'habis' => isset($_GET['habis']),
            'db_error' => $db_error ?? null,
        ]);
    }

    public function checkout()
    {
        $error = null;
        $old = ['name' => '', 'phone' => '', 'payment' => 'QRIS', 'note' => '', 'address' => ''];
        $fulfillments = [];
        $scoped = (int) ($_GET['store'] ?? $_POST['store_id'] ?? 0);
        [$allGroups,$allGrand] = $this->cartGroups();
        $groups = $allGroups;
        $grand = $allGrand;
        if ($scoped > 0) {
            $filtered = array_values(array_filter($allGroups, fn ($g) => $g['store_id'] === $scoped));
            if ($filtered) {
                $groups = $filtered;
                $grand = $filtered[0]['subtotal'];
            }
        } else {
            $scoped = 0;
        }
        // Konfirmasi pesanan oleh pembeli (tanpa login), satu order per toko.
        // Pemenuhan dipilih per toko: 'pickup' (ambil di toko) atau 'delivery' (diantar, ongkir flat toko).
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'confirm') {
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $paymentRaw = $_POST['payment'] ?? '';
            $payment = $paymentRaw === 'QRIS' ? 'QRIS' : ($paymentRaw === 'Tunai' || $paymentRaw === 'Tunai di stan' ? 'Tunai' : '');
            $note = trim($_POST['note'] ?? '');
            $address = substr(trim($_POST['address'] ?? ''), 0, 255);
            $old = ['name' => $name, 'phone' => $phone, 'payment' => $paymentRaw, 'note' => $note, 'address' => $address];
            $hasDelivery = false;
            $deliveryUnavailable = false;
            foreach ($groups as $g) {
                $sid = (int) $g['store_id'];
                $want = $_POST['fulfillment_'.$sid] ?? 'pickup';
                if ($want === 'delivery') {
                    if ($g['store'] && $g['store']->delivery_fee !== null) {
                        $fulfillments[$sid] = 'delivery';
                        $hasDelivery = true;
                    } else {
                        $deliveryUnavailable = true;
                        $fulfillments[$sid] = 'pickup';
                    }
                } else {
                    $fulfillments[$sid] = 'pickup';
                }
            }
            if (! $groups) {
                $error = 'Keranjang kosong. Pilih produk dulu.';
            } elseif ($name === '' || mb_strlen($name) > 100) {
                $error = 'Nama pemesan wajib diisi (maks 100 karakter).';
            } elseif ($hasDelivery && $phone === '') {
                $error = 'No. WA wajib diisi untuk pesanan yang diantar (penjual perlu menghubungimu).';
            } elseif ($phone !== '' && ! preg_match('/^[+0-9][0-9 \-]{7,17}$/', $phone)) {
                $error = 'Nomor WA tidak valid. Contoh: 081234567890.';
            } elseif ($hasDelivery && $address === '') {
                $error = 'Alamat antar wajib diisi untuk pesanan yang diantar.';
            } elseif ($deliveryUnavailable) {
                $error = 'Salah satu toko hanya melayani ambil di toko, bukan antar.';
            } elseif ($payment === '') {
                $error = 'Pilih metode pembayaran: QRIS atau Tunai.';
            } else {
                foreach ($groups as $g) {
                    foreach ($g['items'] as $item) {
                        $fresh = Product::find($item->id);
                        if (! $fresh || ! $fresh->active || $item->qty > $fresh->stock) {
                            $error = 'Stok "'.$item->name.'" tidak cukup. Sisa: '.($fresh ? $fresh->stock : 0).'.';
                            break 2;
                        }
                    }
                }
            }
            if (! $error) {
                $group = 'GB-'.date('YmdHis').'-'.strtoupper(bin2hex(random_bytes(2)));
                foreach ($groups as $g) {
                    $store = $g['store'];
                    $sid = $store ? $store->id : $g['items'][0]->store_id;
                    $fulfillment = $fulfillments[(int) $sid] ?? 'pickup';
                    $shipping = $fulfillment === 'delivery' && $store && $store->delivery_fee !== null ? (float) $store->delivery_fee : 0;
                    $order = Order::create([
                        'user_id' => $_SESSION['user'] ?? null,
                        'store_id' => $sid,
                        'group_code' => $group,
                        'pickup_code' => null,
                        'customer_name' => $name,
                        'buyer_phone' => $phone !== '' ? $phone : null,
                        'address' => $fulfillment === 'delivery' ? $address : 'Ambil di toko',
                        'fulfillment' => $fulfillment,
                        'payment_method' => $payment,
                        'payment_status' => 'Belum bayar',
                        'shipping_cost' => $shipping,
                        'total' => $g['subtotal'] + $shipping,
                        'status' => 'Menunggu',
                        'note' => $note !== '' ? $note : null,
                    ]);
                    foreach ($g['items'] as $item) {
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $item->id,
                            'quantity' => $item->qty,
                            'price' => (float) $item->price,
                                                    ]);
                        Product::where('id', $item->id)->decrement('stock', $item->qty);
                    }
                    $pickup = 'T'.$sid.'-'.str_pad($order->id, 3, '0', STR_PAD_LEFT);
                    $order->update(['pickup_code' => $pickup]);
                }
                $cart = $_SESSION['cart'] ?? [];
                foreach ($groups as $g) {
                    foreach ($g['items'] as $item) {
                        unset($cart[$item->id]);
                    }
                }
                $_SESSION['cart'] = $cart;
                header('Location: '.app_url('home/success/'.$group));

                return;
            }
        }
        $shipTotal = 0;
        foreach ($groups as $g) {
            if (($fulfillments[(int) $g['store_id']] ?? 'pickup') === 'delivery' && $g['store'] && $g['store']->delivery_fee !== null) {
                $shipTotal += (float) $g['store']->delivery_fee;
            }
        }
        $this->view('home/checkout', ['title' => 'Checkout', 'groups' => $groups, 'grand' => $grand + $shipTotal, 'ship' => $shipTotal, 'fulfillments' => $fulfillments, 'scoped' => $scoped, 'error' => $error, 'old' => $old]);
    }

    public function store($id)
    {
        $s = Store::where('id', (int) $id)->where('approved', true)->first();
        if (! $s) {
            header('Location: '.app_url(''));

            return;
        }
        $catMap = [];
        foreach (Category::all() as $c) {
            $catMap[$c->id] = $c->name;
        }
        $products = Product::where('store_id', $s->id)->where('active', true)->orderBy('id', 'desc')->get();
        foreach ($products as $p) {
            $p->store_name = $s->name;
            $p->category_name = $catMap[$p->category_id] ?? '';
        }
        $this->view('home/store', ['title' => $s->name, 'store' => $s, 'products' => $products, 'cart' => $_SESSION['cart'] ?? []]);
    }

    public function product($id)
    {
        $p = Product::where('id', (int) $id)->where('active', true)->first();
        $store = $p ? Store::where('id', $p->store_id)->where('approved', true)->first() : null;
        if (! $p || ! $store) {
            header('Location: '.app_url(''));

            return;
        }
        $catMap = [];
        foreach (Category::all() as $c) {
            $catMap[$c->id] = $c->name;
        }
        $p->store_name = $store->name;
        $p->category_name = $catMap[$p->category_id] ?? '';
        $p->store_delivery_fee = $store->delivery_fee;
        $related = Product::where('store_id', $store->id)->where('active', true)->where('id', '!=', $p->id)->orderBy('id', 'desc')->limit(4)->get();
        foreach ($related as $r) {
            $r->store_name = $store->name;
            $r->category_name = $catMap[$r->category_id] ?? '';
            $r->store_delivery_fee = $store->delivery_fee;
        }
        $this->view('home/product', ['title' => $p->name, 'p' => $p, 'store' => $store, 'related' => $related, 'cart' => $_SESSION['cart'] ?? []]);
    }

    public function success($group = null)
    {
        $orders = [];
        if ($group) {
            $orders = Order::where('group_code', $group)->orderBy('id')->get();
            $storeIds = [];
            foreach ($orders as $o) {
                $storeIds[] = $o->store_id;
            }
            $storeMap = [];
            if ($storeIds) {
                foreach (Store::whereIn('id', array_unique($storeIds))->get() as $s) {
                    $storeMap[$s->id] = $s;
                }
            }
            foreach ($orders as $o) {
                $o->store_name = $storeMap[$o->store_id]->name ?? 'Toko '.$o->store_id;
                $o->qris_image = $storeMap[$o->store_id]->qris_image ?? null;
            }
        }
        $grand = 0;
        foreach ($orders as $o) {
            $grand += (float) $o->total;
        }
        $this->view('home/success', ['title' => 'Pesanan Berhasil', 'group' => $group, 'orders' => $orders, 'grand' => $grand]);
    }

    public function track()
    {
        $code = trim($_GET['kode'] ?? '');
        $orders = [];
        $searched = $code !== '';
        if ($searched) {
            $orders = Order::where('group_code', $code)->orWhere('pickup_code', $code)->orderBy('id')->get();
            $storeIds = [];
            foreach ($orders as $o) {
                $storeIds[] = $o->store_id;
            }
            $storeMap = [];
            if ($storeIds) {
                foreach (Store::whereIn('id', array_unique($storeIds))->get() as $s) {
                    $storeMap[$s->id] = $s;
                }
            }
            foreach ($orders as $o) {
                $o->store_name = $storeMap[$o->store_id]->name ?? 'Toko '.$o->store_id;
            }
        }
        $this->view('home/track', ['title' => 'Lacak Pesanan', 'kode' => $code, 'searched' => $searched, 'orders' => $orders]);
    }

    public function orderDetail($code = null)
    {
        $code = urldecode((string) $code);
        $o = $code !== '' ? Order::with('items.product')->where('pickup_code', $code)->first() : null;
        if (! $o) {
            $this->toast('Kode pesanan tidak ditemukan.', 'danger');
            header('Location: '.app_url('home/track'.($code !== '' ? '?kode='.urlencode($code) : '')));

            return;
        }
        $store = Store::find($o->store_id);
        $o->store_name = $store ? $store->name : 'Toko '.$o->store_id;
        $o->qris_image = $store->qris_image ?? null;

        // Tautan WhatsApp ke penjual (nomor WA akun pemilik toko).
        $waLink = null;
        if ($store) {
            $seller = User::find($store->user_id);
            $digits = preg_replace('/\D+/', '', (string) ($seller->phone ?? ''));
            if ($digits !== '') {
                if (str_starts_with($digits, '0')) {
                    $digits = '62'.substr($digits, 1);
                } elseif (str_starts_with($digits, '8')) {
                    $digits = '62'.$digits;
                }
                $text = 'Halo '.$store->name.', saya '.$o->customer_name
                    .' ingin bertanya tentang pesanan dengan kode '.$o->pickup_code
                    .' (total Rp '.number_format((float) $o->total, 0, ',', '.').').';
                $waLink = 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
            }
        }

        $this->view('home/order_detail', [
            'title' => 'Detail Pesanan '.$o->pickup_code,
            'o' => $o,
            'store' => $store,
            'wa_link' => $waLink,
        ]);
    }

    // Pembeli mengunggah bukti pembayaran QRIS. Akses memakai kode pesanan (tanpa login).
    public function uploadProof($code = null)
    {
        $code = urldecode((string) $code);
        $o = $code !== '' ? Order::where('pickup_code', $code)->first() : null;
        if (! $o) {
            $this->toast('Kode pesanan tidak ditemukan.', 'danger');
            header('Location: '.app_url('home/track'));

            return;
        }
        $back = app_url('home/orderDetail/'.rawurlencode($o->pickup_code));
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: '.$back);

            return;
        }
        if ($o->payment_method !== 'QRIS') {
            $this->toast('Bukti pembayaran hanya untuk pesanan dengan metode QRIS.', 'danger');
            header('Location: '.$back);

            return;
        }
        if ($o->payment_status === 'Lunas') {
            $this->toast('Pembayaran pesanan ini sudah lunas.', 'danger');
            header('Location: '.$back);

            return;
        }
        if ($o->status === 'Dibatalkan') {
            $this->toast('Pesanan ini sudah dibatalkan.', 'danger');
            header('Location: '.$back);

            return;
        }

        $error = null;
        $path = $this->uploadPaymentProof($_FILES['proof'] ?? null, $error);
        if (! $path) {
            $messages = [
                'kosong' => 'Pilih foto bukti pembayaran dulu.',
                'besar' => 'Ukuran foto terlalu besar (maks 2MB).',
                'tipe' => 'Format file harus JPG, PNG, WebP, atau GIF.',
            ];
            $this->toast($messages[$error] ?? 'Upload bukti pembayaran gagal. Coba lagi.', 'danger');
            header('Location: '.$back);

            return;
        }

        if ($o->payment_proof) {
            $this->removeUploadedFile($o->payment_proof);
        }
        Capsule::table('orders')->where('id', $o->id)->update([
            'payment_proof' => $path,
            // Pakai jam database agar konsisten dengan zona waktu server MySQL.
            'payment_proof_at' => Capsule::raw('NOW()'),
        ]);
        $this->toast('Bukti pembayaran terkirim. Penjual akan memverifikasi.');
        header('Location: '.$back);
    }

    private function uploadPaymentProof($file, &$error)
    {
        $error = null;
        if (! $file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $error = 'kosong';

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
        $dir = __DIR__.'/../../uploads';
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

    private function removeUploadedFile($path)
    {
        if ($path && str_starts_with($path, '/uploads/')) {
            @unlink(__DIR__.'/../..'.$path);
        }
    }
}
