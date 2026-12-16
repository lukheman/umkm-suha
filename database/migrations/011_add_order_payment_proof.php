<?php

use Illuminate\Database\Capsule\Manager as Capsule;

class _011_add_order_payment_proof
{
    public function up()
    {
        // Bukti pembayaran QRIS yang diunggah pembeli (path file di folder uploads/).
        if (! Capsule::schema()->hasColumn('orders', 'payment_proof')) {
            Capsule::schema()->table('orders', function ($t) {
                $t->string('payment_proof')->nullable();
            });
        }
        if (! Capsule::schema()->hasColumn('orders', 'payment_proof_at')) {
            Capsule::schema()->table('orders', function ($t) {
                $t->timestamp('payment_proof_at')->nullable();
            });
        }
    }
}
