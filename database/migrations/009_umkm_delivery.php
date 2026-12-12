<?php

use Illuminate\Database\Capsule\Manager as Capsule;

class _009_umkm_delivery
{
    public function up()
    {
        if (! Capsule::schema()->hasColumn('stores', 'address')) {
            Capsule::schema()->table('stores', function ($t) {
                $t->string('address')->nullable();
            });
        }
        if (! Capsule::schema()->hasColumn('stores', 'opening_hours')) {
            Capsule::schema()->table('stores', function ($t) {
                $t->string('opening_hours')->nullable();
            });
        }
        // null = toko hanya melayani ambil di toko; angka = ongkir flat (>=0, 0 = gratis antar).
        if (! Capsule::schema()->hasColumn('stores', 'delivery_fee')) {
            Capsule::schema()->table('stores', function ($t) {
                $t->unsignedInteger('delivery_fee')->nullable();
            });
        }
        if (! Capsule::schema()->hasColumn('orders', 'shipping_cost')) {
            Capsule::schema()->table('orders', function ($t) {
                $t->decimal('shipping_cost', 12, 2)->default(0);
            });
        }
    }
}
