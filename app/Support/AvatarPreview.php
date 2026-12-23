<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Imagick;
use Throwable;

final class AvatarPreview
{
    private const SIZE = 384;

    public static function path(string $source): string
    {
        return $source.'.avatar-'.self::SIZE.'.webp';
    }

    public static function for(string $source): string
    {
        $disk = Storage::disk('local');
        $target = self::path($source);
        if ($disk->exists($target)) {
            return $target;
        }
        if (! class_exists(Imagick::class) || $disk->size($source) < 65536) {
            return $source;
        }

        $tmp = null;
        try {
            $file = $disk->path($source);
            $info = @getimagesize($file);
            if (! $info || $info[0] * $info[1] > 24000000 || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                return $source;
            }
            $image = new Imagick;
            $image->readImage($file.'[0]');
            $image->autoOrient();
            $size = min(self::SIZE, $image->getImageWidth(), $image->getImageHeight());
            $image->cropThumbnailImage($size, $size);
            $image->setImageFormat('webp');
            $image->setImageCompressionQuality(85);
            $image->stripImage();
            $bytes = $image->getImageBlob();
            $image->clear();
            if (! $bytes || strlen($bytes) >= $disk->size($source)) {
                return $source;
            }
            // Publish atomically so concurrent page loads never read a partial file.
            $tmp = $target.'.'.bin2hex(random_bytes(8));
            if ($disk->put($tmp, $bytes, 'private') && $disk->exists($source) && $disk->move($tmp, $target)) {
                $tmp = null;

                return $target;
            }
        } catch (Throwable $e) {
            report($e);
        } finally {
            if ($tmp) {
                $disk->delete($tmp);
            }
        }

        return $source;
    }
}
