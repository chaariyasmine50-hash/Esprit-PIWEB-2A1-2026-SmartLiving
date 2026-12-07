<?php
declare(strict_types=1);

namespace Core;

use RuntimeException;

final class ImageUpload
{
    private const MAX_SIZE = 5242880;

    public static function store(?array $file): ?string
    {
        if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException(I18n::text('The image upload failed. Please try again.'));
        }
        if (!isset($file['tmp_name'], $file['size']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException(I18n::text('The uploaded image is invalid.'));
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > self::MAX_SIZE) {
            throw new RuntimeException(I18n::text('Images must be no larger than 5 MB.'));
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $formats = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $image = @getimagesize($file['tmp_name']);
        if (!isset($formats[$mime]) || $image === false || $image['mime'] !== $mime) {
            throw new RuntimeException(I18n::text('Only valid JPG, PNG, and WEBP images are allowed.'));
        }
        if ($image[0] > 20000 || $image[1] > 20000 || $image[0] * $image[1] > 40000000) {
            throw new RuntimeException(I18n::text('The image dimensions are too large.'));
        }

        $directory = dirname(__DIR__) . '/public/uploads';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException(I18n::text('The image upload directory could not be created.'));
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $formats[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            throw new RuntimeException(I18n::text('The uploaded image could not be saved.'));
        }
        return 'uploads/' . $filename;
    }

    public static function discard(?string $relativePath): void
    {
        if ($relativePath === null || !preg_match('/^uploads\/[a-f0-9]{32}\.(jpg|png|webp)$/', $relativePath)) {
            return;
        }
        $path = dirname(__DIR__) . '/public/' . $relativePath;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
