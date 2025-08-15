<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\YtDlpService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function download(string $videoId, string $itag, Request $request, YtDlpService $yt)
    {
        // For safety, reconstruct a canonical watch URL (yt-dlp supports id)
        $url = "https://www.youtube.com/watch?v={$videoId}";

        // Create temp path
        $tmpDir = storage_path('app/downloads');
        if (!is_dir($tmpDir)) mkdir($tmpDir, 0775, true);

        // Build a clean filename (title handled by yt-dlp)
        $outTpl = $tmpDir . DIRECTORY_SEPARATOR . '%(title)s.%(ext)s';

        // Download chosen itag to temp
        $filePath = $yt->downloadFormat($url, (int)$itag, $outTpl);

        if (!$filePath || !file_exists($filePath)) {
            return back()->with('error', 'Unable to download the selected format.');
        }

        // Stream as download, then delete file
        return response()->download($filePath)->deleteFileAfterSend(true);
    }
}
