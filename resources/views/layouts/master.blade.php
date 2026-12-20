<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CranialLens')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/cranial.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="cl-canvas">

    {{-- Dekorasi gelembung sudut atas --}}
    <div class="cl-bubble cl-bubble-tl-1"></div>
    <div class="cl-bubble cl-bubble-tl-2"></div>
    <div class="cl-bubble cl-bubble-tr-1"></div>
    <div class="cl-bubble cl-bubble-tr-2"></div>
    <div class="cl-bubble cl-bubble-tr-3"></div>

    <main class="cl-stage">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>