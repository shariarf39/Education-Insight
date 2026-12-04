<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\File;

/**
 * Generates demo images (GD) and a minimal PDF so the seeders work offline.
 */
class DemoAssets
{
    public static function dir(): string
    {
        $dir = storage_path('app/demo-assets');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** Real CC-licensed photos downloaded by `php artisan portal:fetch-demo-photos`. */
    public static function photos(string $topic): array
    {
        return glob(self::dir()."/photos/{$topic}-*.jpg") ?: [];
    }

    /**
     * A real photo for a topic (cycling through what is available), or a generated
     * illustration when no photos were downloaded (offline install).
     *
     * @return array{path:string, credit:?string}
     */
    public static function photo(string $topic, int $i): array
    {
        $files = self::photos($topic) ?: self::photos('students') ?: self::photos('campus');
        if (! $files) {
            return ['path' => self::image($i), 'credit' => null];
        }
        $file = $files[$i % count($files)];
        static $credits = null;
        $credits ??= json_decode((string) @file_get_contents(self::dir().'/photos/credits.json'), true) ?: [];
        $c = $credits[basename($file)] ?? null;
        $artist = $c ? mb_substr(preg_replace('/\s+/', ' ', $c['artist']), 0, 60) : null;

        return ['path' => $file, 'credit' => $c ? "{$artist} / {$c['license']} (Wikimedia Commons)" : null];
    }

    /** Newspaper-style e-paper page: masthead with logo, photos and text columns. */
    public static function epaperPage(int $page, array $photos): string
    {
        $path = self::dir()."/epaper-{$page}.jpg";
        $W = 1000;
        $H = 1400;
        $im = imagecreatetruecolor($W, $H);
        $white = imagecolorallocate($im, 252, 251, 247);
        $ink = imagecolorallocate($im, 40, 40, 40);
        $grey = imagecolorallocate($im, 175, 175, 175);
        $navy = imagecolorallocate($im, 14, 42, 92);
        $gold = imagecolorallocate($im, 184, 145, 58);
        imagefill($im, 0, 0, $white);
        $font = resource_path('fonts/HindSiliguri-Bold.ttf');
        $shape = fn ($t) => app(\App\Services\ShareCardService::class)->shape($t);

        // Masthead
        $logo = public_path('images/logo-header.png');
        if (is_file($logo) && $page === 1) {
            $l = imagecreatefrompng($logo);
            $lw = 520;
            $lh = (int) (imagesy($l) * $lw / imagesx($l));
            imagecopyresampled($im, $l, ($W - $lw) / 2, 25, 0, 0, $lw, $lh, imagesx($l), imagesy($l));
            $y = 40 + $lh;
        } else {
            imagettftext($im, 22, 0, 40, 60, $navy, $font, $shape('এডুকেশন ইনসাইট ২৪/৭').'   |   '.$shape('পৃষ্ঠা').' '.\App\Support\Bangla::digits($page));
            $y = 80;
        }
        imagefilledrectangle($im, 30, $y, $W - 30, $y + 4, $navy);
        imagefilledrectangle($im, 30, $y + 8, $W - 30, $y + 9, $gold);
        $y += 30;

        $headlines = ['শিক্ষা খাতে নতুন উদ্যোগ', 'ভর্তি পরীক্ষার তারিখ ঘোষণা', 'ফলাফলে এগিয়ে মেয়েরা', 'ক্যাম্পাসে উৎসবের আমেজ', 'বৃত্তির আবেদন শুরু', 'নতুন বই বিতরণ'];
        $blocks = [[30, $y, 600, 380], [650, $y, 320, 180], [650, $y + 400, 320, 180], [30, $y + 640, 460, 260]];
        foreach ($blocks as $k => [$x, $by, $w, $h]) {
            $hl = $headlines[($page + $k) % count($headlines)];
            imagettftext($im, $k === 0 ? 30 : 20, 0, $x, $by + ($k === 0 ? 34 : 26), $ink, $font, $shape($hl));
            $py = $by + ($k === 0 ? 50 : 38);
            if (($src = $photos[$k % max(1, count($photos))] ?? null) && ($p = @imagecreatefromjpeg($src))) {
                $sw = imagesx($p);
                $sh = imagesy($p);
                $scale = max($w / $sw, $h / $sh);
                imagecopyresampled($im, $p, $x, $py, (int) (($sw - $w / $scale) / 2), (int) (($sh - $h / $scale) / 2), $w, $h, (int) ($w / $scale), (int) ($h / $scale));
            }
            for ($line = 0, $ly = $py + $h + 18; $line < 6; $line++, $ly += 16) {
                imagefilledrectangle($im, $x, $ly, $x + $w - ($line === 5 ? 120 : 0), $ly + 6, $grey);
            }
        }
        // text-only column bottom right
        for ($c = 0; $c < 2; $c++) {
            $x = 520 + $c * 230;
            imagettftext($im, 18, 0, $x, $y + 670, $ink, $font, $shape($headlines[($page + 4 + $c) % 6]));
            for ($line = 0, $ly = $y + 690; $ly < $H - 60; $line++, $ly += 16) {
                imagefilledrectangle($im, $x, $ly, $x + 210 - ($line % 7 === 6 ? 80 : 0), $ly + 6, $grey);
            }
        }
        imagejpeg($im, $path, 85);

        return $path;
    }

    /** Abstract "education" illustration: gradient + book/cap shapes. */
    public static function image(int $i, int $w = 1280, int $h = 720): string
    {
        $path = self::dir()."/img-{$i}-{$w}x{$h}.jpg";
        if (is_file($path)) {
            return $path;
        }
        $palettes = [
            [[11, 60, 125], [15, 157, 138]], [[15, 23, 42], [11, 60, 125]], [[225, 29, 46], [11, 60, 125]],
            [[15, 157, 138], [6, 78, 59]], [[30, 64, 175], [99, 102, 241]], [[180, 83, 9], [225, 29, 46]],
            [[71, 85, 105], [15, 23, 42]], [[8, 145, 178], [11, 60, 125]],
        ];
        [$a, $b] = $palettes[$i % count($palettes)];
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $c = imagecolorallocate($im, (int) ($a[0] + ($b[0] - $a[0]) * $t), (int) ($a[1] + ($b[1] - $a[1]) * $t), (int) ($a[2] + ($b[2] - $a[2]) * $t));
            imageline($im, 0, $y, $w, $y, $c);
        }
        mt_srand($i * 7919);
        for ($k = 0; $k < 14; $k++) {
            $col = imagecolorallocatealpha($im, 255, 255, 255, mt_rand(100, 120));
            $r = mt_rand(40, 260);
            imagefilledellipse($im, mt_rand(0, $w), mt_rand(0, $h), $r, $r, $col);
        }
        $white = imagecolorallocatealpha($im, 255, 255, 255, 20);
        $s = $h / 720;
        $cx = (int) ($w / 2 + mt_rand(-200, 200) * $s);
        $cy = (int) ($h / 2);
        switch ($i % 3) {
            case 0: // graduation cap
                imagefilledpolygon($im, [$cx, (int) ($cy - 120 * $s), (int) ($cx - 220 * $s), (int) ($cy - 10 * $s), $cx, (int) ($cy + 100 * $s), (int) ($cx + 220 * $s), (int) ($cy - 10 * $s)], $white);
                imagefilledrectangle($im, (int) ($cx - 120 * $s), (int) ($cy + 20 * $s), (int) ($cx + 120 * $s), (int) ($cy + 140 * $s), $white);
                break;
            case 1: // open book
                imagefilledpolygon($im, [(int) ($cx - 260 * $s), (int) ($cy - 110 * $s), (int) ($cx - 10 * $s), (int) ($cy - 70 * $s), (int) ($cx - 10 * $s), (int) ($cy + 140 * $s), (int) ($cx - 260 * $s), (int) ($cy + 100 * $s)], $white);
                imagefilledpolygon($im, [(int) ($cx + 260 * $s), (int) ($cy - 110 * $s), (int) ($cx + 10 * $s), (int) ($cy - 70 * $s), (int) ($cx + 10 * $s), (int) ($cy + 140 * $s), (int) ($cx + 260 * $s), (int) ($cy + 100 * $s)], $white);
                break;
            default: // building with columns
                imagefilledpolygon($im, [(int) ($cx - 240 * $s), (int) ($cy - 60 * $s), $cx, (int) ($cy - 170 * $s), (int) ($cx + 240 * $s), (int) ($cy - 60 * $s)], $white);
                for ($c = -3; $c <= 3; $c++) {
                    imagefilledrectangle($im, (int) ($cx + $c * 64 * $s - 18 * $s), (int) ($cy - 40 * $s), (int) ($cx + $c * 64 * $s + 18 * $s), (int) ($cy + 120 * $s), $white);
                }
                imagefilledrectangle($im, (int) ($cx - 250 * $s), (int) ($cy + 125 * $s), (int) ($cx + 250 * $s), (int) ($cy + 150 * $s), $white);
        }
        imagejpeg($im, $path, 82);
        imagedestroy($im);

        return $path;
    }

