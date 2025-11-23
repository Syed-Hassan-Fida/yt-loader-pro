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
        // Reset all previous data immediately when searching for a new URL
        // This ensures UI refreshes and old video data is hidden
        $this->video = [];
        $this->formats = [];
        $this->videoAudio = [];
        $this->videoOnly = [];
        $this->audio = [];
        $this->error = null;
        $this->status = 'idle';
        $this->progress = 0;
        $this->processing = false;
        $this->jobId = null;
        
        // Reset other properties
        $this->resetExcept('url');
        
        $this->validate();
        
        // Set new status after reset to trigger UI refresh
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
            $this->processing = false; // Ensure processing is false when completed
        } catch (\Throwable $e) {
            $this->handleError($e);
        } finally {
            $this->processing = false; // Always set to false in finally block
        }
    }

    // Component
    public function download(string $videoId, string $itag, YtDlpService $yt): ?BinaryFileResponse
    {
        // Clear any previous error messages
        $this->error = null;
        
        if ($itag !== 'best' && !$this->hasFormatId($itag)) {
            $this->error = 'Selected format is not available. Please refresh formats.';
            return null;
        }

        try {
            // Clean up old downloads for this video (older than 1 hour)
            $this->cleanupOldDownloads($videoId);
            
            if ($itag === 'best') {
                // Download best quality using yt-dlp's best format selector
                $response = $yt->downloadBestQuality(
                    "https://www.youtube.com/watch?v={$videoId}",
                    $videoId
                );
                // Clear error on successful download
                if ($response) {
                    $this->error = null;
                }
                return $response;
            }
            
            $filePath = $yt->downloadFormat(
                "https://www.youtube.com/watch?v={$videoId}",
                (int) $itag,
                storage_path("app/downloads/{$videoId}_{$itag}_%(title)s.%(ext)s")
            );

            if (!$filePath || !file_exists($filePath)) {
                $this->error = 'Unable to download the selected format. Try again...';
                return null;
            }

            // Clear error on successful download
            $this->error = null;
            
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
    
    protected function cleanupOldDownloads(string $videoId): void
    {
        try {
            $downloadDir = storage_path('app/downloads');
            if (!is_dir($downloadDir)) {
                return;
            }
            
            // Clean up files matching the videoId pattern (including subtitle files)
            $patterns = [
                $downloadDir . '/' . $videoId . '_*',
                $downloadDir . '/sub_' . $videoId . '_*',
            ];
            
            $now = time();
            
            foreach ($patterns as $pattern) {
                $files = glob($pattern);
                foreach ($files as $file) {
                    if (is_file($file)) {
                        // Delete subtitle files immediately (they're temporary)
                        if (str_contains($file, '.srt') || str_contains($file, '.vtt')) {
                            @unlink($file);
                        }
                        // Delete other files older than 1 hour
                        elseif (($now - filemtime($file)) > 3600) {
                            @unlink($file);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Silently fail cleanup
            Log::debug("Cleanup error: {$e->getMessage()}");
        }
    }


    public function downloadSubtitle(string $videoId, string $lang, YtDlpService $yt): ?BinaryFileResponse
    {
        try {
            // Clear any previous error messages
            $this->error = null;
            
            // Clean up old subtitle downloads
            $this->cleanupOldDownloads($videoId . '_sub');
            
            // Use a simpler filename pattern that yt-dlp can work with
            $filenamePattern = "sub_{$videoId}_{$lang}_" . time() . '.%(ext)s';
            $outputPath = storage_path('app/downloads') . DIRECTORY_SEPARATOR . $filenamePattern;
            
            $response = $yt->downloadSubtitle("https://www.youtube.com/watch?v={$videoId}", $lang, $outputPath);
            
            if (!$response) {
                // Try with just the language code (en instead of en-US)
                $langCode = explode('-', $lang)[0];
                if ($langCode !== $lang) {
                    $filenamePattern2 = "sub_{$videoId}_{$langCode}_" . time() . '.%(ext)s';
                    $outputPath2 = storage_path('app/downloads') . DIRECTORY_SEPARATOR . $filenamePattern2;
                    $response = $yt->downloadSubtitle("https://www.youtube.com/watch?v={$videoId}", $langCode, $outputPath2);
                }
                
                if (!$response) {
                    $this->error = "No subtitles found for language: {$lang}";
                    return null;
                }
            }
            
            // Clear error on successful download
            $this->error = null;
            
            return $response;
        } catch (\Throwable $e) {
            $this->error = 'Subtitle download failed: ' . $e->getMessage();
            Log::error('Subtitle download error', [
                'videoId' => $videoId,
                'lang' => $lang,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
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
