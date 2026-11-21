@include('errors.layout', [
    'title' => 'Akses ditolak', 'code' => 403, 'icon' => 'shield-x',
    'heading' => 'Anda tidak punya akses ke halaman ini',
    'text' => 'Halaman ini hanya untuk peran tertentu. Percobaan akses sudah dicatat. Jika Anda merasa seharusnya punya akses, hubungi Admin Portal.',
])
