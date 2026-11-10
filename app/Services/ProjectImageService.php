<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Process;

class ProjectImageService
{
    protected string $disk;
    protected string $baseDir;
    protected int $maxSizeKb;
    protected int $webpQuality;
    protected array $variants;
    protected string $magickBinary;

    public function __construct(array $options = [])
    {
        $hasConfig = function_exists('config') && app()->bound('config');

        $this->disk = $options['disk'] ?? ($hasConfig ? config('project_images.disk', 'public') : 'public');
        $this->baseDir = $options['base_directory'] ?? ($hasConfig ? config('project_images.base_directory', 'projects') : 'projects');
        $this->maxSizeKb = $options['max_upload_size_kb'] ?? ($hasConfig ? config('project_images.max_upload_size_kb', 10240) : 10240);
        $this->webpQuality = $options['webp_quality'] ?? ($hasConfig ? config('project_images.webp_quality', 82) : 82);
        $this->variants = $options['variants'] ?? ($hasConfig ? config('project_images.variants', [
            'thumbnail' => ['max_width' => 400, 'directory' => 'thumbnails'],
            'medium' => ['max_width' => 800, 'directory' => 'medium'],
            'large' => ['max_width' => 1440, 'directory' => 'large'],
            'high_resolution' => ['max_width' => 1920, 'directory' => 'high-resolution'],
        ]) : [
            'thumbnail' => ['max_width' => 400, 'directory' => 'thumbnails'],
            'medium' => ['max_width' => 800, 'directory' => 'medium'],
            'large' => ['max_width' => 1440, 'directory' => 'large'],
            'high_resolution' => ['max_width' => 1920, 'directory' => 'high-resolution'],
        ]);
        $this->magickBinary = $options['magick_binary'] ?? ($hasConfig ? config('project_images.magick_binary', '/usr/bin/magick') : '/usr/bin/magick');
    }

    /**
     * Validate an uploaded image file thoroughly.
     *
     * @throws InvalidArgumentException
     */
    public function validateImageFile(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw new InvalidArgumentException("Uploaded file is corrupted or failed to upload: {$file->getErrorMessage()}");
        }

        // Check file size (in KB)
        $fileSizeKb = (int) ceil($file->getSize() / 1024);
        if ($fileSizeKb > $this->maxSizeKb) {
            $maxMb = round($this->maxSizeKb / 1024, 1);
            throw new InvalidArgumentException("Image exceeds the maximum allowed size of {$maxMb} MB.");
        }

