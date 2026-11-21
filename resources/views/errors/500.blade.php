@include('errors.layout', [
    'title' => 'Galat server', 'code' => 500, 'icon' => 'server-crash',
    'heading' => 'Terjadi galat di server',
    'text' => 'Permintaan Anda belum bisa diproses. Data Anda yang tersimpan tidak terpengaruh. Coba lagi beberapa saat lagi.',
])
