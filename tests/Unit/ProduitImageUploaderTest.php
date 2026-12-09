<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\ProduitImageUploader;
use flight\net\UploadedFile;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ProduitImageUploaderTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/aesthetica-upload-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/public/uploads/produits', 0775, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->root);
    }

    public function testStoreSavesValidImageAndReturnsRelativePath(): void
    {
        $uploader = new ProduitImageUploader($this->root);
        $tmp = $this->createImageFile();

        $path = $uploader->store(new UploadedFile('photo.png', 'image/png', self::sizeOf($tmp), $tmp, UPLOAD_ERR_OK));

        $this->assertStringStartsWith('uploads/produits/', $path);
        $this->assertStringEndsWith('.png', $path);
        $this->assertFileExists($this->root . '/public/' . $path);
    }

    public function testStoreRejectsNonImageFile(): void
    {
        $uploader = new ProduitImageUploader($this->root);
        $tmp = tempnam(sys_get_temp_dir(), 'txt');
        $this->assertIsString($tmp);
        file_put_contents($tmp, 'not an image');

        $this->expectException(InvalidArgumentException::class);
        $uploader->store(new UploadedFile('notes.txt', 'text/plain', self::sizeOf($tmp), $tmp, UPLOAD_ERR_OK));
    }

    public function testStoreRejectsUploadError(): void
    {
        $uploader = new ProduitImageUploader($this->root);

        $this->expectException(InvalidArgumentException::class);
        $uploader->store(new UploadedFile('photo.png', 'image/png', 100, '/tmp/missing', UPLOAD_ERR_INI_SIZE));
    }

    public function testDeleteRemovesManagedFileOnly(): void
    {
        $uploader = new ProduitImageUploader($this->root);
        $tmp = $this->createImageFile();
        $path = $uploader->store(new UploadedFile('photo.png', 'image/png', self::sizeOf($tmp), $tmp, UPLOAD_ERR_OK));
        $fullPath = $this->root . '/public/' . $path;

        $this->assertFileExists($fullPath);

        $uploader->delete($path);
        $this->assertFileDoesNotExist($fullPath);

        $outside = $this->root . '/public/outside.txt';
        file_put_contents($outside, 'keep me');
        $uploader->delete('../../outside.txt');
        $this->assertFileExists($outside);
    }

    private function createImageFile(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        $this->assertIsString($tmp);
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true
        );
        $this->assertIsString($png);
        file_put_contents($tmp, $png);

        return $tmp;
    }

    private static function sizeOf(string $path): int
    {
        $size = filesize($path);

        if ($size === false) {
            throw new \RuntimeException('Unable to read file size.');
        }

        return $size;
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . '/' . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