    /** Simple banner for ad slots. */
    public static function banner(string $name, int $w, int $h, array $rgb): string
    {
        $path = self::dir()."/ad-{$name}.png";
        $im = imagecreatetruecolor($w, $h);
        // navy → brand colour diagonal gradient
        for ($x = 0; $x < $w; $x++) {
            $t = $x / max(1, $w - 1);
            $c = imagecolorallocate($im, (int) (14 + ($rgb[0] - 14) * $t), (int) (42 + ($rgb[1] - 42) * $t), (int) (92 + ($rgb[2] - 92) * $t));
            imageline($im, $x, 0, $x, $h, $c);
        }
        $gold = imagecolorallocate($im, 227, 199, 122);
        imagefilledrectangle($im, 0, $h - max(3, (int) ($h / 30)), $w, $h, $gold);
        $font = resource_path('fonts/HindSiliguri-Bold.ttf');
        $shape = fn ($t) => app(\App\Services\ShareCardService::class)->shape($t);

        $tall = $h > $w * 0.6;
        $pad = (int) (min($w, $h) * 0.12);
        $tile = $tall ? (int) min($w * 0.4, $h * 0.32) : (int) ($h - 2 * $pad);
        $tx = $pad;
        $ty = $pad;
        if (! $tall) {
            $ty = (int) (($h - $tile) / 2);
        }
        if (is_file($e = public_path('images/logo-emblem.png')) && $tile > 20) {
            imagefilledrectangle($im, $tx, $ty, $tx + $tile, $ty + $tile, imagecolorallocate($im, 255, 255, 255));
            $em = imagecreatefrompng($e);
            imagealphablending($im, true);
            $ew = imagesx($em);
            $eh = imagesy($em);
            $sc = min(($tile * 0.86) / $ew, ($tile * 0.86) / $eh);
            imagecopyresampled($im, $em, (int) ($tx + ($tile - $ew * $sc) / 2), (int) ($ty + ($tile - $eh * $sc) / 2), 0, 0, (int) ($ew * $sc), (int) ($eh * $sc), $ew, $eh);
        }
        if ($tall) {
            $lines = [$shape('আপনার বিজ্ঞাপন'), $shape('এখানে দিন'), $w.' × '.$h];
            $textX = $pad;
            $avail = $w - 2 * $pad;
            $size = (int) max(12, $h / 11);
        } else {
            $lines = [$shape('আপনার বিজ্ঞাপন এখানে দিন'), 'ads@educationinsight247.com  ·  '.$w.'×'.$h];
            $textX = $tx + $tile + max(8, $pad);
            $avail = $w - $textX - $pad;
            $size = (int) max(9, $h / 4);
        }
        while ($size > 8 && (($bb = imagettfbbox($size, 0, $font, $lines[0]))[2] - $bb[0]) > $avail) {
            $size--;
        }
        $y = $tall ? $ty + $tile + $pad + $size : (int) ($h / 2 + $size * 0.1);
        foreach ($lines as $k => $line) {
            $sz = $k === 0 || ($tall && $k === 1) ? $size : (int) max(7, $size * 0.45);
            imagettftext($im, $sz, 0, $textX, $y, $k === 0 || ($tall && $k === 1) ? imagecolorallocate($im, 255, 255, 255) : $gold, $font, $line);
            $y += (int) ($sz * 1.45);
        }
        imagepng($im, $path);

        return $path;
    }

    /** Minimal valid one-page PDF. */
    public static function pdf(string $name, string $text): string
    {
        $path = self::dir()."/{$name}.pdf";
        $text = preg_replace('/[^\x20-\x7E]/', '', $text);
        $stream = "BT /F1 20 Tf 60 760 Td ({$text}) Tj ET\nBT /F1 12 Tf 60 730 Td (Demo document generated by Education Insight 24/7 seeder.) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $n => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($n + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= str_pad((string) $o, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        file_put_contents($path, $pdf);

        return $path;
    }
}
