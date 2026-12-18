<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class CompanyLogoProcessor
{
    private const MAX_IMAGE_DIMENSION = 4096;

    private const MAX_OUTPUT_DIMENSION = 1600;

    private const WEBP_QUALITY = 82;

    private const COLOR_SAMPLE_LIMIT = 2500;

    /**
     * @return array{primary: ?string, secondary: ?string}
     */
    public function suggestColors(string $imageContents): array
    {
        $image = $this->decodeImage($imageContents);

        $width = imagesx($image);
        $height = imagesy($image);
        $sampleStep = max(1, (int) ceil(sqrt(($width * $height) / self::COLOR_SAMPLE_LIMIT)));
        $buckets = [];

        for ($y = 0; $y < $height; $y += $sampleStep) {
            for ($x = 0; $x < $width; $x += $sampleStep) {
                $pixel = imagecolorat($image, $x, $y);

                if (imageistruecolor($image)) {
                    $alpha = ($pixel >> 24) & 0x7F;
                    $red = ($pixel >> 16) & 0xFF;
                    $green = ($pixel >> 8) & 0xFF;
                    $blue = $pixel & 0xFF;
                } else {
                    $color = imagecolorsforindex($image, $pixel);
                    $alpha = $color['alpha'];
                    $red = $color['red'];
                    $green = $color['green'];
                    $blue = $color['blue'];
                }

                $isNearWhite = $red >= 245 && $green >= 245 && $blue >= 245;

                if ($alpha > 72 || $isNearWhite) {
                    continue;
                }

                $bucketKey = (($red >> 4) << 8) | (($green >> 4) << 4) | ($blue >> 4);
                $buckets[$bucketKey] ??= [
                    'count' => 0,
                    'red' => 0,
                    'green' => 0,
                    'blue' => 0,
                ];
                $buckets[$bucketKey]['count']++;
                $buckets[$bucketKey]['red'] += $red;
                $buckets[$bucketKey]['green'] += $green;
                $buckets[$bucketKey]['blue'] += $blue;
            }
        }

        uasort($buckets, fn (array $first, array $second): int => $second['count'] <=> $first['count']);

        $primary = null;
        $secondary = null;

        foreach ($buckets as $bucket) {
            $red = (int) round($bucket['red'] / $bucket['count']);
            $green = (int) round($bucket['green'] / $bucket['count']);
            $blue = (int) round($bucket['blue'] / $bucket['count']);

            if ($primary === null) {
                $primary = [$red, $green, $blue];

                continue;
            }

            $distanceSquared = ($red - $primary[0]) ** 2
                + ($green - $primary[1]) ** 2
                + ($blue - $primary[2]) ** 2;

            if ($distanceSquared >= 3600) {
                $secondary = [$red, $green, $blue];

                break;
            }
        }

        return [
            'primary' => $primary === null ? null : $this->toHexColor($primary),
            'secondary' => $secondary === null ? null : $this->toHexColor($secondary),
        ];
    }

    public function storeWebp(
        string $imageContents,
        string $directory = 'company-logos',
        ?string $originalName = null,
    ): string {
        $webpContents = $this->convertToWebp($imageContents);
        $disk = Storage::disk('public');
        $directory = rtrim($directory, '/');
        $fileName = $this->webpFileName($originalName);
        $path = $directory.'/'.$fileName;
        $fileNumber = 2;

        while ($disk->exists($path)) {
            $name = pathinfo($fileName, PATHINFO_FILENAME);
            $path = $directory.'/'.$name.'-'.$fileNumber.'.webp';
            $fileNumber++;
        }

        if (! $disk->put($path, $webpContents)) {
            throw new RuntimeException('No se pudo guardar el logotipo optimizado.');
        }

        return $path;
    }

    public function convertToWebp(string $imageContents): string
    {
        $source = $this->decodeImage($imageContents);

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(1, self::MAX_OUTPUT_DIMENSION / max($sourceWidth, $sourceHeight));
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $output = imagecreatetruecolor($width, $height);

        if (! $output instanceof \GdImage) {
            throw new RuntimeException('No se pudo preparar el logotipo para optimización.');
        }

        imagealphablending($output, false);
        imagesavealpha($output, true);
        $transparent = imagecolorallocatealpha($output, 0, 0, 0, 127);
        imagefilledrectangle($output, 0, 0, $width, $height, $transparent);

        if (! imagecopyresampled($output, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight)) {
            throw new RuntimeException('No se pudo redimensionar el logotipo.');
        }

        ob_start();

        try {
            if (! imagewebp($output, null, self::WEBP_QUALITY)) {
                throw new RuntimeException('No se pudo convertir el logotipo a WebP.');
            }

            $webpContents = ob_get_contents();

            if (! \is_string($webpContents) || $webpContents === '') {
                throw new RuntimeException('La conversión del logotipo produjo un archivo vacío.');
            }

            return $webpContents;
        } finally {
            ob_end_clean();
        }
    }

    private function decodeImage(string $imageContents): \GdImage
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            throw new RuntimeException('El servidor requiere GD con soporte WebP para procesar logotipos.');
        }

        $imageInformation = @getimagesizefromstring($imageContents);

        if (
            $imageInformation === false
            || ! \in_array($imageInformation['mime'] ?? null, ['image/jpeg', 'image/png', 'image/webp'], true)
        ) {
            throw new InvalidArgumentException('El logotipo debe ser una imagen PNG, JPG o WebP válida.');
        }

        $width = $imageInformation[0] ?? 0;
        $height = $imageInformation[1] ?? 0;

        if (
            $width < 1
            || $height < 1
            || $width > self::MAX_IMAGE_DIMENSION
            || $height > self::MAX_IMAGE_DIMENSION
        ) {
            throw new InvalidArgumentException('El logotipo no puede superar los 4096 píxeles por lado.');
        }

        $image = @imagecreatefromstring($imageContents);

        if (! $image instanceof \GdImage) {
            throw new InvalidArgumentException('No se pudo leer el contenido del logotipo.');
        }

        return $image;
    }

    private function webpFileName(?string $originalName): string
    {
        if ($originalName === null || trim($originalName) === '') {
            return Str::uuid().'.webp';
        }

        $fileName = basename(str_replace('\\', '/', $originalName));
        $name = pathinfo($fileName, PATHINFO_FILENAME);
        $name = preg_replace('/[\x00-\x1F<>:"|?*]/u', '-', $name);

        if (! \is_string($name)) {
            return Str::uuid().'.webp';
        }

        $name = trim(Str::limit($name, 120, ''), ' .-_');

        return $name === '' ? Str::uuid().'.webp' : $name.'.webp';
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $color
     */
    private function toHexColor(array $color): string
    {
        return \sprintf('#%02X%02X%02X', $color[0], $color[1], $color[2]);
    }
}
