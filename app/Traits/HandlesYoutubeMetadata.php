<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait HandlesYoutubeMetadata
{
    public array $formats = [];
    public array $audio = [];
    public array $videoAudio = [];
    public array $videoOnly = [];
    public int $progress = 0;
    public ?string $jobId = null;
    public bool $processing = false;

    protected function processMetadata(array $data): void
    {
        if (empty($data)) {
            throw new \Exception('Could not fetch video details');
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
        $this->categorizeFormats();
    }

    protected function categorizeFormats(): void
    {
        $this->videoAudio = [];
        $this->videoOnly = [];
        $this->audio = [];

        $totalFormats = count($this->formats);
        $processed = 0;

        foreach ($this->formats as $f) {
            $hasAudio = isset($f['acodec']) && $f['acodec'] !== 'none';
            $hasVideo = isset($f['vcodec']) && $f['vcodec'] !== 'none';

            $f['label'] = $this->generateFormatLabel($f, $hasVideo, $hasAudio);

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

    protected function generateFormatLabel(array $format, bool $hasVideo, bool $hasAudio): string
    {
        if ($hasAudio && !$hasVideo) {
            return strtoupper($format['ext'] ?? 'audio');
        }

        return trim(($format['format_note'] ?? '') . ' ' . ($format['resolution'] ?? ''));
    }

    protected function handleError(\Throwable $e): void
    {
        logger()->error('YouTube download error: ' . $e->getMessage());
        $this->error = $e->getMessage();
        $this->status = 'failed';
    }

    public function cancelProcessing()
    {
        if ($this->processing) {
            $this->status = 'cancelled';
            $this->error = 'Processing was cancelled by user';
            $this->processing = false;
        }
    }
}