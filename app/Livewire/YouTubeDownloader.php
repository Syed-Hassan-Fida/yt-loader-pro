<?php

namespace App\Livewire;

use Livewire\Component;
use App\Services\YtDlpService;
use App\Traits\HandlesYoutubeMetadata;
use Illuminate\Support\Str;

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

    public function submit(YtDlpService $yt)
    {
        $this->resetExcept('url');
        $this->validate();

        $this->status = 'fetching';
        $this->progress = 0;
        $this->processing = true;
        $this->jobId = Str::uuid();

        $duration = $yt->getVideoDuration($this->url);

        if ($duration > 5000) { // 1 hour
            $this->error = "Videos longer than 1 hour are not supported";
            $this->status = 'failed';
            $this->processing = false;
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
            $this->handleError($e);
        } finally {
            $this->processing = false;
        }
    }

    // Component
    public function download(string $videoId, string $itag, YtDlpService $yt)
    {
        try {
            $filePath = $yt->downloadFormat(
                "https://www.youtube.com/watch?v={$videoId}",
                (int) $itag,
                storage_path("app/downloads/{$videoId}_{$itag}_%(title)s.%(ext)s")
            );

            if (!$filePath || !file_exists($filePath)) {
                $this->error = 'Unable to download the selected format. Try again...';
                return;
            }

            return response()->download($filePath)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            \Log::error("Download error: {$e->getMessage()}");
            $this->error = "Something went wrong. Please try again.";
        }
    }


    public function downloadSubtitle(string $videoId, YtDlpService $yt, string $lang = 'en-US')
    {
        try {
            // Generate unique filename pattern
            $filenamePattern = "sub_{$videoId}_{$lang}_" . time() . '.%(ext)s';
            $outputPath = storage_path('app/downloads') . DIRECTORY_SEPARATOR . $filenamePattern;
    
            $filePath = $yt->downloadSubtitle(
                "https://www.youtube.com/watch?v={$videoId}",
                $lang,
                $outputPath
            );
    
            if (!$filePath) {
                // Generate new filename pattern for auto-subs
                $autoFilenamePattern = "sub_{$videoId}_{$lang}_auto_" . time() . '.%(ext)s';
                $autoOutputPath = storage_path('app/downloads') . DIRECTORY_SEPARATOR . $autoFilenamePattern;
                
                $filePath = $yt->downloadAutoSubtitle(
                    "https://www.youtube.com/watch?v={$videoId}",
                    $lang,
                    $autoOutputPath
                );
            }
    
            if (!$filePath) {
                $this->error = "No subtitles found for language: {$lang}";
                return;
            }
    
            return $filePath;
    
        } catch (\Throwable $e) {
            $this->error = "Subtitle download failed: " . $e->getMessage();
            \Log::error("Subtitle download error", [
                'videoId' => $videoId,
                'lang' => $lang,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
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