<?php

namespace App\Livewire;

use Livewire\Component;
use App\Services\YtDlpService;
use Illuminate\Support\Str;

class YouTubeDownloader extends Component
{
    public string $url = '';
    public array $video = [];
    public array $formats = [];
    public array $audio = [];
    public array $videoAudio = [];
    public array $videoOnly = [];
    public ?string $error = null;
    public string $status = 'idle'; // idle, fetching, completed, failed
    public int $progress = 0;
    public ?string $jobId = null;
    public bool $processing = false;

    protected $rules = [
        'url' => ['required', 'url', 'regex:/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\//i'],
    ];

    public function submit(YtDlpService $yt)
    {
        $this->reset(['video', 'formats', 'audio', 'videoAudio', 'videoOnly', 'error']);
        $this->validate();

        $this->status = 'fetching';
        $this->progress = 0;
        $this->processing = true;
        $this->jobId = Str::uuid();

        $duration = $yt->getVideoDuration($this->url);

        if ($duration > 5000) { // 1 hour
            $this->error = "Videos longer than 1 hour are not supported";
            $this->status = 'failed';
            return;
        }

        if ($duration > 1800) { // 30 minutes
            $this->error = "Processing long videos may take several minutes. Please be patient.";
        }

        try {
            $data = $yt->fetchMetadata($this->url, $this->jobId, function ($progress) {
                $this->progress = $progress;
                $this->dispatch('progress-updated', progress: $progress);
            });

            $this->processMetadata($data);
            $this->status = 'completed';
        } catch (\Throwable $e) {
            \Log::error('yt-dlp error: ' . $e->getMessage());
            $this->error = 'Could not fetch video details. Please try a shorter video.';
            $this->status = 'failed';
        } finally {
            $this->processing = false;
        }
    }


    protected function processMetadata($data)
    {
        if (!$data) {
            $this->error = 'Could not fetch video details. The link might be invalid or blocked.';
            return;
        }

        $this->video = [
            'id' => $data['id'] ?? null,
            'title' => $data['title'] ?? 'Untitled',
            'thumbnail' => $data['thumbnail'] ?? null,
            'uploader' => $data['uploader'] ?? '',
            'duration' => $data['duration_string'] ?? ($data['duration'] ?? ''),
            'tags' => $data['tags'] ?? [],
        ];

        $this->formats = $data['formats'] ?? [];
        $this->videoAudio = [];
        $this->videoOnly = [];
        $this->audio = [];

        $totalFormats = count($this->formats);
        $processed = 0;

        foreach ($this->formats as $f) {
            $hasAudio = isset($f['acodec']) && $f['acodec'] !== 'none';
            $hasVideo = isset($f['vcodec']) && $f['vcodec'] !== 'none';

            $f['label'] = trim(($f['format_note'] ?? '') . ' ' . ($f['resolution'] ?? ''));

            if ($hasVideo && $hasAudio) {
                $this->videoAudio[] = $f;
            } elseif ($hasVideo && !$hasAudio) {
                $this->videoOnly[] = $f;
            } elseif (!$hasVideo && $hasAudio) {
                $this->audio[] = $f;
            }

            $processed++;
            $progress = 30 + (($processed / $totalFormats) * 70);
            $this->progress = min(100, (int) $progress);
            $this->dispatch('progress-updated', progress: $this->progress);
        }
    }

    public function cancelProcessing()
    {
        if ($this->processing) {
            $this->status = 'cancelled';
            $this->error = 'Processing was cancelled by user';
            $this->processing = false;
        }
    }

    public function download(string $videoId, string $itag, YtDlpService $yt)
    {
        $url = "https://www.youtube.com/watch?v={$videoId}";
        $tmpDir = storage_path('app/downloads');
        if (!is_dir($tmpDir))
            mkdir($tmpDir, 0775, true);

        $outTpl = $tmpDir . DIRECTORY_SEPARATOR . '%(title)s.%(ext)s';
        $filePath = $yt->downloadFormat($url, (int) $itag, $outTpl);

        if (!$filePath || !file_exists($filePath)) {
            $this->error = 'Unable to download the selected format. Try Again...';
            return;
        }

        return response()->download($filePath)->deleteFileAfterSend(true);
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