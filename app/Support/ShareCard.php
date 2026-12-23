<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

// Draws the 1200x630 preview of a shared link on top of the artwork in resources/share.
// Callers pass only text and files that a signed-out visitor is allowed to see.
final class ShareCard
{
    // Increase after changing the artwork so that shared links get a new image address.
    private const DESIGN = 1;

    private const NAVY = 0x10244C;

    private const BLUE = 0x204BD8;

    private const MINT = 0x71F0DD;

    private const CORAL = 0xFF6B4A;

    private GdImage $card;

    private array $widths = [];

    public static function version(string $type, array $data): string
    {
        return substr(hash('sha256', json_encode([self::DESIGN, $type, $data], JSON_THROW_ON_ERROR)), 0, 20);
    }

    public static function jpeg(string $type, array $data): string
    {
        abort_unless(extension_loaded('gd'), 503);
        $drawing = new self;
        $drawing->$type($data);
        ob_start();
        imagejpeg($drawing->card, null, 90);

        return ob_get_clean();
    }

    private function event(array $data): void
    {
        $photo = self::photo($data['photo'] ?? null);
        $this->start($photo ? 'event-cover' : 'event', $photo, [332, 75, 360, 480]);
        if (isset($data['day'])) {
            foreach ([['day', 176, 245], ['month', 56, 393], ['year', 34, 459]] as [$key, $size, $middle]) {
                $this->centered($data[$key], $size, 196, $middle, self::NAVY, 236);
            }
        } else {
            $this->centered('MTC', 110, 196, 315, self::NAVY, 200);
        }
        $place = $this->row('pin', $data['place'] ?? null, $photo ? 378 : 690);
        if (! $photo) {
            $this->stack([$this->title($data['title'], 82, 690, 3), $this->row('calendar', $data['date'] ?? null, 690), $place], 1084, 150, 540);

            return;
        }
        $bottom = 528 - ($place['height'] ?? 0);
        $this->stack([$this->title($data['title'], 56, 378, 4)], 1100, 150, $bottom);
        $this->stack([$place], 1100, $bottom, 528);
    }

    private function member(array $data): void
    {
        $photo = self::photo($data['photo'] ?? null);
        $this->start('member', $photo, [128, 198, 320, 310], $data['name'] ?? null ? self::NAVY : self::BLUE);
        if (! $photo) {
            $initial = ArabicText::initial($data['name'] ?? null);
            $this->centered($initial ?? 'MTC', $initial ? 250 : 110, 288, 353, $initial ? self::MINT : 0xFFFFFF, 280);
        }
        $this->stack([
            $this->title(ArabicText::clean($data['name'] ?? null) ?: 'عضو في مجتمع المنصورة للتكنولوجيا', 78, 580, 3),
            $this->text($data['role'] ?? null, 35, 580, 2, self::BLUE, smallest: .75),
        ], 1136, 115, 545);
    }

    private function company(array $data): void
    {
        $this->start('company');
        if ($logo = self::open($data['photo'] ?? null)) {
            $scale = min(264 / imagesx($logo), 216 / imagesy($logo));
            [$w, $h] = [max(1, (int) round(imagesx($logo) * $scale)), max(1, (int) round(imagesy($logo) * $scale))];
            imagecopyresampled($this->card, $logo, 272 - intdiv($w, 2), 392 - intdiv($h, 2), 0, 0, $w, $h, imagesx($logo), imagesy($logo));
        } else {
            $this->centered(ArabicText::initial($data['name'] ?? null) ?? 'MTC', 180, 272, 392, self::CORAL, 270);
        }
        $this->stack([
            $this->title(ArabicText::clean($data['name'] ?? null) ?: 'شركة في مجتمع المنصورة', 84, 620, 3),
            $this->text($data['about'] ?? null, 35, 620, 2, 0x00695F, smallest: .75),
            $this->row('pin', $data['place'] ?? null, 620),
        ], 1136, 165, 515);
    }

