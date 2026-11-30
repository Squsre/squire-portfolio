<?php
declare(strict_types=1);

namespace App\Core;

use GdImage;
use RuntimeException;

/**
 * Validated upload pipeline: sniff -> bound -> downscale -> WebP.
 *
 * The extension of the uploaded file is never trusted; the real MIME type is
 * taken from finfo and the image is re-encoded, which also strips embedded
 * payloads and EXIF metadata.
 */
final class ImageProcessor
{
    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    public const MAX_BYTES = 8 * 1024 * 1024;   // 8 MB
    public const MAX_WIDTH = 1600;              // px, no upscaling
    public const QUALITY   = 82;                // WebP quality
    public const MAX_PIXELS = 40_000_000;       // decompression-bomb guard

    private string $basePath;

    public function __construct(
        ?string $uploadsDirectory = null,
        private int $maxBytes = self::MAX_BYTES,
        private int $maxWidth = self::MAX_WIDTH,
        private int $quality = self::QUALITY,
    ) {
        $this->basePath = rtrim($uploadsDirectory ?? UPLOADS_PATH, '/\\');
    }

    /**
     * Convert a $_FILES entry.
     *
     * @param array{tmp_name?: string, error?: int, size?: int, name?: string} $file
     * @return array{path: string, absolute_path: string, width: int, height: int, bytes: int, source_mime: string}
     */
    public function processUpload(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed with error code ' . (int) $error . '.');
        }

        $tmp = $file['tmp_name'] ?? '';

        if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Uploaded file is not a valid HTTP upload.');
        }

        if (isset($file['size']) && (int) $file['size'] > $this->maxBytes) {
            throw new RuntimeException('File exceeds the ' . $this->maxBytes . ' byte limit.');
        }

        return $this->processFile($tmp, false);
    }

    /**
     * Convert an image already present on disk (CLI importers, tests).
     *
     * @return array{path: string, absolute_path: string, width: int, height: int, bytes: int, source_mime: string}
     */
    public function processFile(string $sourcePath, bool $checkSize = true): array
    {
        if (!is_file($sourcePath) || !is_readable($sourcePath)) {
            throw new RuntimeException('Source image is not readable.');
        }

        $size = filesize($sourcePath);
        if ($checkSize && $size !== false && $size > $this->maxBytes) {
            throw new RuntimeException('File exceeds the ' . $this->maxBytes . ' byte limit.');
        }

        $mime = $this->detectMime($sourcePath);

        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            throw new RuntimeException('Unsupported image type: ' . $mime);
        }

        $info = @getimagesize($sourcePath);
        if ($info === false) {
            throw new RuntimeException('File is not a decodable image.');
        }

        [$sourceWidth, $sourceHeight] = $info;

        if ($sourceWidth < 1 || $sourceHeight < 1) {
            throw new RuntimeException('Image has invalid dimensions.');
        }

        if ($sourceWidth * $sourceHeight > self::MAX_PIXELS) {
            throw new RuntimeException('Image is too large in pixel count.');
        }

        $image = $this->decode($sourcePath, $mime);

        try {
            [$width, $height] = $this->targetSize($sourceWidth, $sourceHeight);
            $canvas = $this->resize($image, $width, $height);

            try {
                $relative  = $this->relativePath();
                $absolute  = $this->basePath . '/' . $relative;
                $directory = dirname($absolute);

                if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                    throw new RuntimeException('Cannot create upload directory.');
                }

                if (!imagewebp($canvas, $absolute, $this->quality)) {
                    throw new RuntimeException('WebP encoding failed.');
                }

                chmod($absolute, 0644);

                $bytes = filesize($absolute);

                return [
                    'path'          => 'uploads/' . $relative,
                    'absolute_path' => $absolute,
                    'width'         => $width,
                    'height'        => $height,
                    'bytes'         => $bytes === false ? 0 : $bytes,
                    'source_mime'   => $mime,
                ];
            } finally {
                unset($canvas);
            }
        } finally {
            unset($image);
        }
    }

    private function detectMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            throw new RuntimeException('finfo extension is unavailable.');
        }

        try {
            $mime = finfo_file($finfo, $path);
        } finally {
            finfo_close($finfo);
        }

        return is_string($mime) ? strtolower($mime) : 'application/octet-stream';
    }

    private function decode(string $path, string $mime): GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default      => false,
        };

        if (!$image instanceof GdImage) {
            throw new RuntimeException('Image could not be decoded.');
        }

        return $image;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function targetSize(int $width, int $height): array
    {
        if ($width <= $this->maxWidth) {
            return [$width, $height];
        }

        $ratio = $this->maxWidth / $width;

        return [$this->maxWidth, max(1, (int) round($height * $ratio))];
    }

    private function resize(GdImage $source, int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);

        if (!$canvas instanceof GdImage) {
            throw new RuntimeException('Cannot allocate image canvas.');
        }

        // Keep transparency when the source has an alpha channel.
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

        if ($transparent !== false) {
            imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $canvas;
    }

    /**
     * uploads/Y/m/<32 random hex>.webp — unguessable and date-bucketed.
     */
    private function relativePath(): string
    {
        return sprintf(
            '%s/%s/%s.webp',
            date('Y'),
            date('m'),
            bin2hex(random_bytes(16))
        );
    }
}