{{-- Layout halaman tanpa login (masuk, pemilih akun SSO dummy). --}}
<!doctype html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => trim($__env->yieldContent('title'))])
</head>
<body class="min-h-screen bg-white">
@yield('content')
</body>
</html>
