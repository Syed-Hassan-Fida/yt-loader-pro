<?php

namespace App\Services;

use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;

class YtDlpService
{
    protected string $bin;

    public function __construct()
    {
        $this->bin = trim(shell_exec('command -v yt-dlp')) ?: '/usr/local/bin/yt-dlp';
    }

    public function fetchMetadata(string $url, string $jobId, callable $progressCallback): ?array
    {
        $progressCallback(5);

        $process = new Process([
            $this->bin,
            '-J',
            '--no-warnings',
            '--no-playlist',
            '--socket-timeout',
            '30',
            '--retries',
            '3',
            '--fragment-retries',
            '3',
            '--compat-options',
            'no-youtube-unavailable-videos',
            '--write-subs',
            '--write-auto-subs',
            '--sub-lang',
            'all',
            '--skip-download',
            $url,
        ]);

        $process->setTimeout(300); // Reduced to 5 minutes for metadata

        try {
            $process->run();

            if (!$process->isSuccessful()) {
                throw new \Exception("yt-dlp failed: " . $process->getErrorOutput());
            }

            $json = json_decode($process->getOutput(), true);

            if (isset($json['entries']) && is_array($json['entries'])) {
                $json = $json['entries'][0] ?? null;
            }

            return $json ?: null;
        } catch (ProcessTimedOutException $e) {
            throw new \Exception("Video processing timed out after 5 minutes");
        }
    }

    public function getVideoDuration(string $url): ?int
    {
        $process = new Process([$this->bin, '--get-duration', $url]);
        $process->setTimeout(600);
        $process->run();

        if (!$process->isSuccessful()) {
            return null;
        }

        return $this->parseDuration(trim($process->getOutput()));
    }

    private function parseDuration(string $duration): int
    {
        $parts = explode(':', $duration);
        $seconds = 0;
        $multiplier = 1;

        while (count($parts)) {
            $seconds += (int) array_pop($parts) * $multiplier;
            $multiplier *= 60;
        }

        return $seconds;
    }

