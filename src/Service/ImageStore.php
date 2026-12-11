<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\ValidationException;
use finfo;

/**
 * Stores objective images in public/uploads/objectives under random file names.
 */
final class ImageStore
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const PUBLIC_PATH = '/uploads/objectives/';

    public function __construct(private readonly string $directory)
    {
    }

    /**
     * Validate an uploaded file and store it. Returns the new file name.
     *
     * @param array{name: string, tmp_name: string, error: int, size: int} $upload
     */
    public function storeUpload(array $upload): string
    {
        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new ValidationException('The image is too large (maximum 2 MB).');
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            throw new ValidationException('The upload failed. Please try again.');
        }
        if ($upload['size'] > self::MAX_BYTES) {
            throw new ValidationException('The image is too large (maximum 2 MB).');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $info = @getimagesize($upload['tmp_name']);
        if ($mime !== 'image/png' || $info === false || $info[2] !== IMAGETYPE_PNG) {
            throw new ValidationException('Only PNG images can be uploaded.');
        }
        if ($info[0] !== $info[1] || $info[0] < 1) {
            throw new ValidationException(sprintf('The image must be square (this one is %d×%d pixels).', $info[0], $info[1]));
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            throw new ValidationException('The upload folder could not be created.');
        }
        $fileName = bin2hex(random_bytes(12)) . '.png';
        if (!move_uploaded_file($upload['tmp_name'], $this->directory . '/' . $fileName)) {
            throw new ValidationException('The image could not be saved.');
        }
        @chmod($this->directory . '/' . $fileName, 0644);

        return $fileName;
    }

    public function delete(string $fileName): void
    {
        if (preg_match('/^[a-f0-9]{24}\.png$/D', $fileName)) {
            $path = $this->directory . '/' . $fileName;
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public static function url(?string $fileName): ?string
    {
        return $fileName === null ? null : self::PUBLIC_PATH . rawurlencode($fileName);
    }
}
