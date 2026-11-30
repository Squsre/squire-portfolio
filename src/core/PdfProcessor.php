<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * PDF resume pipeline: real MIME sniffing, %PDF- signature check, size cap and
 * an unguessable filename inside uploads/resume/ (never executed as PHP).
 */
final class PdfProcessor
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    public const SIGNATURE = '%PDF-';

    public function __construct(
        private string $basePath = UPLOADS_PATH,
        private int $maxBytes = self::MAX_BYTES,
    ) {
        $this->basePath = rtrim($this->basePath, '/\\');
    }

    /**
     * @param array{tmp_name?: string, error?: int, size?: int, name?: string} $file
     * @return array{path: string, absolute_path: string, bytes: int}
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

        $size = filesize($tmp);

        if ($size === false || $size === 0) {
            throw new RuntimeException('Uploaded file is empty.');
        }

        if ($size > $this->maxBytes) {
            throw new RuntimeException('Resume exceeds the ' . round($this->maxBytes / 1048576, 1) . ' MB limit.');
        }

        $mime = $this->detectMime($tmp);

        if ($mime !== 'application/pdf') {
            throw new RuntimeException('Only PDF files are accepted (detected: ' . $mime . ').');
        }

        $handle = fopen($tmp, 'rb');
        $header = $handle !== false ? (string) fread($handle, strlen(self::SIGNATURE)) : '';
        $handle !== false && fclose($handle);

        if ($header !== self::SIGNATURE) {
            throw new RuntimeException('File is not a valid PDF document.');
        }

        $directory = $this->basePath . '/resume';

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create the resume directory.');
        }

        $relative = 'uploads/resume/' . bin2hex(random_bytes(16)) . '.pdf';
        $absolute = $this->basePath . '/resume/' . basename($relative);

        if (!move_uploaded_file($tmp, $absolute)) {
            throw new RuntimeException('Could not store the uploaded resume.');
        }

        chmod($absolute, 0644);

        return ['path' => $relative, 'absolute_path' => $absolute, 'bytes' => (int) $size];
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
}