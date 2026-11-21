{{-- Token CSRF kedaluwarsa: terjadi bila sesi berakhir setelah 30 menit tidak aktif (PLT-NF-03). --}}
@include('errors.layout', [
    'title' => 'Sesi berakhir', 'code' => 419, 'icon' => 'timer-off',
    'heading' => 'Sesi Anda berakhir',
    'text' => 'Anda tidak aktif selama 30 menit, jadi kami keluarkan demi keamanan akun. Masuk lagi untuk melanjutkan.',
    'actionHref' => route('login'), 'actionLabel' => 'Masuk lagi dengan SSO UB',
])
