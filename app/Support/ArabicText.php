<?php

namespace App\Support;

use Illuminate\Support\Str;

// GD draws code points left to right and never joins letters. Prepare a single
// line for it: pick the contextual glyph of each letter, then use visual order.
// Letters outside this table and the Latin range aren't in the bundled fonts.
final class ArabicText
{
    // First presentation form of each letter, followed by its number of forms.
    // Forms are stored in Unicode order: isolated, final, initial, medial.
    private const FORMS = [
        'ء' => [0xFE80, 1], 'آ' => [0xFE81, 2], 'أ' => [0xFE83, 2], 'ؤ' => [0xFE85, 2], 'إ' => [0xFE87, 2], 'ئ' => [0xFE89, 4],
        'ا' => [0xFE8D, 2], 'ب' => [0xFE8F, 4], 'ة' => [0xFE93, 2], 'ت' => [0xFE95, 4], 'ث' => [0xFE99, 4], 'ج' => [0xFE9D, 4],
        'ح' => [0xFEA1, 4], 'خ' => [0xFEA5, 4], 'د' => [0xFEA9, 2], 'ذ' => [0xFEAB, 2], 'ر' => [0xFEAD, 2], 'ز' => [0xFEAF, 2],
        'س' => [0xFEB1, 4], 'ش' => [0xFEB5, 4], 'ص' => [0xFEB9, 4], 'ض' => [0xFEBD, 4], 'ط' => [0xFEC1, 4], 'ظ' => [0xFEC5, 4],
        'ع' => [0xFEC9, 4], 'غ' => [0xFECD, 4], 'ف' => [0xFED1, 4], 'ق' => [0xFED5, 4], 'ك' => [0xFED9, 4], 'ل' => [0xFEDD, 4],
        'م' => [0xFEE1, 4], 'ن' => [0xFEE5, 4], 'ه' => [0xFEE9, 4], 'و' => [0xFEED, 2], 'ى' => [0xFEEF, 2], 'ي' => [0xFEF1, 4],
        'پ' => [0xFB56, 4], 'ڤ' => [0xFB6A, 4], 'چ' => [0xFB7A, 4], 'ژ' => [0xFB8A, 2], 'ک' => [0xFB8E, 4], 'گ' => [0xFB92, 4], 'ی' => [0xFBFC, 4],
    ];

    private const LAM_ALEF = ['آ' => 0xFEF5, 'أ' => 0xFEF7, 'إ' => 0xFEF9, 'ا' => 0xFEFB];

    private const MIRROR = ['(' => ')', ')' => '(', '[' => ']', ']' => '[', '{' => '}', '}' => '{', '<' => '>', '>' => '<', '«' => '»', '»' => '«'];

    private const RTL = '\x{0600}-\x{065F}\x{066A}-\x{06EF}\x{06FA}-\x{06FF}';

    private const LTR = 'A-Za-z0-9\x{00C0}-\x{00FF}\x{0660}-\x{0669}';

    public static function clean(?string $text): string
    {
        $text = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{0640}\p{Cf}]+/u', '', mb_scrub((string) $text));
        $letters = implode('', array_keys(self::FORMS));

        return Str::squish(preg_replace('/[^\x{20}-\x{7E}\x{A1}-\x{FF}\x{2013}\x{2014}\x{2018}\x{2019}\x{201C}\x{201D}\x{2022}\x{2026}\x{20AC}\x{060C}\x{061B}\x{061F}\x{0660}-\x{066A}'.$letters.']+/u', ' ', $text));
    }

    public static function initial(?string $text): ?string
    {
        return preg_match('/['.self::RTL.self::LTR.']/u', self::clean($text), $m) ? mb_strtoupper($m[0]) : null;
    }

    public static function visual(string $line): string
    {
        if (! preg_match('/['.self::RTL.']/u', $line)) {
            return $line;
        }
        // Latin words and numbers keep their own direction, with attached signs such as C++ or 50%
        // and any brackets opened inside them.
        [$rtl, $latin] = [self::RTL, self::LTR];
        $ltr = "/([+#\$€£@]*[$latin](?:[^$rtl]*\\([^$rtl()]*[$latin][%+#]*\\))?(?:[^$rtl]*[$latin])?[%+#°]*)/u";
        $parts = preg_split($ltr, $line, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $parts[$i] = implode('', array_map(fn ($c) => self::MIRROR[$c] ?? $c, array_reverse(self::shape($part))));
            }
        }

        return implode('', array_reverse($parts));
    }

    private static function shape(string $text): array
    {
        $chars = mb_str_split($text);
        $out = [];
        $joined = false; // Whether the previous letter connects to this one.
        for ($i = 0, $count = count($chars); $i < $count; $i++) {
            [$base, $forms] = self::FORMS[$chars[$i]] ?? [null, 0];
            if (! $base) {
                $out[] = $chars[$i];
                $joined = false;

                continue;
            }
            $next = $chars[$i + 1] ?? '';
            if ($chars[$i] === 'ل' && isset(self::LAM_ALEF[$next])) {
                $out[] = mb_chr(self::LAM_ALEF[$next] + ($joined ? 1 : 0));
                $joined = false;
                $i++;

                continue;
            }
            $before = $joined && $forms > 1;
            $after = $forms === 4 && (self::FORMS[$next][1] ?? 0) > 1;
            $out[] = mb_chr($base + ($after ? 2 : 0) + ($before ? 1 : 0));
            $joined = $after;
        }

        return $out;
    }
}
