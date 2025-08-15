<?php

namespace App\Livewire;

use Livewire\Component;
use App\Services\YtDlpService;

class YouTubeDownloader extends Component
{
    public string $url = '';
    public array $video = [];      // yt-dlp JSON
    public array $formats = [];    // all formats
    public array $audio = [];
    public array $videoAudio = []; // progressive or has audio
    public array $videoOnly = [];  // video-only
    public ?string $error = null;

    protected $rules = [
        'url' => ['required','url','regex:/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\//i'],
    ];

    public function submit(YtDlpService $yt)
    {
        $this->reset(['video','formats','audio','videoAudio','videoOnly','error']);

        $this->validate();

        try {
            $startTime = microtime(true);

            $data = $yt->fetchMetadata($this->url);

            // Calculate time taken in seconds
            $timeTaken = microtime(true) - $startTime;

            // Log the time taken
            \Log::info('fetchMetadata execution time: ' . round($timeTaken, 3) . ' seconds');
            
            if (!$data) {
                $this->error = 'Could not fetch video details. The link might be invalid or blocked.';
                return;
            }

            $this->video = [
                'id'        => $data['id'] ?? null,
                'title'     => $data['title'] ?? 'Untitled',
                'thumbnail' => $data['thumbnail'] ?? null,
                'uploader'  => $data['uploader'] ?? '',
                'duration'  => $data['duration_string'] ?? ($data['duration'] ?? ''),
            ];

            $this->formats = $data['formats'] ?? [];
            foreach ($this->formats as $f) {
                $hasAudio = isset($f['acodec']) && $f['acodec'] !== 'none';
                $hasVideo = isset($f['vcodec']) && $f['vcodec'] !== 'none';

                // Normalize label
                $f['label'] = trim(($f['format_note'] ?? '') . ' ' . ($f['resolution'] ?? ''));

                if ($hasVideo && $hasAudio)      $this->videoAudio[] = $f;
                elseif ($hasVideo && !$hasAudio) $this->videoOnly[]  = $f;
                elseif (!$hasVideo && $hasAudio) $this->audio[]      = $f;
            }

        } catch (\Throwable $e) {
            \Log::error('yt-dlp error: '.$e->getMessage());
            $this->error = 'A server error occurred. Please try again.';
        }
    }

    public function render()
    {
        return view('livewire.you-tube-downloader')->layout('layouts.app', [
            'meta' => [
                'title' => 'YouTube Video Downloader – Fast, Free, All Formats',
                'description' => 'Download YouTube videos in MP4, WebM, MP3 and more. Choose from video, audio-only, or video-only formats. Fast, mobile-friendly, and free.',
                'keywords' => 'YouTube downloader, MP4, MP3, WebM, download YouTube video, audio extractor',
            ]
        ]);
    }
}
