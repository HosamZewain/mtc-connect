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
        $logo = $slot === 'logo';
        $width = $wide ? min(1200, $info[0]) : 384;
        $height = $wide ? min(900, max(1, round($info[1] * $width / $info[0]))) : 384;
        if ($logo) {
            $scale = min(1, 192 / max($info[0], $info[1]));
            $width = max(1, (int) round($info[0] * $scale));
            $height = max(1, (int) round($info[1] * $scale));
        }
        if (class_exists(\Imagick::class)) {
            $img = new \Imagick;
            $img->readImage($file.'[0]');
            $img->autoOrient();
            if ($logo) {
                $img->thumbnailImage(192, 192, true);
                $img->setImageBackgroundColor('white');
                $img->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
            } elseif ($wide) {
                $img->thumbnailImage(1200, 900, true);
            } else {
                $img->cropThumbnailImage(384, 384);
            }
            $img->stripImage();
            $img->setImageFormat('jpeg');
            $img->setImageCompressionQuality(92);
            if ($slot !== 'card') {
                return $img->getImageBlob();
            }
            $photo = imagecreatefromstring($img->getImageBlob());
            $img->clear();
        } else {
            abort_unless(extension_loaded('gd'), 503);
            $source = @imagecreatefromstring($disk->get($path));
            abort_unless($source, 404);
            $photo = imagecreatetruecolor($width, $height);
            imagefill($photo, 0, 0, 0xFFFFFF);
            $side = min($info[0], $info[1]);
            $w = ($wide || $logo) ? $info[0] : $side;
            $h = ($wide || $logo) ? $info[1] : $side;
            imagecopyresampled($photo, $source, 0, 0, intdiv($info[0] - $w, 2), intdiv($info[1] - $h, 2), $width, $height, $w, $h);
        }
        if ($slot === 'card') {
            $card = imagecreatefromjpeg(public_path('assets/share-member.jpg'));
            $photo = imagescale($photo, 360, 360);
            for ($y = 0; $y < 360; $y++) {
                $half = (int) round(sqrt(180 ** 2 - ($y - 179.5) ** 2));
                imagecopy($card, $photo, 304 - $half, 135 + $y, 180 - $half, $y, $half * 2, 1);
            }
            $photo = $card;
        }
        ob_start();
        imagejpeg($photo,null,92);

        return ob_get_clean();
    }
}
