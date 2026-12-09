<?php

declare(strict_types=1);

namespace App\Utils;

use flight\net\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

/**
 * Stores product images under public/uploads/produits and returns the path
 * relative to the public web root (for example "uploads/produits/abcd.jpg").
 */
class ProduitImageUploader
{
    private const RELATIVE_DIR = 'uploads/produits';
    private const MAX_SIZE = 2097152; // 2 MB

    private string $uploadDir;

    public function __construct(?string $projectRoot = null)
    {
        $root = $projectRoot ?? dirname(__DIR__, 2);
        $this->uploadDir = rtrim($root, '/\\') . '/public/' . self::RELATIVE_DIR;
    }

    /**
     * @throws InvalidArgumentException when the upload is missing or invalid
     * @throws RuntimeException when the file cannot be written
     */
    public function store(UploadedFile $file): string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Le téléversement de l’image a échoué.');
        }

        if ($file->getSize() <= 0 || $file->getSize() > self::MAX_SIZE) {
            throw new InvalidArgumentException('L’image doit peser 2 Mo maximum.');
        }

        $tmpName = $file->getTempName();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!is_string($mime) || !isset($extensions[$mime])) {
            throw new InvalidArgumentException('Format d’image non supporté (JPEG, PNG ou WebP).');
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            throw new RuntimeException('Impossible de créer le dossier des images.');
        }

        $filename = bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
        $target = $this->uploadDir . '/' . $filename;

        $moved = is_uploaded_file($tmpName)
            ? move_uploaded_file($tmpName, $target)
            : rename($tmpName, $target);

        if ($moved === false) {
            throw new RuntimeException('Impossible d’enregistrer l’image.');
        }

        return self::RELATIVE_DIR . '/' . $filename;
    }

    /**
     * Remove a previously stored image. Paths outside the upload directory are
     * ignored so a tampered database value cannot delete arbitrary files.
     */
    public function delete(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        if (strpos($relativePath, self::RELATIVE_DIR . '/') !== 0) {
            return;
        }

        $filename = basename($relativePath);
        if ($filename === '' || $filename === '.' || $filename === '..') {
            return;
        }

        $path = $this->uploadDir . '/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
