<?php
declare(strict_types=1);

namespace Nova\Util;

final class Image
{
    public static function load(string $path, string $mime)
    {
        return match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png'  => imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : null,
            default      => null
        };
    }

    public static function saveWebp($im, string $to, int $quality = 85): bool
    {
        if (!function_exists('imagewebp')) return false;
        imagepalettetotruecolor($im);
        imagealphablending($im, true);
        imagesavealpha($im, true);
        return imagewebp($im, $to, $quality);
    }

    public static function resizeToMax($srcIm, int $max): \GdImage
    {
        $w = imagesx($srcIm);
        $h = imagesy($srcIm);
        if ($w <= $max && $h <= $max) {
            // 复制一份
            $dst = imagecreatetruecolor($w, $h);
            imagealphablending($dst, true);
            imagesavealpha($dst, true);
            imagecopy($dst, $srcIm, 0,0,0,0,$w,$h);
            return $dst;
        }
        $ratio = min($max / $w, $max / $h);
        $nw = max(1, (int)round($w * $ratio));
        $nh = max(1, (int)round($h * $ratio));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, true);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $srcIm, 0,0,0,0, $nw,$nh, $w,$h);
        return $dst;
    }
}