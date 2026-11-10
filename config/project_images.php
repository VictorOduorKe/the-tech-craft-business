<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Project Image Upload & Processing Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for project image uploads, validation limits,
    | responsive variant generation, and storage disk selection.
    |
    */

    // Storage disk to use (defined in config/filesystems.php)
    'disk' => env('PROJECT_IMAGES_DISK', 'public'),

    // Root directory inside the storage disk
    'base_directory' => 'projects',

    // Maximum upload size in kilobytes (10 MB = 10,240 KB)
    'max_upload_size_kb' => env('PROJECT_IMAGES_MAX_SIZE_KB', 10240),

    // Maximum number of images allowed per project
    'max_images_per_project' => env('PROJECT_IMAGES_MAX_PER_PROJECT', 20),

    // Allowed MIME types
    'allowed_mimes' => [
        'image/jpeg',
        'image/png',
        'image/webp',
    ],

    // Allowed file extensions
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],

    // WebP compression quality (0-100)
    'webp_quality' => env('PROJECT_IMAGES_WEBP_QUALITY', 82),

    // Preferred driver: 'auto', 'gd', 'imagick', 'cli'
    'driver' => env('PROJECT_IMAGES_DRIVER', 'auto'),

    // Full path to ImageMagick binary if using CLI driver ('magick' or 'convert')
    'magick_binary' => env('PROJECT_IMAGES_MAGICK_BINARY', '/usr/bin/magick'),

    /*
    |--------------------------------------------------------------------------
    | Responsive Variants Configuration
    |--------------------------------------------------------------------------
    |
    | Each variant specifies the maximum width in pixels and the subdirectory.
    | Aspect ratio is strictly preserved without distortion or upscaling.
    |
    */
    'variants' => [
        'thumbnail' => [
            'max_width' => 400,
            'directory' => 'thumbnails',
            'description' => 'Admin previews and small mobile screens',
        ],
        'medium' => [
            'max_width' => 800,
            'directory' => 'medium',
            'description' => 'Project cards and tablet views',
        ],
        'large' => [
            'max_width' => 1440,
            'directory' => 'large',
            'description' => 'Project detail hero and desktop views',
        ],
        'high_resolution' => [
            'max_width' => 1920,
            'directory' => 'high-resolution',
            'description' => 'High-DPI / 4K monitors and full-screen gallery',
        ],
    ],
];
