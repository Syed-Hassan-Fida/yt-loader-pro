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
            'subtitles' => $this->extractSubtitles($data),
        ];

        $this->formats = $data['formats'] ?? [];
        $this->categorizeFormats();
    }

    public function resetMetadata(): void
    {
        $this->formats = [];
        $this->audio = [];
        $this->videoAudio = [];
        $this->videoOnly = [];
        $this->progress = 0;
        $this->jobId = null;
        $this->processing = false;
    }

    protected function extractSubtitles(array $data): array
    {
        $subtitles = [];

        // Extract available subtitles from subtitles or automatic_captions
        $subtitleData = $data['subtitles'] ?? [];
        $autoSubtitleData = $data['automatic_captions'] ?? [];

        // Check manual subtitles - verify they actually have subtitle data
        foreach ($subtitleData as $langCode => $langData) {
            if (is_array($langData) && !empty($langData)) {
                // Verify at least one subtitle format exists with actual downloadable data
                $hasValidSubtitle = false;
                foreach ($langData as $subtitleInfo) {
                    // Check if subtitle has a valid URL or extension
                    if (isset($subtitleInfo['url']) && !empty($subtitleInfo['url'])) {
                        $hasValidSubtitle = true;
                        break;
                    }
                    // Also check for ext (vtt, srt, etc.)
                    if (isset($subtitleInfo['ext']) && in_array(strtolower($subtitleInfo['ext']), ['vtt', 'srt', 'ttml', 'dfxp'])) {
                        $hasValidSubtitle = true;
                        break;
                    }
                }
                if ($hasValidSubtitle) {
                    $subtitles[] = [
                        'code' => $langCode,
                        'name' => $this->getLanguageName($langCode),
                        'auto' => false,
                    ];
                }
            }
        }

        // Check auto subtitles - verify they actually have subtitle data
        foreach ($autoSubtitleData as $langCode => $langData) {
            if (is_array($langData) && !empty($langData)) {
                // Verify at least one subtitle format exists with actual downloadable data
                $hasValidSubtitle = false;
                foreach ($langData as $subtitleInfo) {
                    // Check if subtitle has a valid URL or extension
                    if (isset($subtitleInfo['url']) && !empty($subtitleInfo['url'])) {
                        $hasValidSubtitle = true;
                        break;
                    }
                    // Also check for ext (vtt, srt, etc.)
                    if (isset($subtitleInfo['ext']) && in_array(strtolower($subtitleInfo['ext']), ['vtt', 'srt', 'ttml', 'dfxp'])) {
                        $hasValidSubtitle = true;
                        break;
                    }
                }
                if ($hasValidSubtitle) {
                    // Only add if not already added as manual subtitle
                    $exists = false;
                    foreach ($subtitles as $existing) {
                        if ($existing['code'] === $langCode) {
                            $exists = true;
                            break;
                        }
                    }
                    if (!$exists) {
                        $subtitles[] = [
                            'code' => $langCode,
                            'name' => $this->getLanguageName($langCode),
                            'auto' => true,
                        ];
                    }
                }
            }
        }

        // Sort by language code
        usort($subtitles, fn($a, $b) => strcmp($a['code'], $b['code']));

        return $subtitles;
    }

    protected function getLanguageName(string $code): string
    {
        $languages = [
            'en' => 'English',
            'en-US' => 'English (US)',
            'en-GB' => 'English (UK)',
            'es' => 'Spanish',
            'fr' => 'French',
            'de' => 'German',
            'it' => 'Italian',
            'pt' => 'Portuguese',
            'ru' => 'Russian',
            'ja' => 'Japanese',
            'ko' => 'Korean',
            'zh' => 'Chinese',
            'ar' => 'Arabic',
            'hi' => 'Hindi',
        ];

        // Try exact match first
        if (isset($languages[$code])) {
            return $languages[$code];
        }

        // Try language code without region
        $langOnly = explode('-', $code)[0];
        if (isset($languages[$langOnly])) {
            return $languages[$langOnly];
        }

        // Return formatted code as fallback
        return strtoupper($code);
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

        // Sort formats by quality (highest first)
        $this->videoAudio = $this->sortFormatsByQuality($this->videoAudio);
        $this->videoOnly = $this->sortFormatsByQuality($this->videoOnly);
        $this->audio = $this->sortFormatsByQuality($this->audio);
    }

    protected function sortFormatsByQuality(array $formats): array
    {
        usort($formats, function ($a, $b) {
            // Primary: height (resolution)
            $heightA = $a['height'] ?? 0;
            $heightB = $b['height'] ?? 0;
            if ($heightA !== $heightB) {
                return $heightB <=> $heightA; // Descending
            }

            // Secondary: bitrate
            $bitrateA = $a['tbr'] ?? ($a['vbr'] ?? ($a['abr'] ?? 0));
            $bitrateB = $b['tbr'] ?? ($b['vbr'] ?? ($b['abr'] ?? 0));
            if ($bitrateA !== $bitrateB) {
                return $bitrateB <=> $bitrateA; // Descending
            }

            // Tertiary: filesize
            $sizeA = $a['filesize'] ?? 0;
            $sizeB = $b['filesize'] ?? 0;
            return $sizeB <=> $sizeA; // Descending
        });

        return $formats;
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
