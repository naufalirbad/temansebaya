<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', 'TemanSebaya — Ruang Curhat & Live Chat Mahasiswa')</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Panggil File CSS Terpisah -->
  <link rel="stylesheet" href="{{ asset('css/temansebaya.css') }}">
</head>
<body class="min-h-screen flex flex-col pb-24">

  <!-- Navbar Atas -->
  @include('curhat.partials.navbar')

  <!-- Konten Utama Halaman -->
  <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8">
    @yield('content')
  </main>

  <!-- Floating Bottom Pill Bar -->
  @include('curhat.partials.bottom_nav')

  <!-- Panggil File JS Terpisah -->
  <script src="{{ asset('js/temansebaya.js') }}"></script>
  @stack('scripts')
</body>
</html>
