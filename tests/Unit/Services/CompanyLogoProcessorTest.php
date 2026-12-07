<?php

namespace Tests\Unit\Services;

use App\Services\CompanyLogoProcessor;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CompanyLogoProcessorTest extends TestCase
{
    public function test_converts_and_resizes_a_logo_as_webp(): void
    {
        $processor = new CompanyLogoProcessor;
        $image = imagecreatetruecolor(2000, 1000);
        $color = imagecolorallocate($image, 180, 25, 40);
        imagefill($image, 0, 0, $color);
        ob_start();
        imagepng($image);
        $pngContents = ob_get_clean();
        imagedestroy($image);

        $webpContents = $processor->convertToWebp((string) $pngContents);
        $information = getimagesizefromstring($webpContents);

        $this->assertSame('image/webp', $information['mime']);
        $this->assertSame(1600, $information[0]);
        $this->assertSame(800, $information[1]);
    }

    public function test_suggests_dominant_distinct_colors_and_ignores_white_backgrounds(): void
    {
        $processor = new CompanyLogoProcessor;
        $image = imagecreatetruecolor(100, 50);
        $white = imagecolorallocate($image, 255, 255, 255);
        $primary = imagecolorallocate($image, 180, 25, 40);
        $secondary = imagecolorallocate($image, 30, 80, 170);
        imagefill($image, 0, 0, $white);
        imagefilledrectangle($image, 0, 0, 49, 49, $primary);
        imagefilledrectangle($image, 50, 0, 99, 49, $secondary);
        ob_start();
        imagepng($image);
        $pngContents = ob_get_clean();
        imagedestroy($image);

        $this->assertSame([
            'primary' => '#B41928',
            'secondary' => '#1E50AA',
        ], $processor->suggestColors((string) $pngContents));
    }

    public function test_does_not_suggest_colors_for_an_all_white_image(): void
    {
        $image = imagecreatetruecolor(40, 40);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $white);
        ob_start();
        imagepng($image);
        $pngContents = ob_get_clean();
        imagedestroy($image);

        $this->assertSame([
            'primary' => null,
            'secondary' => null,
        ], (new CompanyLogoProcessor)->suggestColors((string) $pngContents));
    }

    public function test_rejects_invalid_image_contents(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new CompanyLogoProcessor)->convertToWebp('not an image');
    }
}
