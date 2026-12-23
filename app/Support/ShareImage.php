<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class ShareImage
{
    // Always re-encode. Don't expose the original size, GPS data or embedded thumbnails.
    public static function jpeg(string $path, string $slot): string
    {
        $disk = Storage::disk('local');
        $file = $disk->path($path);
        $info = @getimagesize($file);
        abort_unless($info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) && $info[0] * $info[1] <= 24000000, 404);
        $wide = $slot === 'cover';
        $width = $wide ? min(1200, $info[0]) : 384;
        $height = $wide ? min(900, max(1, round($info[1] * $width / $info[0]))) : 384;
        if (class_exists(\Imagick::class)) {
            $img = new \Imagick;
            $img->readImage($file.'[0]');
            $img->autoOrient();
            if ($wide) {
                $img->thumbnailImage(1200, 900, true);
            } else {
                $img->cropThumbnailImage(384, 384);
            }
            $img->stripImage();
            $img->setImageFormat('jpeg');
            $img->setImageCompressionQuality(92);

            return $img->getImageBlob();
        }
        abort_unless(extension_loaded('gd'), 503);
        $source = @imagecreatefromstring($disk->get($path));
        abort_unless($source, 404);
        $photo = imagecreatetruecolor($width, $height);
        imagefill($photo, 0, 0, 0xFFFFFF);
        $side = min($info[0], $info[1]);
        $w = $wide ? $info[0] : $side;
        $h = $wide ? $info[1] : $side;
        imagecopyresampled($photo, $source, 0, 0, intdiv($info[0] - $w, 2), intdiv($info[1] - $h, 2), $width, $height, $w, $h);
        ob_start();
        imagejpeg($photo, null, 92);

        return ob_get_clean();
    }
}