    private function opportunity(array $data): void
    {
        $this->start('opportunity');
        $kind = ArabicText::clean($data['kind']);
        $width = $this->width($kind, 36, 'black');
        imagefilledrectangle($this->card, 1020 - $width - 52, 87, 1020, 149, self::NAVY);
        $this->write($kind, 36, 994, 131, 0xFFC93C, 'black');

        $facts = array_filter([$this->row('briefcase', $data['payment'] ?? null, 300, 36, 1)]);
        $used = $facts ? $facts[0]['width'] + 48 : 0;
        $facts[] = $this->row('pin', $data['place'] ?? null, 840 - $used, 36, 1);
        $facts = array_values(array_filter($facts));
        $title = $this->title($data['title'], 92, 840, 3);
        $height = $title['height'] + ($facts ? 22 + $facts[0]['height'] : 0);
        $top = intdiv(156 + 474 - $height, 2);
        $this->paint($title, 1020, $top);
        $x = 1020;
        foreach ($facts as $fact) {
            $this->paint($fact, $x, $top + $height - $fact['height']);
            $x -= $fact['width'] + 48;
        }
    }

    // Photos go under the artwork, which has a transparent window with the right corners.
    private function start(string $artwork, ?GdImage $photo = null, array $window = [], int $fill = 0xFFFFFF): void
    {
        $this->card = imagecreatetruecolor(1200, 630);
        imagefill($this->card, 0, 0, $fill);
        if ($photo) {
            [$x, $y, $w, $h] = $window;
            [$pw, $ph] = [imagesx($photo), imagesy($photo)];
            $scale = max($w / $pw, $h / $ph);
            [$cw, $ch] = [min($pw, (int) round($w / $scale)), min($ph, (int) round($h / $scale))];
            // Faces usually sit in the upper part of a portrait.
            imagecopyresampled($this->card, $photo, $x, $y, intdiv($pw - $cw, 2), (int) (($ph - $ch) * ($artwork === 'member' ? .3 : .5)), $w, $h, $cw, $ch);
        }
        imagecopy($this->card, imagecreatefrompng(resource_path("share/$artwork.png")), 0, 0, 0, 0, 1200, 630);
    }