        // Check file extension
        $hasConfig = function_exists('config') && app()->bound('config');
        $allowedExtensions = $hasConfig ? config('project_images.allowed_extensions', ['jpg', 'jpeg', 'png', 'webp']) : ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException("Unsupported image format. Allowed formats: " . implode(', ', $allowedExtensions));
        }

        // Validate actual MIME content (not just extension)
        $allowedMimes = $hasConfig ? config('project_images.allowed_mimes', ['image/jpeg', 'image/png', 'image/webp']) : ['image/jpeg', 'image/png', 'image/webp'];
        $realMime = $file->getMimeType();
        if (!in_array($realMime, $allowedMimes, true)) {
            throw new InvalidArgumentException("Invalid image content. Expected JPEG, PNG, or WebP; detected: {$realMime}");
        }

        // Validate actual image dimensions / integrity using getimagesize
        $imageInfo = @getimagesize($file->getRealPath());
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            throw new InvalidArgumentException("The uploaded file is not a valid or readable image.");
        }
    }

    /**
     * Process and store a project image, generating all optimized variants.
     */
    public function processAndStore(UploadedFile $file, Project $project, array $attributes = []): ProjectImage
    {
        $this->validateImageFile($file);

        $storage = Storage::disk($this->disk);
        $projectDir = "{$this->baseDir}/project-{$project->id}";
        $randomName = Str::random(32);
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        // 1. Store the original upload securely in original/
        $originalFilename = "orig_{$randomName}.{$extension}";
        $originalRelPath = "{$projectDir}/original/{$originalFilename}";
        $storage->putFileAs("{$projectDir}/original", $file, $originalFilename);

        $fullOriginalPath = $storage->path($originalRelPath);

        // 2. Generate optimized WebP variants
        $createdPaths = [$originalRelPath];
        $variantPaths = [];

        try {
            foreach ($this->variants as $variantKey => $config) {
                $variantDir = $config['directory'];
                $maxWidth = $config['max_width'];
                $variantFilename = "{$randomName}.webp";
                $variantRelPath = "{$projectDir}/{$variantDir}/{$variantFilename}";

                // Ensure target directory exists
                $storage->makeDirectory("{$projectDir}/{$variantDir}");
                $destFullPath = $storage->path($variantRelPath);

                $this->optimizeAndResize($fullOriginalPath, $destFullPath, $maxWidth, $this->webpQuality);

                $variantPaths[$variantKey] = $variantRelPath;
                $createdPaths[] = $variantRelPath;
            }

            // 3. Database persistence inside transaction
            return DB::transaction(function () use ($project, $originalRelPath, $variantPaths, $attributes) {
                $hasExisting = $project->images()->exists();
                $isFeatured = $attributes['is_featured'] ?? false;

                // If project has no images yet, this first image automatically becomes featured
                if (!$hasExisting) {
                    $isFeatured = true;
                }

                // If this image is featured, un-feature any previous featured images
                if ($isFeatured) {
                    $project->images()->where('is_featured', true)->update(['is_featured' => false]);
                }

                // Compute next sort_order if not provided
                $sortOrder = $attributes['sort_order'] ?? null;
                if ($sortOrder === null) {
                    $maxOrder = $project->images()->max('sort_order') ?? -1;
                    $sortOrder = $maxOrder + 1;
                }

                return $project->images()->create([
                    'original_path' => $originalRelPath,
                    'thumbnail_path' => $variantPaths['thumbnail'],
                    'medium_path' => $variantPaths['medium'],
                    'large_path' => $variantPaths['large'],
                    'high_resolution_path' => $variantPaths['high_resolution'],
                    'alt_text' => $attributes['alt_text'] ?? null,
                    'sort_order' => $sortOrder,
                    'is_featured' => $isFeatured,
                ]);
            });
        } catch (\Throwable $e) {
            // Clean up any files written to disk upon failure
            foreach ($createdPaths as $path) {
                if ($storage->exists($path)) {
                    $storage->delete($path);
                }
            }
            Log::error("Failed to process and store project image", [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);
            throw new RuntimeException("Image processing failed: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Replace an existing ProjectImage with a new uploaded file.
     */
    public function replaceImage(ProjectImage $image, UploadedFile $newFile, ?string $altText = null): ProjectImage
    {
        $this->validateImageFile($newFile);

        $storage = Storage::disk($this->disk);
        $project = $image->project;
        $projectDir = "{$this->baseDir}/project-{$project->id}";
        $randomName = Str::random(32);
        $extension = strtolower($newFile->getClientOriginalExtension());
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        // 1. Process new files first before touching old files
        $newOriginalFilename = "orig_{$randomName}.{$extension}";
        $newOriginalRelPath = "{$projectDir}/original/{$newOriginalFilename}";
        $storage->putFileAs("{$projectDir}/original", $newFile, $newOriginalFilename);

        $fullOriginalPath = $storage->path($newOriginalRelPath);
        $newVariantPaths = [];
        $createdPaths = [$newOriginalRelPath];

        try {
            foreach ($this->variants as $variantKey => $config) {
                $variantDir = $config['directory'];
                $maxWidth = $config['max_width'];
                $variantFilename = "{$randomName}.webp";
                $variantRelPath = "{$projectDir}/{$variantDir}/{$variantFilename}";

                $storage->makeDirectory("{$projectDir}/{$variantDir}");
                $destFullPath = $storage->path($variantRelPath);

                $this->optimizeAndResize($fullOriginalPath, $destFullPath, $maxWidth, $this->webpQuality);

                $newVariantPaths[$variantKey] = $variantRelPath;
                $createdPaths[] = $variantRelPath;
            }

            // Save old paths for cleanup
            $oldPaths = [
                $image->original_path,
                $image->thumbnail_path,
                $image->medium_path,
                $image->large_path,
                $image->high_resolution_path,
            ];

            // 2. Update database record
            DB::transaction(function () use ($image, $newOriginalRelPath, $newVariantPaths, $altText) {
                $image->update([
                    'original_path' => $newOriginalRelPath,
                    'thumbnail_path' => $newVariantPaths['thumbnail'],
                    'medium_path' => $newVariantPaths['medium'],
                    'large_path' => $newVariantPaths['large'],
                    'high_resolution_path' => $newVariantPaths['high_resolution'],
                    'alt_text' => $altText !== null ? $altText : $image->alt_text,
                ]);
            });

            // 3. Delete obsolete old files after successful update
            foreach ($oldPaths as $oldPath) {
                if ($oldPath && $storage->exists($oldPath)) {
                    $storage->delete($oldPath);
                }
            }

            return $image->fresh();
        } catch (\Throwable $e) {
            // Remove newly created files on failure
            foreach ($createdPaths as $path) {
                if ($storage->exists($path)) {
                    $storage->delete($path);
                }
            }
            Log::error("Failed to replace project image {$image->id}", [
                'error' => $e->getMessage(),
            ]);
            throw new RuntimeException("Image replacement failed: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Delete an individual ProjectImage and maintain valid featured status.
     */
    public function deleteImage(ProjectImage $image): bool
    {
        $project = $image->project;
        $wasFeatured = $image->is_featured;

        return DB::transaction(function () use ($image, $project, $wasFeatured) {
            // Delete image model (this triggers booted() deleting event to remove files)
            $deleted = $image->delete();

            // If the deleted image was featured, promote the next image in sort order
            if ($wasFeatured && $project) {
                $nextImage = $project->images()->orderBy('sort_order')->orderBy('id')->first();
                if ($nextImage) {
                    $nextImage->update(['is_featured' => true]);
                }
            }

            return (bool) $deleted;
        });
    }

    /**
     * Reorder images within a project gallery.
     */
    public function reorderImages(Project $project, array $orderedIds): void
    {
        DB::transaction(function () use ($project, $orderedIds) {
            foreach ($orderedIds as $index => $id) {
                $project->images()->where('id', $id)->update(['sort_order' => $index]);
            }
        });
    }

    /**
     * Set a specific image as the featured image for a project.
     */
    public function setFeaturedImage(Project $project, ProjectImage $image): void
    {
        if ($image->project_id !== $project->id) {
            throw new InvalidArgumentException("Image does not belong to the specified project.");
        }

        DB::transaction(function () use ($project, $image) {
            $project->images()->where('is_featured', true)->update(['is_featured' => false]);
            $image->update(['is_featured' => true]);
        });
    }

    /**
     * Delete all images and directory for a project.
     */
    public function deleteProjectImages(Project $project): void
    {
        $storage = Storage::disk($this->disk);
        $projectDir = "{$this->baseDir}/project-{$project->id}";

        foreach ($project->images as $image) {
            $image->deleteFiles();
            $image->delete();
        }

        if ($storage->exists($projectDir)) {
            $storage->deleteDirectory($projectDir);
        }
    }

    /**
     * Core optimization & proportional resizing engine.
     * Uses ImageMagick CLI, PHP GD, or PHP Imagick based on environment.
     */
    public function optimizeAndResize(string $sourcePath, string $destPath, int $maxWidth, int $quality = 82): void
    {
        $driver = $this->resolveDriver();

        switch ($driver) {
            case 'cli':
                $this->resizeWithCli($sourcePath, $destPath, $maxWidth, $quality);
                break;
            case 'gd':
                $this->resizeWithGd($sourcePath, $destPath, $maxWidth, $quality);
                break;
            case 'imagick':
                $this->resizeWithImagick($sourcePath, $destPath, $maxWidth, $quality);
                break;
            default:
                throw new RuntimeException("No suitable image processing driver found on this system.");
        }
    }

    /**
     * Detect the best available image processing driver.
     */
    public function resolveDriver(): string
    {
        $hasConfig = function_exists('config') && app()->bound('config');
        $configured = $hasConfig ? config('project_images.driver', 'auto') : 'auto';
        if ($configured !== 'auto') {
            return $configured;
        }

        // 1. Check PHP Imagick extension
        if (extension_loaded('imagick') && class_exists(\Imagick::class)) {
            return 'imagick';
        }

        // 2. Check PHP GD extension with WebP support
        if (extension_loaded('gd') && function_exists('imagewebp')) {
            return 'gd';
        }

        // 3. Check ImageMagick CLI binary
        if (is_executable($this->magickBinary) || is_executable('/usr/bin/convert')) {
            return 'cli';
        }

        // 4. Fallback if GD is present even without webp
        if (extension_loaded('gd')) {
            return 'gd';
        }

        throw new RuntimeException("No supported image processing library detected (PHP GD, Imagick, or ImageMagick CLI required).");
    }

    /**
     * Resize using ImageMagick CLI (magick or convert).
     * Automatically corrects orientation, strips EXIF metadata, resizes without upscaling,
     * and encodes to optimized WebP.
     */
    protected function resizeWithCli(string $sourcePath, string $destPath, int $maxWidth, int $quality): void
    {
        $binary = is_executable($this->magickBinary) ? $this->magickBinary : '/usr/bin/convert';

        // The '>' geometry flag tells ImageMagick to only shrink the image if width/height exceeds maximum.
        // -auto-orient reads EXIF and corrects rotation.
        // -strip strips all EXIF profile, comment, and metadata.
        $process = new Process([
            $binary,
            $sourcePath,
            '-auto-orient',
            '-strip',
            '-resize',
            "{$maxWidth}x{$maxWidth}>",
            '-quality',
            (string) $quality,
            $destPath,
        ]);

        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException("ImageMagick CLI execution failed: " . $process->getErrorOutput());
        }

        if (!file_exists($destPath) || filesize($destPath) === 0) {
            throw new RuntimeException("ImageMagick failed to generate destination file: {$destPath}");
        }
    }

    /**
     * Resize using PHP GD library.
     */
    protected function resizeWithGd(string $sourcePath, string $destPath, int $maxWidth, int $quality): void
    {
        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) {
            throw new RuntimeException("Unable to read image dimensions from: {$sourcePath}");
        }

        [$origWidth, $origHeight, $imageType] = $imageInfo;

        // Load image according to format
        $source = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if (!$source) {
            throw new RuntimeException("GD failed to load source image: {$sourcePath}");
        }

        // Correct EXIF orientation for JPEG
        if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            if (!empty($exif['Orientation'])) {
                $source = match ($exif['Orientation']) {
                    3 => imagerotate($source, 180, 0),
                    6 => imagerotate($source, -90, 0),
                    8 => imagerotate($source, 90, 0),
                    default => $source,
                };
                $origWidth = imagesx($source);
                $origHeight = imagesy($source);
            }
        }

        // Proportional resize without distortion or upscaling
        if ($origWidth > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = (int) round($origHeight * ($maxWidth / $origWidth));
        } else {
            $newWidth = $origWidth;
            $newHeight = $origHeight;
        }

        $canvas = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve alpha transparency for PNG / WebP
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $newWidth, $newHeight, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

        // Export as WebP (or JPEG if imagewebp not available)
        $saved = false;
        if (function_exists('imagewebp')) {
            $saved = imagewebp($canvas, $destPath, $quality);
        } else {
            $saved = imagejpeg($canvas, $destPath, $quality);
        }

        imagedestroy($source);
        imagedestroy($canvas);

        if (!$saved || !file_exists($destPath) || filesize($destPath) === 0) {
            throw new RuntimeException("GD failed to save optimized variant to: {$destPath}");
        }
    }

    /**
     * Resize using PHP Imagick extension.
     */
    protected function resizeWithImagick(string $sourcePath, string $destPath, int $maxWidth, int $quality): void
    {
        $imagick = new \Imagick($sourcePath);

        // Auto orient
        if (method_exists($imagick, 'autoOrient')) {
            $imagick->autoOrient();
        }

        // Strip metadata
        $imagick->stripImage();

        $origWidth = $imagick->getImageWidth();
        $origHeight = $imagick->getImageHeight();

        // Avoid upscaling
        if ($origWidth > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = 0; // maintain aspect ratio
            $imagick->resizeImage($newWidth, $newHeight, \Imagick::FILTER_LANCZOS, 1);
        }

        $imagick->setImageFormat('webp');
        $imagick->setImageCompressionQuality($quality);

        $saved = $imagick->writeImage($destPath);
        $imagick->clear();
        $imagick->destroy();

        if (!$saved || !file_exists($destPath) || filesize($destPath) === 0) {
            throw new RuntimeException("Imagick failed to write image to: {$destPath}");
        }
    }
}
