<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\File;

/**
 * Generates a 1200×630 social share card (headline + logo over the featured image)
 * with GD. GD has no complex-script shaping, so Bangla pre-base vowel signs are
 * reordered before drawing; conjuncts render in their explicit (hasanta) form.
 */
class ShareCardService
{
    public const W = 1200;

    public const H = 630;

    public function forPost(Post $post): string
    {
        $dir = storage_path('app/public/share-cards');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/'.$post->id.'-'.$post->updated_at?->timestamp.'.jpg';
        if (is_file($path)) {
            return $path;
        }
        foreach (glob($dir.'/'.$post->id.'-*.jpg') as $old) {
            @unlink($old);
        }

        $img = imagecreatetruecolor(self::W, self::H);
        [$r, $g, $b] = sscanf(setting('color_primary', '#0B3C7D'), '#%02x%02x%02x');
        imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));

        $source = $post->getFirstMedia('featured');
        $file = $source ? ($source->hasGeneratedConversion('large') ? $source->getPath('large') : $source->getPath()) : null;
        if ($file && is_file($file) && ($bg = @imagecreatefromstring(file_get_contents($file)))) {
            $this->cover($img, $bg);
            imagedestroy($bg);
        }

        // Dark gradient for legibility.
        for ($y = 0; $y < self::H; $y++) {
            $t = max(0, min(1, ($y - 150) / 380));
            $alpha = (int) max(15, min(127, 127 - 127 * $t));
            imagefilledrectangle($img, 0, $y, self::W, $y, imagecolorallocatealpha($img, 5, 15, 35, $alpha));
        }

        $font = resource_path('fonts/HindSiliguri-Bold.ttf');
        $white = imagecolorallocate($img, 255, 255, 255);
        $red = imagecolorallocate($img, 225, 29, 46);

        // Brand bar
        imagefilledrectangle($img, 0, self::H - 70, self::W, self::H, imagecolorallocate($img, $r, $g, $b));
        imagefilledrectangle($img, 0, self::H - 74, self::W, self::H - 70, $red);
        imagettftext($img, 26, 0, 48, self::H - 24, $white, $font, $this->shape((string) setting('site_name_bn')));
        if ($cat = $post->primaryCategory) {
            $label = $this->shape($cat->name_bn);
            $box = imagettfbbox(20, 0, $font, $label);
            imagettftext($img, 20, 0, self::W - 48 - ($box[2] - $box[0]), self::H - 26, $white, $font, $label);
        }

        // Headline (max 3 lines)
        $lines = $this->wrap($post->title_bn, $font, 46, self::W - 120);
        $lines = array_slice($lines, 0, 3);
        $y = self::H - 110 - (count($lines) - 1) * 64;
        foreach ($lines as $line) {
            imagettftext($img, 46, 0, 60, $y, $white, $font, $this->shape($line));
            $y += 64;
        }

        imagejpeg($img, $path, 85);
        imagedestroy($img);

        return $path;
    }

    protected function cover(\GdImage $dst, \GdImage $src): void
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = max(self::W / $sw, self::H / $sh);
        $cw = (int) (self::W / $scale);
        $ch = (int) (self::H / $scale);
        imagecopyresampled($dst, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), self::W, self::H, $cw, $ch);
    }

    protected function wrap(string $text, string $font, int $size, int $max): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $try = trim($line.' '.$word);
            $box = imagettfbbox($size, 0, $font, $this->shape($try));
            if ($box[2] - $box[0] > $max && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    /** Visual reordering of Bangla pre-base matras for renderers without shaping. */
    public function shape(string $text): string
    {
        $text = str_replace(["\u{09CB}", "\u{09CC}"], ["\u{09C7}\u{09BE}", "\u{09C7}\u{09D7}"], $text);
        $consonant = '[\x{0995}-\x{09B9}\x{09DC}-\x{09DF}]';
        $cluster = "((?:$consonant\x{09CD})*$consonant\x{09BC}?)";

        return preg_replace("/$cluster([\x{09BF}\x{09C7}\x{09C8}])/u", '$2$1', $text);
    }
}
