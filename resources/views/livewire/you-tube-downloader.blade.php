<section class="relative" id="download">
    <div class="max-w-4xl mx-auto px-4 pt-12 pb-8 text-center">

        <form wire:submit.prevent="submit" class="mt-8" wire:ignore.self>
            <div class="flex flex-col sm:flex-row gap-3" wire:loading.target="submit" wire:loading.class="opacity-60 pointer-events-none">
                <input type="url" wire:model.defer="url" placeholder="https://www.youtube.com/watch?v=..."
                       class="flex-1 rounded-xl border px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[var(--brand)]"
                       aria-label="YouTube URL">

                <x-download-button action="submit" target="submit" label="Convert"
                                   class="rounded-xl bg-blue-600 text-white px-5 py-3 hover:opacity-90 disabled:opacity-50 gap-2"
                                   type="submit" />
            </div>
            @error('url') <p class="mt-2 text-red-600 text-sm">{{ $message }}</p> @enderror
            @if ($error)
                <p class="mt-2 text-red-600 text-sm">{{ $error }}</p> @endif
        </form>

        <!-- Status Indicators -->
        <div wire:loading.delay wire:target="submit" class="mt-6 p-4 bg-blue-50 text-green-700 rounded-lg w-full">
            <div class="flex items-center justify-center">
                <div>
                    <p class="font-medium flex justify-evenly items-center">
                        <x-loading-spinner size="md" class="text-blue-600" />
                        Processing your video…
                    </p>
                    <p class="text-sm text-gray-600 mt-1">This can take a moment for longer videos.</p>
                </div>
            </div>
        </div>

        @if($status === 'failed')
            <div class="mt-6 p-4 bg-red-50 text-red-700 rounded-lg">
                <p class="font-medium">Error Processing Video</p>
                <p class="mt-1">{{ $error }}</p>
                <button wire:click="submit" class="mt-3 text-blue-600 hover:underline">
                    Try Again
                </button>
            </div>
        @endif
    </div>

    @if (!empty($video) && !empty($video['id']) && $status === 'completed' && !$processing)
        <div class="max-w-6xl mx-auto px-4 pb-16" wire:loading.remove wire:target="submit" wire:key="video-{{ $video['id'] ?? time() }}">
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
                                <div class="mt-3 space-y-2">
                                    <x-download-button action="download('{{ $video['id'] }}', 'best')"
                                                       target="download('{{ $video['id'] }}', 'best')" label="Download Best Quality"
                                                       class="w-full rounded-lg bg-blue-600 text-white px-3 py-2 hover:bg-blue-700 text-sm font-medium" />
                                </div>
                            @endif
                            @if($video['id'] && !empty($video['subtitles']))
                                <div class="mt-3">
                                    <p class="text-xs text-gray-600 mb-2">Available Subtitles:</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($video['subtitles'] as $subtitle)
                                            <x-download-button
                                                action="downloadSubtitle('{{ $video['id'] }}', '{{ $subtitle['code'] }}')"
                                                target="downloadSubtitle('{{ $video['id'] }}', '{{ $subtitle['code'] }}')"
                                                label="{{ $subtitle['name'] }}{{ $subtitle['auto'] ? ' (Auto)' : '' }}"
                                                class="text-xs rounded-lg border px-2 py-1 hover:bg-gray-50" />
                                        @endforeach
                                    </div>
                                </div>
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
                        <div x-show="tab==='va'" class="mt-4 space-y-2" wire:key="va-{{ $video['id'] }}">
                            @forelse ($videoAudio as $f)
                                <x-format-card :format="$f" :videoId="$video['id']" wire:key="va-format-{{ $f['format_id'] }}" />
                            @empty
                                <p class="text-sm text-[var(--muted)]">No combined formats found.</p>
                            @endforelse
                        </div>

                        {{-- Video Only --}}
                        <div x-show="tab==='vo'" x-cloak class="mt-4 space-y-2" wire:key="vo-{{ $video['id'] }}">
                            @forelse ($videoOnly as $f)
                                <x-format-card :format="$f" :videoId="$video['id']" wire:key="vo-format-{{ $f['format_id'] }}" />
                            @empty
                                <p class="text-sm text-[var(--muted)]">No video-only formats found.</p>
                            @endforelse
                        </div>

                        {{-- Audio Only --}}
                        <div x-show="tab==='a'" x-cloak class="mt-4 space-y-2" wire:key="a-{{ $video['id'] }}">
                            @forelse ($audio as $f)
                                <x-format-card :format="$f" :videoId="$video['id']" wire:key="a-format-{{ $f['format_id'] }}" />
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
