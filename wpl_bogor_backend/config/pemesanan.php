<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Harga Snack per Porsi
    |--------------------------------------------------------------------------
    |
    | Harga snack dihitung per porsi dan disimpan sebagai snapshot pada saat
    | pemesanan dibuat. Ubah nilai ini jika harga snack berubah.
    |
    */

    'harga_snack' => (int) env('HARGA_SNACK', 5000),

];
