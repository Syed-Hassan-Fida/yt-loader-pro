<?php

namespace App\Services;

use Symfony\Component\Process\Process;

class YtDlpService
{
    protected string $bin;

    public function __construct()
    {
        // Adjust if yt-dlp is installed elsewhere
        $this->bin = trim(shell_exec('command -v yt-dlp')) ?: '/usr/local/bin/yt-dlp';
    }

    public function fetchMetadata(string $url): ?array
    {
        $process = new Process([
            $this->bin, '-J', '--no-warnings', '--no-call-home', $url
        ]);
        $process->setTimeout(600);
        $process->run();

        if (!$process->isSuccessful()) return null;

        $json = json_decode($process->getOutput(), true);
        // yt-dlp returns either a single video JSON or a playlist. Normalize to video.
        if (isset($json['entries']) && is_array($json['entries'])) {
            $json = $json['entries'][0] ?? null;
        }
        return $json ?: null;
    }

    /**
     * Downloads a chosen itag and returns the file path.
     */
    public function downloadFormat(string $url, int $itag, string $outputTemplate): ?string
    {
        $process = new Process([
            $this->bin,
            '-f', (string)$itag,
            '-o', $outputTemplate,
            '--no-warnings',
            '--no-call-home',
            $url
        ]);
        $process->setTimeout(600);
        $process->run();

        if (!$process->isSuccessful()) return null;

        // Parse last output line to find the saved file (yt-dlp logs the path), but safer to glob:
        $dir = dirname($outputTemplate);
        // Find the latest file in dir
        $files = glob($dir.'/*');
        if (!$files) return null;
        usort($files, fn($a,$b) => filemtime($b) <=> filemtime($a));
        return $files[0] ?? null;
    }
}