    // A missing or unreadable upload falls back to the version without a photo.
    private static function photo(?string $path): ?GdImage
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }
        try {
            return imagecreatefromstring(ShareImage::jpeg($path, 'cover')) ?: null;
        } catch (HttpException) {
            return null;
        }
    }

    // Logos keep their transparency on the white sign.
    private static function open(?string $path): ?GdImage
    {
        $disk = Storage::disk('local');
        $info = $path && $disk->exists($path) ? @getimagesize($disk->path($path)) : null;
        if (! $info || $info[0] * $info[1] > 24000000 || ! ($image = @imagecreatefromstring($disk->get($path)))) {
            return null;
        }
        imagepalettetotruecolor($image);

        return $image;
    }

    private function title(string $text, int $size, int $width, int $lines): array
    {
        return $this->text($text, $size, $width, $lines, self::NAVY, 'black') ?? ['lines' => [], 'height' => 0];
    }

    private function row(string $icon, ?string $text, int $width, int $size = 31, int $lines = 2): ?array
    {
        $block = $this->text($text, $size, $width - 47, $lines, self::NAVY, 'bold', .8);

        return $block ? ['icon' => $icon, 'width' => $block['width'] + 47] + $block : null;
    }

    // Uses the largest size that fits. Whatever is still too long at the smallest size ends with an ellipsis.
    private function text(?string $text, int $max, int $width, int $limit, int $color, string $font = 'bold', float $smallest = .55): ?array
    {
        $words = array_values(array_filter(explode(' ', ArabicText::clean($text)), 'strlen'));
        if (! $words) {
            return null;
        }
        for ($count = 1; $count <= $limit; $count++) {
            $floor = $max * ($count === $limit ? $smallest : max($smallest, .8));
            for ($size = $max; $size >= $floor; $size -= 2) {
                $lines = $this->wrap($words, $width / $size, $font);
                if ($lines && count($lines) <= $count) {
                    return $this->block($lines, $size, $color, $font);
                }
            }
        }
        $size = (int) ceil($max * $smallest);
        $lines = [];
        $line = '';
        foreach (mb_str_split(implode(' ', $words)) as $char) {
            if ($this->width($line.$char.'…', $size, $font) <= $width) {
                $line .= $char;

                continue;
            }
            // Break at a space when there is one, otherwise inside the long word.
            $space = $char === ' ' || count($lines) === $limit - 1 ? false : mb_strrpos($line, ' ');
            $lines[] = trim($space ? mb_substr($line, 0, $space) : $line);
            $line = ltrim(($space ? mb_substr($line, $space + 1) : '').$char);
            if (count($lines) === $limit) {
                $last = $lines[$limit - 1];
                $space = mb_strrpos($last, ' ');
                $lines[$limit - 1] = ($space > mb_strlen($last) / 2 ? mb_substr($last, 0, $space) : $last).'…';
                $line = '';
                break;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $this->block($lines, $size, $color, $font);
    }

    // Widths here are relative to the font size. Lines come out balanced, like the site headings.
    private function wrap(array $words, float $width, string $font): ?array
    {
        $fill = function (float $limit) use ($words, $font): ?array {
            $space = .25;
            $lines = [];
            $used = 0;
            foreach ($words as $word) {
                $w = $this->widths[$font][$word] ??= $this->width($word, 100, $font) / 100;
                if ($w > $limit) {
                    return null;
                }
                if ($lines && $used + $space + $w <= $limit) {
                    $lines[array_key_last($lines)] .= ' '.$word;
                    $used += $space + $w;
                } else {
                    $lines[] = $word;
                    $used = $w;
                }
            }

            return $lines;
        };
        $lines = $fill($width);
        while ($lines && count($lines) > 1 && ($tighter = $fill($width *= .97)) && count($tighter) === count($lines)) {
            $lines = $tighter;
        }

        return $lines;
    }

    private function block(array $lines, int $size, int $color, string $font): array
    {
        $leading = $font === 'black' ? 1.33 : 1.45;

        return compact('lines', 'size', 'color', 'font', 'leading') + [
            'height' => (int) ceil(count($lines) * $size * $leading),
            'width' => max(array_map(fn ($line) => $this->width($line, $size, $font), $lines)),
        ];
    }

    private function stack(array $blocks, int $right, int $top, int $bottom): void
    {
        $blocks = array_filter($blocks);
        $y = intdiv($top + $bottom - array_sum(array_column($blocks, 'height')) - 9 * (count($blocks) - 1), 2);
        foreach ($blocks as $block) {
            $this->paint($block, $right, $y);
            $y += $block['height'] + 9;
        }
    }

    private function paint(array $block, int $right, int $y): void
    {
        if (isset($block['icon'])) {
            $icon = imagecreatefrompng(resource_path("share/icon-{$block['icon']}.png"));
            imagecopyresampled($this->card, $icon, $right - 33, $y + (int) round($block['size'] * $block['leading'] / 2) - 16, 0, 0, 33, 33, 40, 40);
            $right -= 47;
        }
        foreach ($block['lines'] as $i => $line) {
            // The offset puts Cairo's baseline where a browser would with this line height.
            $this->write($line, $block['size'], $right, $y + (int) round($block['size'] * ($block['leading'] * ($i + .5) + .366)), $block['color'], $block['font']);
        }
    }

    private function centered(string $text, int $size, int $x, int $middle, int $color, int $width): void
    {
        $size = (int) min($size, $size * $width / max(1, $this->width($text, $size, 'black')));
        $box = $this->box($text, $size, 'black');
        $this->write($text, $size, $x + intdiv($box[2] - $box[0], 2), $middle - intdiv($box[1] + $box[7], 2), $color, 'black');
    }

    private function write(string $line, int $size, int $right, int $baseline, int $color, string $font): void
    {
        $box = $this->box($line, $size, $font);
        imagettftext($this->card, $size * .75, 0, $right - $box[2], $baseline, $color, resource_path("share/cairo-$font.ttf"), ArabicText::visual($line));
    }

    private function width(string $line, int $size, string $font): int
    {
        $box = $this->box($line, $size, $font);

        return $box[2] - $box[0];
    }

    private function box(string $line, int $size, string $font): array
    {
        return imagettfbbox($size * .75, 0, resource_path("share/cairo-$font.ttf"), ArabicText::visual($line));
    }
}
