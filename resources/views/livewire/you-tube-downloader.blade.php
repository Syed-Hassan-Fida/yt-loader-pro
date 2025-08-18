<section class="relative" id="download">
    <div class="max-w-4xl mx-auto px-4 pt-12 pb-8 text-center">
        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight">
            Download <span class="text-[var(--brand2)]">YouTube</span> Videos & Audio — Fast & Free
        </h1>
        <p class="mt-4 text-[var(--muted)]">
            Paste a YouTube URL to fetch every available format: video+audio, video-only, or audio-only.
        </p>

        <form wire:submit.prevent="submit" class="mt-8" wire:loading.class="opacity-60 pointer-events-none"
            wire:target="submit">
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="url" wire:model.defer="url" placeholder="https://www.youtube.com/watch?v=..."
                    class="flex-1 rounded-xl border px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[var(--brand)]"
                    aria-label="YouTube URL">
                <button type="submit"
                    class="rounded-xl bg-blue-600 text-white px-5 py-3 hover:opacity-90 disabled:opacity-50 inline-flex items-center gap-2"
                    wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Continue</span>

                    <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                        </svg>
                    </span>
                </button>
            </div>
            @error('url') <p class="mt-2 text-red-600 text-sm">{{ $message }}</p> @enderror
            @if ($error)
            <p class="mt-2 text-red-600 text-sm">{{ $error }}</p> @endif
        </form>

        <!-- Status Indicators -->
        <div wire:loading.delay wire:target="submit" class="mt-6 p-4 bg-blue-50 text-green-700 rounded-lg w-full">
            <div class="flex items-center justify-center">
                <div class="animate-spin rounded-full h-5 w-5 border-t-2 border-blue-600 mr-3"></div>
                <div>
                    <p class="font-medium">Processing your video…</p>
                    <p class="text-sm text-gray-600 mt-1">This can take a moment for longer videos.</p>
                </div>
            </div>
        </div>

        @if($status === 'failed' || $status === 'cancelled')
            <div class="mt-6 p-4 bg-red-50 text-red-700 rounded-lg">
                <p class="font-medium">
                    {{ $status === 'cancelled' ? 'Processing Cancelled' : 'Error Processing Video' }}
                </p>
                <p class="mt-1">{{ $error }}</p>
                <button wire:click="submit" class="mt-3 text-blue-600 hover:underline">
                    Try Again
                </button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif
    </div>

    @if (!empty($video) && $status === 'completed')
        <div class="max-w-6xl mx-auto px-4 pb-16">
            <div class="bg-white rounded-2xl shadow p-4 md:p-6">
                <div class="flex flex-col md:flex-row gap-6">
                    <div class="md:w-1/3">
                        @if ($video['thumbnail'])
                            <img src="{{ $video['thumbnail'] }}" alt="Thumbnail"
                                class="rounded-xl w-full aspect-video object-cover">
                        @endif
                        <div class="mt-3">
                            <h2 class="font-semibold text-lg">{{ $video['title'] }}</h2>
                            <p class="text-sm text-[var(--muted)]">
                                {{ $video['uploader'] }} @if($video['duration']) • {{ $video['duration'] }} @endif
                            </p>
                            @if(!empty($video['tags']))
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($video['tags'] as $tag)
                                        <span class="px-2 py-1 text-xs bg-gray-100 text-gray-700 rounded-lg">
                                            #{{ $tag }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            @if($video['id'])
                                <button wire:click="download('{{ $video['id'] }}', '18')" wire:loading.attr="disabled"
                                    wire:target="download('{{ $video['id'] }}', '18')"
                                    class="inline-flex items-center gap-2 mt-3 rounded-lg border px-3 py-2 hover:bg-gray-50 text-sm"
                                    title="Download default MP4 (itag 18)">

                                    <span wire:loading.remove wire:target="download('{{ $video['id'] }}', '18')">
                                        Download Original (MP4 360p)
                                    </span>

                                    <span wire:loading wire:target="download('{{ $video['id'] }}', '18')"
                                        class="flex items-center">
                                        <svg class="animate-spin h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none"
                                            viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor"
                                                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                        Loading...
                                    </span>
                                </button>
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
                                            @if(!empty($f['filesize'])) • {{ number_format($f['filesize'] / 1048576, 1) }} MB
                                            @endif
                                        </div>
                                    </div>
                                    @if(!empty($video['id']) && !empty($f['format_id']))
                                        <button wire:click="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                            class="text-sm rounded-lg bg-[var(--brand2)] text-white px-3 py-1.5 hover:opacity-90 flex items-center justify-center">

                                            <span wire:loading.remove
                                                wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')">
                                                Download
                                            </span>

                                            <span wire:loading wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                                class="flex items-center">
                                                <svg class="animate-spin h-4 w-4 mr-2 text-white" xmlns="http://www.w3.org/2000/svg"
                                                    fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                        stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor"
                                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                                </svg>
                                                Loading...
                                            </span>
                                        </button>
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
                                            @if(!empty($f['filesize'])) • {{ number_format($f['filesize'] / 1048576, 1) }} MB
                                            @endif
                                        </div>
                                    </div>
                                    @if(!empty($video['id']) && !empty($f['format_id']))
                                        <button wire:click="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                            class="text-sm rounded-lg bg-[var(--brand2)] text-white px-3 py-1.5 hover:opacity-90 flex items-center justify-center">
                                            <!-- Default text -->
                                            <span wire:loading.remove
                                                wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')">
                                                Download
                                            </span>

                                            <!-- Loader when downloading -->
                                            <span wire:loading wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                                class="flex items-center">
                                                <svg class="animate-spin h-4 w-4 mr-2 text-white" xmlns="http://www.w3.org/2000/svg"
                                                    fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                        stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor"
                                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                                </svg>
                                                Loading...
                                            </span>
                                        </button>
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
                                            @if(!empty($f['filesize'])) • {{ number_format($f['filesize'] / 1048576, 1) }} MB
                                            @endif
                                        </div>
                                    </div>
                                    @if(!empty($video['id']) && !empty($f['format_id']))
                                        <button wire:click="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                            class="text-sm rounded-lg bg-[var(--brand2)] text-white px-3 py-1.5 hover:opacity-90 flex items-center justify-center">

                                            <span wire:loading.remove
                                                wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')">
                                                Download
                                            </span>

                                            <span wire:loading wire:target="download('{{ $video['id'] }}', '{{ $f['format_id'] }}')"
                                                class="flex items-center">
                                                <svg class="animate-spin h-4 w-4 mr-2 text-white" xmlns="http://www.w3.org/2000/svg"
                                                    fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                        stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor"
                                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                                </svg>
                                                Loading...
                                            </span>
                                        </button>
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
                <p>Choose exactly the format you need, from lightweight audio to high-quality MP4. Our tool is fast, free,
                    and works on mobile & desktop.</p>
            </div>
        </div>
    @endif

</section>
