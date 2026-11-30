<?php

namespace App\Libraries;

final class ImageUpload
{
    private const MAX_BYTES = 5_242_880;

    public static function saveDataUri(string $dataUri, string $kind): ?string
    {
        if (! in_array($kind, ['employees', 'products'], true)) {
            throw new \InvalidArgumentException('Invalid image category.');
        }
        if (! preg_match('/^data:image\/(?:jpeg|png|webp);base64,([A-Za-z0-9+\/=]+)$/', $dataUri, $matches)) {
            throw new \InvalidArgumentException('Choose a valid JPEG, PNG, or WebP image.');
        }
        $binary = base64_decode($matches[1], true);
        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('The image must be 5 MB or smaller.');
        }
        $image = @getimagesizefromstring($binary);
        $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (! $image || ! isset($extensions[$image[2]])) {
            throw new \InvalidArgumentException('The uploaded file is not a supported image.');
        }

        $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $kind;
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Image storage is unavailable.');
        }
        $filename = bin2hex(random_bytes(24)) . '.' . $extensions[$image[2]];
        if (file_put_contents($directory . DIRECTORY_SEPARATOR . $filename, $binary, LOCK_EX) === false) {
            throw new \RuntimeException('The image could not be saved.');
        }

        return $kind . '/' . $filename;
    }

    public static function resolve(string $relativePath, string $kind): ?string
    {
        if (! in_array($kind, ['employees', 'products'], true)
            || ! preg_match('/^' . preg_quote($kind, '/') . '\/[a-f0-9]{48}\.(?:jpg|png|webp)$/', $relativePath)) {
            return null;
        }
        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $kind . DIRECTORY_SEPARATOR . basename($relativePath);
        return is_file($path) ? $path : null;
    }

    public static function delete(?string $relativePath, string $kind): void
    {
        if ($relativePath === null) return;
        $path = self::resolve($relativePath, $kind);
        if ($path !== null) @unlink($path);
    }
}
