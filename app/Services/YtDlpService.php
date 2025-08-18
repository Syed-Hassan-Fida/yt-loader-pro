<?php

namespace App\Services;

use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessTimedOutException;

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
            '--socket-timeout', '30',
            '--retries', '5',
            '--fragment-retries', '5',
            '--compat-options', 'no-youtube-unavailable-videos',
            '--force-ipv4',
            '--throttled-rate', '500K',
            '--limit-rate', '500k',
            $url,
        ]);
        
        $process->setTimeout(600); // 10 minutes
        
        $startTime = microtime(true);
        $lastProgress = 0;
        
        try {
            $process->run(function ($type, $buffer) use ($startTime, $progressCallback, &$lastProgress) {
                $elapsed = microtime(true) - $startTime;
                
                // Update progress every 2 seconds or when significant progress is made
                if ($elapsed > 2 && $lastProgress < 20) {
                    $progress = min(20, (int)($elapsed * 2));
                    if ($progress > $lastProgress) {
                        $progressCallback($progress);
                        $lastProgress = $progress;
                    }
                }
            });

            $progressCallback(30);
            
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
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getVideoDuration(string $url): ?int
    {
        $process = new Process([
            $this->bin, '--get-duration', $url
        ]);
        $process->setTimeout(600);
        $process->run();
        
        if (!$process->isSuccessful()) {
            return null;
        }
        
        $output = trim($process->getOutput());
        return $this->parseDuration($output);
    }
    
    private function parseDuration(string $duration): int
    {
        $parts = explode(':', $duration);
        $seconds = 0;
        $multiplier = 1;
        
        while (count($parts)) {
            $seconds += (int)array_pop($parts) * $multiplier;
            $multiplier *= 60;
        }
        
        return $seconds;
    }

    /**
     * Downloads a chosen itag and returns the file path.
     */
    public function downloadFormat(string $url, int $itag, string $outputTemplate): ?string
    {
        try{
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
        } catch (\Exception $e) {
            throw $e;
        }
        
    }
}
