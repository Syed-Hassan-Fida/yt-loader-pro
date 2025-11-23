<?php

namespace App\Livewire;

use Livewire\Component;
use App\Services\YtDlpService;
use App\Traits\HandlesYoutubeMetadata;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Log;

class YouTubeDownloader extends Component
{
    use HandlesYoutubeMetadata;

    public string $url = '';
    public array $video = [];
    public ?string $error = null;
    public string $status = 'idle'; // idle, fetching, completed, failed, cancelled

    protected $rules = [
        'url' => ['required', 'url', 'regex:/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\//i'],
    ];

    public function submit(YtDlpService $yt): void
    {
        $this->resetExcept('url');
        $this->validate();
        $this->status = 'fetching';
        $this->progress = 0;
        $this->processing = true;
        $this->jobId = Str::uuid();
        $duration = $yt->getVideoDuration($this->url);
        if ($duration === null) {
            $this->error = 'Unable to determine video duration. Please try again or check the URL.';
            $this->status = 'failed';
            $this->processing = false;
            return;
        }
        if ($duration > 3600) { // > 1 hour
            $this->error = 'Videos longer than 1 hour are not supported';
            $this->status = 'failed';
            $this->processing = false;
            return;
        }
        if ($duration > 1800) { // advisory for >30m
            $this->error = 'Processing long videos may take several minutes. Please be patient.';
        }
        try {
            $data = $yt->fetchMetadata($this->url, $this->jobId, function ($progress) {
                $this->progress = $progress;
                $this->dispatch('progress-updated', progress: $progress);
            });
            $this->processMetadata($data);
            $this->status = 'completed';
        } catch (\Throwable $e) {
            $this->handleError($e);
        } finally {
            $this->processing = false;
        }
    }

    // Component
    public function download(string $videoId, string $itag, YtDlpService $yt): ?BinaryFileResponse
    {
        if (!$this->hasFormatId($itag)) {
            $this->error = 'Selected format is not available. Please refresh formats.';
            return null;
        }

        try {
            $filePath = $yt->downloadFormat(
                "https://www.youtube.com/watch?v={$videoId}",
                (int) $itag,
                storage_path("app/downloads/{$videoId}_{$itag}_%(title)s.%(ext)s")
            );

            if (!$filePath || !file_exists($filePath)) {
                $this->error = 'Unable to download the selected format. Try again...';
                return null;
            }

            return response()->download($filePath)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage(); // surface enriched message
            Log::error("Download error: {$e->getMessage()}", [
                'videoId' => $videoId,
                'itag' => $itag,
            ]);
            return null;
        }
    }


    public function downloadSubtitle(string $videoId, YtDlpService $yt, string $lang = 'en-US'): ?BinaryFileResponse
    {
        try {
            $filenamePattern = "sub_{$videoId}_{$lang}_" . time() . '.%(ext)s';
            $outputPath = storage_path('app/downloads') . DIRECTORY_SEPARATOR . $filenamePattern;
            $response = $yt->downloadSubtitle("https://www.youtube.com/watch?v={$videoId}", $lang, $outputPath);
            if (!$response) {
                $autoFilenamePattern = "sub_{$videoId}_{$lang}_auto_" . time() . '.%(ext)s';
                $autoOutputPath = storage_path('app/downloads') . DIRECTORY_SEPARATOR . $autoFilenamePattern;
                $response = $yt->downloadAutoSubtitle("https://www.youtube.com/watch?v={$videoId}", $lang, $autoOutputPath);
            }
            if (!$response) {
                $this->error = "No subtitles found for language: {$lang}";
                return null;
            }
            return $response;
        } catch (\Throwable $e) {
            $this->error = 'Subtitle download failed: ' . $e->getMessage();
            Log::error('Subtitle download error', [
                'videoId' => $videoId,
                'lang' => $lang,
                'error' => $e->getMessage(),
            ]);
            return null;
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
