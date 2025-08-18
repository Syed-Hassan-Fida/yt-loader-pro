<!doctype html>
<html lang="en">

<head>
  @php
  $meta = $meta ?? [];
  $title = $meta['title'] ?? 'YouTube Downloader';
  $desc = $meta['description'] ?? 'Download YouTube videos in multiple formats.';
  $keywords = $meta['keywords'] ?? 'youtube downloader, mp4, mp3';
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
      --bg: #f8fafc;
    }

    body {
      background: var(--bg);
      color: var(--ink);
      font-family: 'Inter', sans-serif;
    }

    .header,
    .footer {
      background: var(--bg);
      color: var(--ink);
    }
  </style>

  @yield('head')
</head>

<body class="min-h-screen flex flex-col">

  <!-- Header -->
  <header class="bg-white/80 backdrop-blur sticky top-0 z-40 border-b shadow-lg">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
      <a href="{{ route('home') }}" class="font-bold text-lg text-[var(--brand)]">YT-Loader</a>
      <nav class="flex items-center gap-5 text-sm">
        <a href="{{ route('faq') }}" class="hover:text-[var(--brand)]">FAQ</a>
        <a href="{{ route('privacy') }}" class="hover:text-[var(--brand)]">Privacy</a>
        <a href="{{ route('terms-of-service') }}" class="hover:text-[var(--brand)]">Terms</a>
        <a href="{{ route('contact') }}"
          class="inline-flex items-center rounded-full px-3 py-1.5 bg-[var(--brand)] text-white hover:opacity-90">Contact</a>
      </nav>
    </div>
  </header>

  <!-- Main Content -->
  <main class="flex-1">
    @yield('content')
  </main>

  <!-- Footer -->
  <footer class="border-t bg-white">
    <div
      class="max-w-6xl mx-auto px-4 py-8 text-sm text-[var(--muted)] flex flex-col sm:flex-row gap-3 justify-between">
      <p>© {{ date('Y') }} YT-Loader. For personal use only. Respect rights & platform TOS.</p>
      <div class="flex gap-4">
        <a href="/sitemap.xml" class="hover:text-[var(--brand2)]">Sitemap</a>
        <a href="/robots.txt" class="hover:text-[var(--brand2)]">Robots</a>
      </div>
    </div>
  </footer>

  @livewireScripts

</body>

</html>