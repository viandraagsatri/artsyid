<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class WatermarkService
{
    public const WATERMARK_TEXT = 'ARTSY ID - PREVIEW ONLY';

    public const MAX_PREVIEW_DIMENSION = 1400;

    private const FONT_CANDIDATES = [
        'C:/Windows/Fonts/arialbd.ttf',
        'C:/Windows/Fonts/segoeuib.ttf',
        'C:/Windows/Fonts/arial.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
    ];

    public function generateWatermarkedPreview(string $sourceRelativePath, int $orderId): string
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($sourceRelativePath)) {
            throw new RuntimeException('Berkas sumber untuk watermark tidak ditemukan.');
        }

        $bytes = $disk->get($sourceRelativePath);
        if (! is_string($bytes) || $bytes === '') {
            throw new RuntimeException('Berkas sumber gambar kosong atau tidak dapat dibaca.');
        }

        $sourceImage = @imagecreatefromstring($bytes);
        if (! $sourceImage instanceof GdImage) {
            throw new RuntimeException('Format gambar tidak valid untuk pemrosesan watermark.');
        }

        $sourceImage = $this->applyExifOrientation($sourceImage, $bytes);

        $srcWidth = imagesx($sourceImage);
        $srcHeight = imagesy($sourceImage);

        if ($srcWidth <= 0 || $srcHeight <= 0) {
            unset($sourceImage);
            throw new RuntimeException('Dimensi gambar sumber tidak valid.');
        }

        [$targetWidth, $targetHeight] = $this->calculateTargetDimensions($srcWidth, $srcHeight);

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if (! $canvas instanceof GdImage) {
            unset($sourceImage);
            throw new RuntimeException('Gagal menginisialisasi kanvas pratinjau GD.');
        }

        $bgColor = imagecolorallocate($canvas, 248, 250, 252);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $bgColor);
        imagealphablending($canvas, true);

        imagecopyresampled(
            $canvas,
            $sourceImage,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $srcWidth,
            $srcHeight
        );

        unset($sourceImage);

        $this->drawDiagonalWatermark($canvas, $targetWidth, $targetHeight);

        ob_start();
        $encoded = imagejpeg($canvas, null, 85);
        $jpegBinary = ob_get_clean();

        unset($canvas);

        if (! $encoded || ! is_string($jpegBinary) || $jpegBinary === '') {
            throw new RuntimeException('Gagal mengompresi gambar pratinjau ber-watermark.');
        }

        $destPath = "order-tracks/{$orderId}/watermarked/" . Str::uuid()->toString() . '.jpg';
        if (! $disk->put($destPath, $jpegBinary)) {
            throw new RuntimeException('Gagal menyimpan berkas pratinjau ber-watermark.');
        }

        return $destPath;
    }

    public function isValidWatermarkedPath(string $path, int $orderId): bool
    {
        return (bool) preg_match(
            '#^order-tracks/' . $orderId . '/watermarked/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i',
            $path
        );
    }

    public function isValidFinalPath(string $path, int $orderId): bool
    {
        return (bool) preg_match(
            '#^order-tracks/' . $orderId . '/final/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i',
            $path
        );
    }

    public function isValidRawPath(string $path, int $orderId): bool
    {
        return (bool) preg_match(
            '#^order-tracks/' . $orderId . '/raw/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i',
            $path
        );
    }

    private function applyExifOrientation(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        try {
            $stream = @fopen('php://memory', 'rb+');
            if ($stream === false) {
                return $image;
            }

            fwrite($stream, $bytes);
            rewind($stream);
            $exif = @exif_read_data($stream);
            fclose($stream);

            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

            return match ($orientation) {
                3 => imagerotate($image, 180, 0) ?: $image,
                6 => imagerotate($image, -90, 0) ?: $image,
                8 => imagerotate($image, 90, 0) ?: $image,
                default => $image,
            };
        } catch (\Throwable) {
            return $image;
        }
    }

    private function calculateTargetDimensions(int $width, int $height): array
    {
        $maxSide = max($width, $height);
        if ($maxSide <= self::MAX_PREVIEW_DIMENSION) {
            return [$width, $height];
        }

        $scale = self::MAX_PREVIEW_DIMENSION / $maxSide;

        return [
            max(1, (int) round($width * $scale)),
            max(1, (int) round($height * $scale)),
        ];
    }

    private function drawDiagonalWatermark(GdImage $canvas, int $width, int $height): void
    {
        $fontPath = $this->resolveFontPath();

        if ($fontPath !== null && function_exists('imagettftext')) {
            $fontSize = max(14, min(32, (int) round(min($width, $height) * 0.036)));
            $shadowColor = imagecolorallocatealpha($canvas, 30, 41, 59, 88);
            $textColor = imagecolorallocatealpha($canvas, 255, 255, 255, 64);

            $stepX = max(240, (int) round($fontSize * 16));
            $stepY = max(140, (int) round($fontSize * 7));

            $row = 0;
            for ($y = -$height; $y <= $height * 2; $y += $stepY) {
                $offsetX = ($row % 2 === 1) ? (int) round($stepX / 2) : 0;
                for ($x = -$width + $offsetX; $x <= $width * 2; $x += $stepX) {
                    @imagettftext($canvas, $fontSize, 30, $x + 2, $y + 2, $shadowColor, $fontPath, self::WATERMARK_TEXT);
                    @imagettftext($canvas, $fontSize, 30, $x, $y, $textColor, $fontPath, self::WATERMARK_TEXT);
                }
                $row++;
            }

            $centerFontSize = max(18, min(42, (int) round(min($width, $height) * 0.052)));
            $centerShadow = imagecolorallocatealpha($canvas, 30, 41, 59, 72);
            $centerText = imagecolorallocatealpha($canvas, 253, 241, 169, 46);
            $bbox = @imagettfbbox($centerFontSize, 30, $fontPath, self::WATERMARK_TEXT);

            if (is_array($bbox)) {
                $minX = min($bbox[0], $bbox[2], $bbox[4], $bbox[6]);
                $maxX = max($bbox[0], $bbox[2], $bbox[4], $bbox[6]);
                $minY = min($bbox[1], $bbox[3], $bbox[5], $bbox[7]);
                $maxY = max($bbox[1], $bbox[3], $bbox[5], $bbox[7]);
                $centerX = (int) round(($width - ($maxX - $minX)) / 2 - $minX);
                $centerY = (int) round(($height - ($maxY - $minY)) / 2 - $minY);

                @imagettftext($canvas, $centerFontSize, 30, $centerX + 2, $centerY + 2, $centerShadow, $fontPath, self::WATERMARK_TEXT);
                @imagettftext($canvas, $centerFontSize, 30, $centerX, $centerY, $centerText, $fontPath, self::WATERMARK_TEXT);
            }

            return;
        }

        $this->drawFallbackBitmapWatermark($canvas, $width, $height);
    }

    private function drawFallbackBitmapWatermark(GdImage $canvas, int $width, int $height): void
    {
        $font = 5;
        $label = self::WATERMARK_TEXT;
        $stampW = imagefontwidth($font) * strlen($label) + 16;
        $stampH = imagefontheight($font) + 12;

        $stamp = imagecreatetruecolor($stampW, $stampH);
        if (! $stamp instanceof GdImage) {
            return;
        }

        imagealphablending($stamp, false);
        imagesavealpha($stamp, true);
        $transparent = imagecolorallocatealpha($stamp, 0, 0, 0, 127);
        imagefill($stamp, 0, 0, $transparent);

        $shadow = imagecolorallocatealpha($stamp, 30, 41, 59, 78);
        $white = imagecolorallocatealpha($stamp, 255, 255, 255, 58);
        imagestring($stamp, $font, 9, 7, $label, $shadow);
        imagestring($stamp, $font, 8, 6, $label, $white);

        $rotated = imagerotate($stamp, 30, $transparent);
        unset($stamp);

        if (! $rotated instanceof GdImage) {
            return;
        }

        imagealphablending($rotated, true);
        imagesavealpha($rotated, true);

        $tileW = imagesx($rotated);
        $tileH = imagesy($rotated);
        $stepX = max(200, $tileW + 40);
        $stepY = max(140, $tileH + 40);

        for ($y = 0; $y < $height; $y += $stepY) {
            for ($x = 0; $x < $width; $x += $stepX) {
                imagecopy($canvas, $rotated, $x, $y, 0, 0, $tileW, $tileH);
            }
        }

        unset($rotated);
    }

    private function resolveFontPath(): ?string
    {
        foreach (self::FONT_CANDIDATES as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
