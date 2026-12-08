<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Penyelesaian Otomatis Pesanan
    |--------------------------------------------------------------------------
    |
    | Pesanan yang sudah "siap_diambil" tetapi staf lupa menekan tombol
    | "Serahkan" akan otomatis ditandai selesai setelah jadwal pengambilan
    | berakhir ditambah tenggang berikut (dalam menit). Ini mencegah pesanan
    | tertahan selamanya saat outlet sedang ramai.
    |
    */
    'auto_selesai_menit' => (int) env('PESANAN_AUTO_SELESAI_MENIT', 120),

    /*
    | Pesanan lama yang belum memiliki jadwal pengambilan (data sebelum
    | jadwal disimpan ke kolom jadwal_ambil_*) akan diselesaikan otomatis
    | setelah umur pesanan melewati batas jam berikut.
    */
    'auto_selesai_tanpa_jadwal_jam' => (int) env('PESANAN_AUTO_SELESAI_TANPA_JADWAL_JAM', 24),
];
