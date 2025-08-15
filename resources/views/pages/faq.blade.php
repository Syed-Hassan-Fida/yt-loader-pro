@extends('layouts.app')

@php($meta = ['title'=>'FAQ – YouTube Downloader','description'=>'Frequently asked questions about our YouTube downloader.'])

@section('content')
<div class="max-w-4xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-6">FAQ</h1>
    <div class="space-y-6">
      <div>
        <h2 class="font-semibold text-lg">Is this free?</h2>
        <p class="text-[var(--muted)]">Yes, this MVP is free to use.</p>
      </div>
      <div>
        <h2 class="font-semibold text-lg">Is downloading always allowed?</h2>
        <p class="text-[var(--muted)]">Only download content you have rights to, and follow YouTube’s Terms of Service.</p>
      </div>
    </div>
  </div>
@endsection


