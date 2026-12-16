<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';

    protected $fillable = ['user_id', 'store_id', 'group_code', 'pickup_code', 'customer_name', 'buyer_phone', 'address', 'fulfillment', 'payment_method', 'payment_status', 'payment_proof', 'payment_proof_at', 'shipping_cost', 'total', 'status', 'note'];

    protected $casts = [
        'payment_proof_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Transisi status yang sah. Pickup: Menunggu→Diproses→Siap Diambil→Selesai.
    // Delivery: Menunggu→Diproses→Dikirim→Selesai. Batal hanya dari status aktif.
    public function canTransitionTo($to)
    {
        $from = $this->status;
        if (in_array($from, ['Selesai', 'Dibatalkan'], true)) {
            return false;
        }
        switch ($to) {
            case 'Diproses':
                return $from === 'Menunggu';
            case 'Siap Diambil':
                return $from === 'Diproses' && $this->fulfillment !== 'delivery';
            case 'Dikirim':
                return $from === 'Diproses' && $this->fulfillment === 'delivery';
            case 'Selesai':
                return in_array($from, ['Diproses', 'Siap Diambil', 'Dikirim'], true);
            case 'Dibatalkan':
                return in_array($from, ['Menunggu', 'Diproses', 'Siap Diambil', 'Dikirim'], true);
            default:
                return false;
        }
    }

    public function transitionTo($to)
    {
        if (! $this->canTransitionTo($to)) {
            return false;
        }
        if ($to === 'Dibatalkan') {
            // Kembalikan stok yang terpotong saat checkout.
            foreach ($this->items as $item) {
                Product::where('id', $item->product_id)->increment('stock', $item->quantity);
            }
        }
        $this->update(['status' => $to]);

        return true;
    }

    public function markPaid()
    {
        if ($this->status === 'Dibatalkan' || $this->payment_status === 'Lunas') {
            return false;
        }
        $this->update(['payment_status' => 'Lunas']);

        return true;
    }
}
