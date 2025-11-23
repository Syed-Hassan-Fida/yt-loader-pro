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
            '--no-call-home',
            '--no-playlist',
            '--socket-timeout',
            '30',
            '--retries',
            '5',
            '--fragment-retries',
            '5',
            '--compat-options',
            'no-youtube-unavailable-videos',
            '--force-ipv4',
            '--throttled-rate',
            '500K',
            '--limit-rate',
            '500k',
            $url,
        ]);

        $process->setTimeout(600);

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
            throw new \Exception("Video processing timed out after 10 minutes");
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
            $process = new Process([
                $this->bin,
                '-f',
                (string) $itag,
                '-o',
                $outputTemplate,
                '--no-warnings',
                '--no-call-home',
                '--restrict-filenames',
                '--no-playlist',
                $url
            ]);
            $process->setTimeout(600);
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


    public function fetchSubtitlesList(string $url): ?array
    {
        $process = new Process([
            $this->bin,
            '--list-subs',
            '--no-warnings',
            '--no-call-home',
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
            $filename = pathinfo($outputTemplate, PATHINFO_FILENAME);
            $cleanFilename = $this->sanitizeFilename($filename);
            $outputTemplate = dirname($outputTemplate) . '/' . $cleanFilename . '.%(ext)s';

            $process = new Process([
                $this->bin,
                '--write-subs',
                '--sub-lang',
                $lang,
                '--skip-download',
                '--convert-subs',
                'srt',
                '--user-agent',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                '--ffmpeg-location',
                '/usr/local/bin/ffmpeg',
                '--verbose',
                '-o',
                $outputTemplate,
                $url
            ]);

            $process->setTimeout(600);
            $process->run();

            // Log output for debugging
            Log::debug("Subtitle download output", [
                'command' => $process->getCommandLine(),
                'output' => $process->getOutput(),
                'error' => $process->getErrorOutput()
            ]);

            $basePattern = str_replace('%(ext)s', '*', $cleanFilename);
            $files = glob(dirname($outputTemplate) . '/' . $basePattern . '.srt');

            if (empty($files)) {
                Log::warning("No subtitle files found", [
                    'pattern' => $basePattern . '.srt',
                    'files' => glob(dirname($outputTemplate) . '/*')
                ]);
                return null;
            }

            // Get most recent file
            usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
            $srtFile = $files[0];

            return $this->createZipResponse($srtFile);

        } catch (\Throwable $e) {
            Log::error("Subtitle download exception", ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    private function sanitizeFilename(string $filename): string
    {
        // Remove special characters that might break the filesystem
        return preg_replace('/[^\w\-\.]/', '_', $filename);
    }

    private function createZipResponse(string $srtFilePath)
    {
        $zipPath = $srtFilePath . '.zip';
        $zip = new \ZipArchive();

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            $zip->addFile($srtFilePath, basename($srtFilePath));
            $zip->close();

            // Clean up SRT file
            if (file_exists($srtFilePath)) {
                unlink($srtFilePath);
            }

            return response()->download($zipPath, basename($srtFilePath) . '.zip', [
                'Content-Type' => 'application/zip'
            ])->deleteFileAfterSend(true);
        }

        throw new \Exception("Could not create zip file for subtitle");
    }

    public function downloadAutoSubtitle(string $url, string $lang, string $outputTemplate)
    {
        // Same implementation as downloadSubtitle but with --write-auto-subs
        try {
            $filename = pathinfo($outputTemplate, PATHINFO_FILENAME);
            $cleanFilename = $this->sanitizeFilename($filename);
            $outputTemplate = dirname($outputTemplate) . '/' . $cleanFilename . '.%(ext)s';

            $process = new Process([
                $this->bin,
                '--write-auto-subs',
                '--sub-lang',
                $lang,
                '--skip-download',
                '--convert-subs',
                'srt',
                '--user-agent',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                '--ffmpeg-location',
                '/usr/local/bin/ffmpeg',
                '--verbose',
                '-o',
                $outputTemplate,
                $url
            ]);

            $process->setTimeout(600);
            $process->run();

            Log::debug("Auto subtitle download output", [
                'command' => $process->getCommandLine(),
                'output' => $process->getOutput(),
                'error' => $process->getErrorOutput()
            ]);

            $basePattern = str_replace('%(ext)s', '*', $cleanFilename);
            $files = glob(dirname($outputTemplate) . '/' . $basePattern . '.srt');

            if (empty($files)) {
                Log::warning("No auto subtitle files found", [
                    'pattern' => $basePattern . '.srt'
                ]);
                return null;
            }

            usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
            $srtFile = $files[0];

            return $this->createZipResponse($srtFile);

        } catch (\Throwable $e) {
            Log::error("Auto subtitle download exception", ['error' => $e->getMessage()]);
            throw $e;
        }
    }

}