    public function downloadFormat(string $url, int $itag, string $outputTemplate): ?string
    {
        try {
            $command = [
                $this->bin,
                '-f',
                (string) $itag,
                '-o',
                $outputTemplate,
                '--no-warnings',
                '--restrict-filenames',
                '--no-playlist',
                '--no-mtime',
                '--concurrent-fragments',
                '16',
            ];
            
            // Use aria2c if available for faster downloads
            if ($this->hasAria2c()) {
                $command[] = '--external-downloader';
                $command[] = 'aria2c';
                $command[] = '--external-downloader-args';
                $command[] = '-x 16 -s 16 -k 1M';
            }
            
            $command[] = $url;
            
            $process = new Process($command);
            $process->setTimeout(1800); // 30 minutes
            $process->run();

            if (!$process->isSuccessful()) {
                $stderr = $process->getErrorOutput();
                if (str_contains($stderr, 'Requested format is not available')) {
                    // Get list of available formats for user feedback
                    $listProcess = new Process([$this->bin, '-F', $url]);
                    $listProcess->setTimeout(120);
                    $listProcess->run();
                    $available = [];
                    if ($listProcess->isSuccessful()) {
                        foreach (explode("\n", $listProcess->getOutput()) as $line) {
                            if (preg_match('/^\s*(\d+)\s+/', $line, $m)) {
                                $available[] = $m[1];
                            }
                        }
                    }
                    $availMsg = empty($available) ? 'No formats parsed' : 'Available itags: ' . implode(', ', $available);
                    throw new \Exception("Format itag {$itag} unavailable. {$availMsg}");
                }
                throw new \Exception("Download failed: " . $stderr);
            }

            $pattern = str_replace(['%(title)s', '%(ext)s'], ['*', '*'], $outputTemplate);
            $files = glob($pattern);
            if (!$files || count($files) === 0) {
                return null;
            }
            return $files[0];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    public function downloadBestQuality(string $url, string $videoId): ?\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        try {
            $outputTemplate = storage_path("app/downloads/{$videoId}_best_%(title)s.%(ext)s");
            
            // Use 'best' format selector to download the best available single format
            // This avoids merging video+audio which requires ffmpeg and can fail
            $command = [
                $this->bin,
                '-f',
                'best',
                '-o',
                $outputTemplate,
                '--no-warnings',
                '--restrict-filenames',
                '--no-playlist',
                '--no-mtime',
                '--concurrent-fragments',
                '16',
            ];
            
            // Use aria2c if available for faster downloads
            if ($this->hasAria2c()) {
                $command[] = '--external-downloader';
                $command[] = 'aria2c';
                $command[] = '--external-downloader-args';
                $command[] = '-x 16 -s 16 -k 1M';
            }
            
            $command[] = $url;
            
            $process = new Process($command);
            $process->setTimeout(1800); // 30 minutes
            $process->run();

            if (!$process->isSuccessful()) {
                $stderr = $process->getErrorOutput();
                Log::error("Best quality download failed", [
                    'videoId' => $videoId,
                    'error' => $stderr
                ]);
                throw new \Exception("Best quality download failed: " . $stderr);
            }

            $pattern = str_replace(['%(title)s', '%(ext)s'], ['*', '*'], $outputTemplate);
            $files = glob($pattern);
            if (!$files || count($files) === 0) {
                return null;
            }
            
            $filePath = $files[0];
            if (!file_exists($filePath)) {
                return null;
            }

            return response()->download($filePath)->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error("Best quality download error", [
                'videoId' => $videoId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }


    public function fetchSubtitlesList(string $url): ?array
    {
        $process = new Process([
            $this->bin,
            '--list-subs',
            '--no-warnings',
            $url
        ]);

        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception("Fetching subtitles failed: " . $process->getErrorOutput());
        }

        $output = $process->getOutput();
        // Parse the output into structured data if needed
        return explode("\n", trim($output));
    }


    public function downloadSubtitle(string $url, string $lang, string $outputTemplate)
    {
        try {
            $downloadDir = dirname($outputTemplate);
            $baseFilename = pathinfo($outputTemplate, PATHINFO_FILENAME);
            
            // Clean up any existing subtitle files for this video/lang first
            $existingFiles = glob($downloadDir . '/' . $baseFilename . '*');
            foreach ($existingFiles as $file) {
                if (is_file($file) && (str_contains($file, '.srt') || str_contains($file, '.vtt'))) {
                    @unlink($file);
                }
            }

            // Normalize language code (en-US -> en, etc.)
            $langCode = explode('-', $lang)[0];
            
            // Try manual subtitles first
            $process = new Process([
                $this->bin,
                '--write-subs',
                '--sub-lang',
                $lang,
                '--skip-download',
                '--convert-subs',
                'srt',
                '--no-warnings',
                '-o',
                $outputTemplate,
                $url
            ]);

            $process->setTimeout(120);
            $process->run();

            // Look for both .srt and .vtt files (yt-dlp might save as .vtt if conversion fails)
            $files = [];
            $patterns = [
                $downloadDir . '/' . $baseFilename . '*.srt',
                $downloadDir . '/' . $baseFilename . '*.vtt',
                // Also try patterns with language code
                $downloadDir . '/*' . $lang . '*.srt',
                $downloadDir . '/*' . $lang . '*.vtt',
                $downloadDir . '/*' . $langCode . '*.srt',
                $downloadDir . '/*' . $langCode . '*.vtt',
            ];
            
            foreach ($patterns as $pattern) {
                $found = glob($pattern);
                if ($found) {
                    $files = array_merge($files, $found);
                }
            }
            
            $files = array_unique($files);
            $files = array_filter($files, 'is_file');

            if (empty($files)) {
                // Try auto subtitles
                $autoProcess = new Process([
                    $this->bin,
                    '--write-auto-subs',
                    '--sub-lang',
                    $lang,
                    '--skip-download',
                    '--convert-subs',
                    'srt',
                    '--no-warnings',
                    '-o',
                    $outputTemplate,
                    $url
                ]);

                $autoProcess->setTimeout(120);
                $autoProcess->run();

                // Look again after auto-subtitle attempt
                foreach ($patterns as $pattern) {
                    $found = glob($pattern);
                    if ($found) {
                        $files = array_merge($files, $found);
                    }
                }
                
                $files = array_unique($files);
                $files = array_filter($files, 'is_file');
            }

            if (empty($files)) {
                Log::warning("No subtitle files found", [
                    'lang' => $lang,
                    'patterns' => $patterns,
                    'downloadDir' => $downloadDir,
                    'baseFilename' => $baseFilename
                ]);
                return null;
            }

            // Get most recent file
            usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
            $subtitleFile = $files[0];
            
            // Ensure file exists and is readable
            if (!file_exists($subtitleFile) || !is_readable($subtitleFile)) {
                Log::warning("Subtitle file not readable", ['file' => $subtitleFile]);
                return null;
            }

            // Generate download filename
            $ext = pathinfo($subtitleFile, PATHINFO_EXTENSION);
            $downloadFilename = basename($subtitleFile);
            
            // Delete other subtitle files that were created but not used (keep only the one we're sending)
            foreach ($files as $file) {
                if ($file !== $subtitleFile && (str_contains($file, '.srt') || str_contains($file, '.vtt'))) {
                    if (file_exists($file)) {
                        @unlink($file);
                    }
                }
            }
            
            // Create response that will delete the file after sending
            return response()->download($subtitleFile, $downloadFilename)->deleteFileAfterSend(true);

        } catch (\Throwable $e) {
            Log::error("Subtitle download exception", [
                'error' => $e->getMessage(),
                'lang' => $lang,
                'url' => $url
            ]);
            throw $e;
        }
    }

    private function sanitizeFilename(string $filename): string
    {
        // Remove special characters that might break the filesystem
        return preg_replace('/[^\w\-\.]/', '_', $filename);
    }


    public function downloadAutoSubtitle(string $url, string $lang, string $outputTemplate)
    {
        // This is now handled in downloadSubtitle, but keeping for backward compatibility
        return $this->downloadSubtitle($url, $lang, $outputTemplate);
    }
    
    protected function hasAria2c(): bool
    {
        static $hasAria2c = null;
        if ($hasAria2c === null) {
            $hasAria2c = !empty(trim(shell_exec('command -v aria2c 2>/dev/null')));
        }
        return $hasAria2c;
    }

}
