<?php

namespace App\Support;

/**
 * Minimal word-level diff (LCS) used by "Compare revisions" in the admin.
 */
class TextDiff
{
    public static function html(?string $old, ?string $new, int $maxWords = 1500): string
    {
        $a = self::words($old, $maxWords);
        $b = self::words($new, $maxWords);
        $n = count($a);
        $m = count($b);

        $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $a[$i] === $b[$j] ? $lcs[$i + 1][$j + 1] + 1 : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }

        $out = [];
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $out[] = e($a[$i]);
                $i++;
                $j++;
            } elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
                $out[] = '<del style="background:#fee2e2;color:#991b1b">'.e($a[$i++]).'</del>';
            } else {
                $out[] = '<ins style="background:#dcfce7;color:#166534;text-decoration:none">'.e($b[$j++]).'</ins>';
            }
        }
        while ($i < $n) {
            $out[] = '<del style="background:#fee2e2;color:#991b1b">'.e($a[$i++]).'</del>';
        }
        while ($j < $m) {
            $out[] = '<ins style="background:#dcfce7;color:#166534;text-decoration:none">'.e($b[$j++]).'</ins>';
        }

        return implode(' ', $out);
    }

    protected static function words(?string $text, int $max): array
    {
        $plain = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], "\n", (string) $text))));

        return array_slice(preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY), 0, $max);
    }
}
