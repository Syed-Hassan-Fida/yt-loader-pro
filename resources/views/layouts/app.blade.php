<!doctype html>
<html lang="en">
<head>
  @php
    $meta = $meta ?? [];
    $title = $meta['title'] ?? 'YTLoader Pro – Fast & Free YouTube Video Downloader';
    $desc = $meta['description'] ?? 'Download YouTube videos and audio in MP4, MP3, HD & 4K – 100% free, fast, and secure.';
    $keywords = $meta['keywords'] ?? 'youtube downloader, mp4 youtube, mp3 youtube, free video downloader, hd youtube download';
    $canonical = url()->current();
  @endphp

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }}</title>
  <meta name="description" content="{{ $desc }}">
  <meta name="keywords" content="{{ $keywords }}">
  <link rel="canonical" href="{{ $canonical }}">

  <!-- Open Graph -->
  <meta property="og:title" content="{{ $title }}">
  <meta property="og:description" content="{{ $desc }}">
  <meta property="og:url" content="{{ $canonical }}">
  <meta property="og:type" content="website">
  <meta property="og:image" content="{{ asset('og-image.jpg') }}">

  <!-- Twitter -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $title }}">
  <meta name="twitter:description" content="{{ $desc }}">
  <meta name="twitter:image" content="{{ asset('og-image.jpg') }}">

  @livewireStyles
  <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <script src="https://cdn.tailwindcss.com"></script>

  <style>
    :root {
      --brand: #5b8def;
      --brand2: #7f56d9;
      --ink: #0f172a;
      --muted: #64748b;
      --bg: #f9fafb;
    }

    body {
      background: var(--bg);
      color: var(--ink);
      font-family: 'Inter', sans-serif;
    }

    .glass {
      background: rgba(255, 255, 255, 0.8);
      backdrop-filter: blur(10px);
    }
  </style>

  @yield('head')
</head>

<body class="min-h-screen flex flex-col bg-gradient-to-b from-white via-gray-50 to-gray-100">

  <!-- Header -->
  <header class="sticky top-0 z-50 glass border-b shadow-md">
    <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
      <a href="{{ route('home') }}" class="font-extrabold text-xl bg-gradient-to-r from-[var(--brand)] to-[var(--brand2)] bg-clip-text text-transparent">YTLoader Pro</a>
      <nav class="flex items-center gap-6 text-sm font-medium">
        <a href="{{ route('faq') }}" class="hover:text-[var(--brand)] transition">FAQ</a>
        <a href="{{ route('privacy') }}" class="hover:text-[var(--brand)] transition">Privacy</a>
        <a href="{{ route('terms-of-service') }}" class="hover:text-[var(--brand)] transition">Terms</a>
        <a href="{{ route('contact') }}" class="inline-flex items-center rounded-full px-4 py-2 bg-gradient-to-r from-[var(--brand)] to-[var(--brand2)] text-white font-semibold shadow hover:opacity-90 transition">Contact</a>
      </nav>
    </div>
  </header>

  <!-- Main -->
  <main class="flex-1">
    @yield('content')
  </main>

  <!-- Footer -->
  <footer class="border-t bg-white">
    <div class="max-w-7xl mx-auto px-6 py-8 text-sm text-[var(--muted)] flex flex-col md:flex-row gap-4 justify-between">
      <p>© {{ date('Y') }} YTLoader Pro – The Fastest Free YouTube Downloader. All Rights Reserved.</p>
      <div class="flex gap-4">
        <a href="/sitemap.xml" class="hover:text-[var(--brand2)]">Sitemap</a>
        <a href="/robots.txt" class="hover:text-[var(--brand2)]">Robots</a>
      </div>
    </div>
  </footer>

  @livewireScripts
</body>
</html>
