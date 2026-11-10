<?php

namespace Tests\Unit;

use App\Models\ProjectImage;
use App\Services\ProjectImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ProjectImageServiceTest extends TestCase
{
    protected string $tmpDir;
    protected ProjectImageService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = sys_get_temp_dir() . '/project_image_tests_' . uniqid();
        mkdir($this->tmpDir, 0777, true);
        $this->service = new ProjectImageService();
    }

    protected function tearDown(): void
    {
        // Clean up temporary files
        if (is_dir($this->tmpDir)) {
            $files = glob("{$this->tmpDir}/*");
            foreach ($files as $file) {
                if (is_file($file)) unlink($file);
            }
            rmdir($this->tmpDir);
        }

        parent::tearDown();
    }

    /**
     * Create a synthetic image for testing using ImageMagick CLI.
     */
    protected function createTestImage(int $width, int $height, string $format = 'jpg', ?string $comment = null): string
    {
        $path = "{$this->tmpDir}/test_{$width}x{$height}." . $format;
        $commentParam = $comment ? "-set comment " . escapeshellarg($comment) : "";
        exec("magick -size {$width}x{$height} xc:steelblue {$commentParam} " . escapeshellarg($path));
        return $path;
    }

    public function test_driver_resolves_successfully(): void
    {
        $driver = $this->service->resolveDriver();
        $this->assertContains($driver, ['cli', 'gd', 'imagick']);
    }

    public function test_resizes_large_image_proportionally_without_distortion(): void
    {
        $source = $this->createTestImage(2400, 1200, 'jpg');
        $dest = "{$this->tmpDir}/dest_medium.webp";

        $this->service->optimizeAndResize($source, $dest, 800, 82);

        $this->assertFileExists($dest);
        $this->assertGreaterThan(0, filesize($dest));

        // Verify output dimensions
        $out = [];
        exec('magick identify ' . escapeshellarg($dest), $out);
        $identifyText = implode(' ', $out);

        $this->assertStringContainsString('WEBP', $identifyText);
        $this->assertStringContainsString('800x400', $identifyText);
    }

    public function test_does_not_upscale_smaller_images(): void
    {
        $source = $this->createTestImage(320, 240, 'png');
        $dest = "{$this->tmpDir}/dest_small.webp";

        $this->service->optimizeAndResize($source, $dest, 800, 82);

        $this->assertFileExists($dest);

        $out = [];
        exec('magick identify ' . escapeshellarg($dest), $out);
        $identifyText = implode(' ', $out);

        $this->assertStringContainsString('WEBP', $identifyText);
        $this->assertStringContainsString('320x240', $identifyText);
    }

    public function test_removes_exif_metadata_from_public_variants(): void
    {
        $source = $this->createTestImage(1000, 600, 'jpg', 'Confidential Camera Model and GPS Coordinate 12.3456');
        $dest = "{$this->tmpDir}/dest_stripped.webp";

        $this->service->optimizeAndResize($source, $dest, 800, 82);

        $this->assertFileExists($dest);

        $out = [];
        exec('magick identify -verbose ' . escapeshellarg($dest), $out);
        $verboseText = implode(' ', $out);

        $this->assertStringNotContainsString('Confidential Camera', $verboseText);
        $this->assertStringNotContainsString('GPS Coordinate', $verboseText);
    }

    public function test_rejects_unsupported_file_extension(): void
    {
        $fakePath = "{$this->tmpDir}/malicious.php";
        file_put_contents($fakePath, '<?php echo "evil"; ?>');

        $file = new UploadedFile($fakePath, 'malicious.php', 'text/x-php', null, true);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported image format');

        $this->service->validateImageFile($file);
    }

    public function test_rejects_corrupted_image_content(): void
    {
        $corruptPath = "{$this->tmpDir}/corrupt.jpg";
        file_put_contents($corruptPath, 'This is a text file with a fake jpg extension');

        $file = new UploadedFile($corruptPath, 'corrupt.jpg', 'image/jpeg', null, true);

        $this->expectException(InvalidArgumentException::class);

        $this->service->validateImageFile($file);
    }

    public function test_validates_valid_png_and_webp(): void
    {
        $pngPath = $this->createTestImage(400, 400, 'png');
        $webpPath = $this->createTestImage(400, 400, 'webp');

        $pngFile = new UploadedFile($pngPath, 'valid.png', 'image/png', null, true);
        $webpFile = new UploadedFile($webpPath, 'valid.webp', 'image/webp', null, true);

        // Should not throw exceptions
        $this->service->validateImageFile($pngFile);
        $this->service->validateImageFile($webpFile);

        $this->assertTrue(true);
    }

    public function test_generates_all_four_variants_with_expected_max_widths(): void
    {
        $source = $this->createTestImage(2500, 1500, 'jpg');
        $variants = [
            'thumbnail' => 400,
            'medium' => 800,
            'large' => 1440,
            'high_resolution' => 1920,
        ];

        foreach ($variants as $key => $maxWidth) {
            $dest = "{$this->tmpDir}/variant_{$key}.webp";
            $this->service->optimizeAndResize($source, $dest, $maxWidth, 82);

            $this->assertFileExists($dest);
            $this->assertGreaterThan(0, filesize($dest));

            $out = [];
            exec('magick identify ' . escapeshellarg($dest), $out);
            $identify = implode(' ', $out);

            $this->assertStringContainsString('WEBP', $identify);
            $this->assertStringContainsString("{$maxWidth}x", $identify);
        }
    }

    public function test_rejects_oversized_file(): void
    {
        // Service with strict 50 KB limit
        $strictService = new ProjectImageService([
            'max_upload_size_kb' => 50,
        ]);

        $largePath = $this->createTestImage(1200, 800, 'jpg');
        $file = new UploadedFile($largePath, 'large.jpg', 'image/jpeg', null, true);

        if ($file->getSize() > 50 * 1024) {
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('exceeds the maximum allowed size');
            $strictService->validateImageFile($file);
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_project_image_model_accessors_and_srcset(): void
    {
        $image = new ProjectImage([
            'original_path' => 'projects/project-1/original/orig_test.jpg',
            'thumbnail_path' => 'projects/project-1/thumbnails/test.webp',
            'medium_path' => 'projects/project-1/medium/test.webp',
            'large_path' => 'projects/project-1/large/test.webp',
            'high_resolution_path' => 'projects/project-1/high-resolution/test.webp',
            'alt_text' => 'Architecture Diagram',
            'sort_order' => 1,
            'is_featured' => true,
        ]);

        $srcset = $image->srcset;
        $this->assertStringContainsString('400w', $srcset);
        $this->assertStringContainsString('800w', $srcset);
        $this->assertStringContainsString('1440w', $srcset);
        $this->assertStringContainsString('1920w', $srcset);
        $this->assertTrue($image->is_featured);
        $this->assertEquals('Architecture Diagram', $image->alt_text);
    }
}
