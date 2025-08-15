<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\YouTubeDownloader;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\DownloadController;

Route::get('/', function () {
    return view('pages.home');
})->name('home');

Route::get('/faq', [StaticPageController::class, 'faq'])->name('faq');
Route::get('/privacy', [StaticPageController::class, 'privacy'])->name('privacy');
Route::get('/contact', [StaticPageController::class, 'contact'])->name('contact');
Route::post('/contact', [StaticPageController::class, 'submitContact'])->name('contact.submit');

/**
 * Stream/serve a specific format by itag.
 * Securely re-fetches the chosen format on demand via yt-dlp.
 */
Route::get('/download/{videoId}/{itag}', [DownloadController::class, 'download'])
    ->where(['videoId' => '[A-Za-z0-9_-]{6,}', 'itag' => '\d+'])
    ->name('download.itag');


Route::get('/robots.txt', function () {
    return response("User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml'), 200, ['Content-Type'=>'text/plain']);
});

Route::get('/sitemap.xml', function () {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        .'<url><loc>'.route('home').'</loc></url>'
        .'<url><loc>'.route('faq').'</loc></url>'
        .'<url><loc>'.route('privacy').'</loc></url>'
        .'<url><loc>'.route('contact').'</loc></url>'
        .'</urlset>';
    return response($xml, 200, ['Content-Type' => 'application/xml']);
});
    