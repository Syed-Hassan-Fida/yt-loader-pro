@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
  <h1 class="text-3xl font-bold mb-6">Contact</h1>

  @if(session('success'))
    <div class="mb-4 rounded-lg bg-green-50 text-green-700 px-4 py-3">
      {{ session('success') }}
    </div>
  @endif

  <form action="{{ route('contact.submit') }}" method="POST" class="space-y-4 bg-white p-6 rounded-2xl shadow">
    @csrf
    <div>
      <label class="text-sm font-medium">Name</label>
      <input name="name" value="{{ old('name') }}" class="w-full rounded-xl border px-3 py-2">
      @error('name') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="text-sm font-medium">Email</label>
      <input name="email" value="{{ old('email') }}" class="w-full rounded-xl border px-3 py-2">
      @error('email') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="text-sm font-medium">Message</label>
      <textarea name="message" rows="5" class="w-full rounded-xl border px-3 py-2">{{ old('message') }}</textarea>
      @error('message') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>
    <button class="rounded-xl bg-[var(--brand)] text-white px-5 py-2.5 hover:opacity-90">Send</button>
  </form>
</div>
@endsection
