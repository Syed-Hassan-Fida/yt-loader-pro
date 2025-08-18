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
Route::get('/terms-of-service', [StaticPageController::class,'termsOfService'])->name('terms-of-service');
Route::get('/contact', [StaticPageController::class, 'contact'])->name('contact');
Route::post('/contact', [StaticPageController::class, 'submitContact'])->name('contact.submit');

Route::get('/robots.txt', function () {
    return response("User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml'), 200, ['Content-Type'=>'text/plain']);
});
    