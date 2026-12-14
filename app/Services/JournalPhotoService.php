<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JournalPhotoService
{
    /**
     * Compress and store a KBM photo into storage/app/public/journals/YYYY/MM/.
     */
    public function store(UploadedFile $file): string
    {
        $directory = 'journals/'.now()->format('Y/m');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');

        if (! function_exists('imagecreatefromstring')) {
            return (string) $file->store($directory, 'public');
        }

        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            return (string) $file->store($directory, 'public');
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return (string) $file->store($directory, 'public');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $maxWidth = 1280;

        $targetImage = $source;
        if ($width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = (int) round(($height / $width) * $newWidth);
            $resized = imagecreatetruecolor($newWidth, $newHeight);

            if ($resized !== false) {
                $white = imagecolorallocate($resized, 255, 255, 255);
                imagefill($resized, 0, 0, $white);
                imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($source);
                $targetImage = $resized;
            }
        }

        ob_start();
        imagejpeg($targetImage, null, 75);
        $compressedBinary = ob_get_clean();
        imagedestroy($targetImage);

        if ($compressedBinary === false || $compressedBinary === '') {
            return (string) $file->store($directory, 'public');
        }

        $path = $directory.'/'.Str::uuid()->toString().'.jpg';
        Storage::disk('public')->put($path, $compressedBinary);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
