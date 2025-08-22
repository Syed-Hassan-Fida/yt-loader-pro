@extends('layouts.app')
@php
    use Spatie\SchemaOrg\Schema;

    $schema = Schema::webPage()
        ->name('YouTube Downloader – Fast & Free')
        ->description('YTLoader Pro lets you download YouTube videos in MP4, MP3, HD & 4K instantly. 100% free and secure.')
        ->url(route('home'))
        ->image(url('/images/placeholder-hero.jpg'));
@endphp

@php($meta = [
    'title' => 'YTLoader Pro – Free YouTube Video & MP3 Downloader',
    'description' => 'Download YouTube videos and audio in MP4, MP3, HD & 4K. Fast, free, secure & unlimited. Try YTLoader Pro now!',
])

@section('head')
<script type="application/ld+json">{!! $schema->toScript() !!}</script>
@endsection

@section('content')

<!-- Hero -->
<section class="relative bg-gradient-to-r from-[var(--brand)] to-[var(--brand2)] text-white py-20">
  <div class="max-w-5xl mx-auto text-center px-6">
    <h1 class="text-4xl sm:text-6xl font-extrabold mb-6">Download YouTube Videos & Audio – <span class="underline decoration-yellow-400">Free & Fast</span></h1>
    <p class="text-lg sm:text-xl mb-8 max-w-3xl mx-auto">YTLoader Pro is the #1 YouTube downloader for MP4, MP3, HD, and 4K videos. No ads, no limits, no registration – just paste your link and download instantly.</p>
    <a href="#download" class="inline-block px-8 py-4 bg-white text-gray-900 font-semibold rounded-xl shadow hover:bg-gray-200 transition">Start Downloading Now</a>
    <img src="/images/youtube.jpg" alt="YouTube Downloader Fast Free" class="mt-12 mx-auto rounded-2xl shadow-xl w-full max-w-3xl">
  </div>
</section>

@livewire('you-tube-downloader')

<!-- Why Choose Us -->
<section class="py-20 bg-gray-50">
  <div class="max-w-7xl mx-auto px-6">
    <h2 class="text-3xl sm:text-4xl font-bold text-center text-gray-900 mb-14">Why Millions Trust YTLoader Pro?</h2>
    <div class="grid md:grid-cols-3 gap-10">
      <div class="bg-white p-8 rounded-2xl shadow hover:shadow-xl transition text-center">
        <img src="/images/youtube.jpg" class="mx-auto w-16 mb-6" alt="Secure YouTube Downloader">
        <h3 class="text-xl font-semibold mb-3">Secure & Private</h3>
        <p class="text-gray-600">We never track your downloads. 100% safe, private, and ad-free YouTube downloader.</p>
      </div>
      <div class="bg-white p-8 rounded-2xl shadow hover:shadow-xl transition text-center">
        <img src="/images/youtube.jpg" class="mx-auto w-16 mb-6" alt="Unlimited YouTube Downloads">
        <h3 class="text-xl font-semibold mb-3">Unlimited Downloads</h3>
        <p class="text-gray-600">Download as many videos as you want – MP4, MP3, HD, and more. Always free.</p>
      </div>
      <div class="bg-white p-8 rounded-2xl shadow hover:shadow-xl transition text-center">
        <img src="/images/youtube.jpg" class="mx-auto w-16 mb-6" alt="High Quality YouTube Downloader">
        <h3 class="text-xl font-semibold mb-3">HD & 4K Quality</h3>
        <p class="text-gray-600">Choose the best quality for your needs – from 144p up to 4K Ultra HD video downloads.</p>
      </div>
    </div>
  </div>
</section>

<!-- Testimonials -->
<section class="py-20 bg-white">
  <div class="max-w-6xl mx-auto px-6 text-center">
    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-12">What Real Users Say</h2>
    <div class="grid md:grid-cols-3 gap-10">
      <div class="bg-gray-50 p-8 rounded-2xl shadow">
        <img src="/images/youtube.jpg" alt="John review" class="w-16 h-16 rounded-full mx-auto mb-4">
        <p class="text-gray-600 mb-4">“YTLoader Pro is hands down the fastest YouTube downloader I’ve ever used. Zero ads and unlimited downloads!”</p>
        <p class="font-semibold">John D.</p><span class="text-sm text-gray-500">Music Enthusiast</span>
      </div>
      <div class="bg-gray-50 p-8 rounded-2xl shadow">
        <img src="/images/youtube.jpg" alt="Jane review" class="w-16 h-16 rounded-full mx-auto mb-4">
        <p class="text-gray-600 mb-4">“I can download MP4 or MP3 instantly without signup. Perfect for content creators like me.”</p>
        <p class="font-semibold">Jane S.</p><span class="text-sm text-gray-500">Tech Blogger</span>
      </div>
      <div class="bg-gray-50 p-8 rounded-2xl shadow">
        <img src="/images/youtube.jpg" alt="Mark review" class="w-16 h-16 rounded-full mx-auto mb-4">
        <p class="text-gray-600 mb-4">“Finally, a YouTube downloader that delivers HD and 4K videos in seconds. Highly recommend!”</p>
        <p class="font-semibold">Mark F.</p><span class="text-sm text-gray-500">Video Creator</span>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="bg-gradient-to-r from-yellow-400 to-yellow-500 py-20 text-center text-gray-900">
  <div class="max-w-4xl mx-auto px-6">
    <h2 class="text-3xl sm:text-4xl font-extrabold mb-4">Download Your Favorite YouTube Videos Today</h2>
    <p class="text-lg mb-8">Paste your YouTube link, choose MP4 or MP3, and start downloading instantly – 100% free & unlimited.</p>
    <a href="#download" class="inline-block px-8 py-4 bg-white text-gray-900 font-bold rounded-xl shadow hover:bg-gray-200 transition">Start Free Download</a>
  </div>
</section>

@endsection
