<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Harga Snack per Porsi
    |--------------------------------------------------------------------------
    |
    | Nilai bawaan bila harga snack belum diatur admin melalui halaman
    | pengaturan. Harga berlaku disimpan sebagai snapshot saat pemesanan
    | dibuat sehingga perubahan tidak memengaruhi pemesanan lama.
    |
    */

    'harga_snack' => (int) env('HARGA_SNACK', 5000),

];
