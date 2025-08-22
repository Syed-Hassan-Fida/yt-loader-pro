@props(['format', 'videoId'])

<div class="flex items-center justify-between gap-3 border rounded-lg p-2">
    <div class="text-sm">
        <div class="font-medium">{{ $format['label'] }}</div>
        <div class="text-xs text-[var(--muted)]">
            itag {{ $format['format_id'] }} • {{ $format['ext'] }}
            @if(!empty($format['filesize'])) • {{ number_format($format['filesize'] / 1048576, 1) }} MB @endif
            @if(!empty($format['abr'])) • {{ $format['abr'] }}kbps @endif
        </div>
    </div>
    @if(!empty($videoId) && !empty($format['format_id']))
        <x-download-button 
            action="download('{{ $videoId }}', '{{ $format['format_id'] }}')"
            target="download('{{ $videoId }}', '{{ $format['format_id'] }}')"
            label="Download"
            class="text-sm rounded-lg bg-[var(--brand2)] text-white px-3 py-1.5 hover:opacity-90"
        />
    @endif
</div>