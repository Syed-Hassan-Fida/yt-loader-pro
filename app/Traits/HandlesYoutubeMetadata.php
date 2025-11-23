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
            $hasAudio = $this->formatHasAudio($f);
            $hasVideo = $this->formatHasVideo($f);
            $f['label'] = $this->generateFormatLabel($f, $hasVideo, $hasAudio);
            if ($hasVideo && $hasAudio) {
                $this->videoAudio[] = $f;
            } elseif ($hasVideo) {
                $this->videoOnly[] = $f;
            } elseif ($hasAudio) {
                $this->audio[] = $f;
            }
            $processed++;
            $progress = $totalFormats > 0 ? 30 + (($processed / $totalFormats) * 70) : 100;
            $this->progress = min(100, (int) $progress);
            $this->dispatch('progress-updated', progress: $this->progress);
        }
    }

    protected function formatHasAudio(array $f): bool
    {
        if (isset($f['acodec']) && $f['acodec'] !== 'none') return true;
        if (isset($f['audio_ext']) && $f['audio_ext'] !== 'none') return true;
        if (!empty($f['abr']) || !empty($f['asr'])) return true; // bitrate/sample rate hints
        return false;
    }

    protected function formatHasVideo(array $f): bool
    {
        if (isset($f['vcodec']) && $f['vcodec'] !== 'none') return true;
        if (isset($f['video_ext']) && $f['video_ext'] !== 'none') return true;
        if (!empty($f['height']) || !empty($f['width']) || !empty($f['fps'])) return true; // resolution hints
        return false;
    }

    protected function generateFormatLabel(array $format, bool $hasVideo, bool $hasAudio): string
    {
        if ($hasAudio && !$hasVideo) {
            $ext = strtoupper($format['ext'] ?? ($format['audio_ext'] ?? 'AUDIO'));
            $bitrate = $format['abr'] ?? null;
            return $bitrate ? $ext . ' ' . $bitrate . 'kbps' : $ext;
        }
        $note = $format['format_note'] ?? '';
        $res = $format['resolution'] ?? ($format['height'] ?? '') . ($format['height'] ? 'p' : '');
        return trim($note . ' ' . $res);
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

    public function allFormatIds(): array
    {
        return collect($this->formats)
            ->pluck('format_id')
            ->filter(fn($id) => $id !== null && $id !== '')
            ->map(fn($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function hasFormatId(int|string $formatId): bool
    {
        return in_array((string) $formatId, $this->allFormatIds(), true);
    }
}
