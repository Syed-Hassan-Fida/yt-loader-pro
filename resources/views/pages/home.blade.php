@extends('layouts.app')
@php
    use Spatie\SchemaOrg\Schema;

    $schema = Schema::webPage()
        ->name('Home Page')
        ->description('Welcome to the homepage of our website.')
        ->url(route('home'))
        ->image(url('/images/homepage-image.jpg'));
@endphp

@php($meta = ['title' => 'Home Page – YouTube Downloader', 'description' => 'Welcome to the homepage of our YouTube downloader.'])

@section('head')
    <script type="application/ld+json">
            {!! $schema->toScript() !!}
        </script>
@endsection

@section('content')
    @livewire('you-tube-downloader')

    <!-- Why Choose Us Section -->
    <section class="py-16 bg-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-extrabold text-center text-gray-900 mb-8">Why Choose YT-Loader?</h2>
            <div class="flex flex-wrap justify-center gap-12">
                <div class="w-full sm:w-1/2 lg:w-1/3 p-6">
                    <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Secure & Reliable</h3>
                        <p class="text-gray-600">We ensure the privacy and security of your data. You can trust us to keep
                            your information safe.</p>
                    </div>
                </div>
                <div class="w-full sm:w-1/2 lg:w-1/3 p-6">
                    <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Unlimited Downloads</h3>
                        <p class="text-gray-600">Download as much content as you want with no limits or hidden fees.
                            Unlimited video downloads, forever free.</p>
                    </div>
                </div>
                <div class="w-full sm:w-1/2 lg:w-1/3 p-6">
                    <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">High-Quality Downloads</h3>
                        <p class="text-gray-600">We provide the best quality downloads for videos and audio. Choose from a
                            variety of formats and resolutions to match your needs.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="bg-blue-50 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl font-extrabold text-gray-900 mb-6">What Our Users Say</h2>
            <div class="flex flex-wrap justify-center gap-8">
                <div class="w-full sm:w-1/3 p-6">
                    <div class="bg-white p-6 rounded-xl shadow-lg">
                        <p class="text-gray-600 mb-4">“Y2Max Downloader made it so easy for me to get my favorite videos and
                            music in the format I wanted. I love it!”</p>
                        <p class="font-semibold text-gray-800">John D.</p>
                        <p class="text-sm text-gray-500">Music Enthusiast</p>
                    </div>
                </div>
                <div class="w-full sm:w-1/3 p-6">
                    <div class="bg-white p-6 rounded-xl shadow-lg">
                        <p class="text-gray-600 mb-4">“I use it all the time for YouTube downloads. It's quick, hassle-free,
                            and I can download without any registration.”</p>
                        <p class="font-semibold text-gray-800">Jane S.</p>
                        <p class="text-sm text-gray-500">Tech Blogger</p>
                    </div>
                </div>
                <div class="w-full sm:w-1/3 p-6">
                    <div class="bg-white p-6 rounded-xl shadow-lg">
                        <p class="text-gray-600 mb-4">“The best part is the ability to download videos and audio separately.
                            Great tool!”</p>
                        <p class="font-semibold text-gray-800">Mark F.</p>
                        <p class="text-sm text-gray-500">Video Creator</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="bg-yellow-500 py-16 text-center">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-extrabold text-white mb-4">Get Started Now!</h2>
            <p class="text-lg text-white mb-6">Start downloading your favorite YouTube videos in any format, free and fast!
            </p>
            <a href="#download"
                class="inline-block bg-white text-gray-800 font-semibold py-3 px-6 rounded-xl hover:bg-gray-200 transition-all">Start
                Downloading</a>
        </div>
    </section>

@endsection