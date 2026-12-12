<?php

use Illuminate\Database\Capsule\Manager as Capsule;

class _010_drop_order_variant
{
    public function up()
    {
        // Kolom variant tidak pernah diisi dari UI mana pun (selalu null) sejak awal.
        if (Capsule::schema()->hasColumn('order_items', 'variant')) {
            Capsule::schema()->table('order_items', function ($t) {
                $t->dropColumn('variant');
            });
        }
    }
}
