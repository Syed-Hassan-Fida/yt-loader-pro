<section class="relative">
    <div class="max-w-4xl mx-auto px-4 pt-12 pb-8 text-center">
        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight">
          Download <span class="text-[var(--brand2)]">YouTube</span> Videos & Audio — Fast & Free
        </h1>
        <p class="mt-4 text-[var(--muted)]">
          Paste a YouTube URL to fetch every available format: video+audio, video-only, or audio-only.
        </p>
    
        <form wire:submit.prevent="submit" class="mt-8">
          <div class="flex flex-col sm:flex-row gap-3">
            <input
              type="url"
              wire:model.defer="url"
              placeholder="https://www.youtube.com/watch?v=..."
              class="flex-1 rounded-xl border px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[var(--brand)]"
              aria-label="YouTube URL">
            <button
              type="submit"
              class="rounded-xl bg-[var(--brand)] text-white px-5 py-3 hover:opacity-90">
              Continue
            </button>
          </div>
          @error('url') <p class="mt-2 text-red-600 text-sm">{{ $message }}</p> @enderror
          @if ($error) <p class="mt-2 text-red-600 text-sm">{{ $error }}</p> @endif
        </form>
      </div>
    
      @if (!empty($video))
        <div class="max-w-6xl mx-auto px-4 pb-16">
            <div class="bg-white rounded-2xl shadow p-4 md:p-6">
            <div class="flex flex-col md:flex-row gap-6">
                <div class="md:w-1/3">
                @if ($video['thumbnail'])
                    <img src="{{ $video['thumbnail'] }}" alt="Thumbnail" class="rounded-xl w-full aspect-video object-cover">
                @endif
                <div class="mt-3">
                    <h2 class="font-semibold text-lg">{{ $video['title'] }}</h2>
                    <p class="text-sm text-[var(--muted)]">
                    {{ $video['uploader'] }} @if($video['duration']) • {{ $video['duration'] }} @endif
                    </p>
                    @if($video['id'])
                    <a href="{{ route('download.itag', ['videoId'=>$video['id'], 'itag'=>18]) }}"
                        class="inline-flex items-center gap-2 mt-3 rounded-lg border px-3 py-2 hover:bg-gray-50 text-sm"
                        title="Download default MP4 (itag 18)">
                        Download Original (MP4 360p)
                    </a>
                    @endif
                </div>
                </div>
    
                <div class="md:w-2/3" x-data="{ tab: 'va' }">
                <div class="flex gap-2 border-b pb-2">
                    <button @click="tab='va'"
                    :class="tab==='va' ? 'bg-[var(--brand)] text-white' : 'bg-gray-100 text-gray-700'"
                    class="px-3 py-1.5 rounded-full text-sm">Video + Audio</button>
                    <button @click="tab='vo'"
                    :class="tab==='vo' ? 'bg-[var(--brand)] text-white' : 'bg-gray-100 text-gray-700'"
                    class="px-3 py-1.5 rounded-full text-sm">Video Only</button>
                    <button @click="tab='a'"
                    :class="tab==='a' ? 'bg-[var(--brand)] text-white' : 'bg-gray-100 text-gray-700'"
                    class="px-3 py-1.5 rounded-full text-sm">Audio Only</button>
                </div>
    
                {{-- Video + Audio --}}
                <div x-show="tab==='va'" class="mt-4 space-y-2">
                    @forelse ($videoAudio as $f)
                    <div class="flex items-center justify-between gap-3 border rounded-lg p-2">
                        <div class="text-sm">
                        <div class="font-medium">{{ $f['label'] ?: ($f['format'] ?? 'Format') }}</div>
                        <div class="text-xs text-[var(--muted)]">
                            itag {{ $f['format_id'] ?? '' }} • {{ $f['ext'] ?? '' }}
                            @if(!empty($f['filesize'])) • {{ number_format($f['filesize']/1048576, 1) }} MB @endif
                        </div>
                        </div>
                        @if(!empty($video['id']) && !empty($f['format_id']))
                        <a href="{{ route('download.itag', ['videoId'=>$video['id'], 'itag'=>$f['format_id']]) }}"
                            class="text-sm rounded-lg bg-[var(--brand2)] text-white px-3 py-1.5 hover:opacity-90">
                            Download
                        </a>
                        @endif
                    </div>
                    @empty
                    <p class="text-sm text-[var(--muted)]">No combined formats found.</p>
                    @endforelse
                </div>
    
                {{-- Video Only --}}
                <div x-show="tab==='vo'" x-cloak class="mt-4 space-y-2">
                    @forelse ($videoOnly as $f)
                    <div class="flex items-center justify-between gap-3 border rounded-lg p-2">
                        <div class="text-sm">
                        <div class="font-medium">{{ $f['label'] ?: ($f['format'] ?? 'Video') }}</div>
                        <div class="text-xs text-[var(--muted)]">
                            itag {{ $f['format_id'] ?? '' }} • {{ $f['ext'] ?? '' }}
                            @if(!empty($f['filesize'])) • {{ number_format($f['filesize']/1048576, 1) }} MB @endif
                        </div>
                        </div>
                        @if(!empty($video['id']) && !empty($f['format_id']))
                        <a href="{{ route('download.itag', ['videoId'=>$video['id'], 'itag'=>$f['format_id']]) }}"
                            class="text-sm rounded-lg bg-[var(--brand2)] text-white px-3 py-1.5 hover:opacity-90">
                            Download
                        </a>
                        @endif
                    </div>
                    @empty
                    <p class="text-sm text-[var(--muted)]">No video-only formats found.</p>
                    @endforelse
                </div>
    
                {{-- Audio Only --}}
                <div x-show="tab==='a'" x-cloak class="mt-4 space-y-2">
                    @forelse ($audio as $f)
                    <div class="flex items-center justify-between gap-3 border rounded-lg p-2">
                        <div class="text-sm">
                        <div class="font-medium">{{ strtoupper($f['ext'] ?? 'audio') }}</div>
                        <div class="text-xs text-[var(--muted)]">
                            itag {{ $f['format_id'] ?? '' }}
                            @if(!empty($f['abr'])) • {{ $f['abr'] }}kbps @endif
                            @if(!empty($f['filesize'])) • {{ number_format($f['filesize']/1048576, 1) }} MB @endif
                        </div>
                        </div>
                        @if(!empty($video['id']) && !empty($f['format_id']))
                        <a href="{{ route('download.itag', ['videoId'=>$video['id'], 'itag'=>$f['format_id']]) }}"
                            class="text-sm rounded-lg bg-[var(--brand2)] text-white px-3 py-1.5 hover:opacity-90">
                            Download
                        </a>
                        @endif
                    </div>
                    @empty
                    <p class="text-sm text-[var(--muted)]">No audio-only formats found.</p>
                    @endforelse
                </div>
    
                </div>
            </div>
            </div>
    
            {{-- SEO section below fold --}}
            <div class="max-w-4xl mx-auto mt-10 text-[var(--muted)] text-sm leading-relaxed">
            <h3 class="text-xl font-semibold text-[var(--ink)] mb-2">Why this YouTube downloader?</h3>
            <p>Choose exactly the format you need, from lightweight audio to high-quality MP4. Our tool is fast, free, and works on mobile & desktop.</p>
            </div>
        </div>
      @endif
</section>
