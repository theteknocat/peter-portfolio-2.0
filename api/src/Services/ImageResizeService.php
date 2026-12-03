<?php

declare(strict_types=1);

namespace App\Services;

use Intervention\Image\Alignment;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

/**
 * Creates resized JPEG copies of content images, cached as real files.
 *
 * The cache mirrors the public URL, so nginx serves a copy directly once it
 * exists and PHP only runs the first time. Nothing here checks whether an
 * original has changed; the deploy clears the whole cache instead.
 */
class ImageResizeService
{
    private const TYPES = ['apps', 'portfolio'];

    private const PRESETS = ['card', 'slide-sm', 'slide'];

    private const SOURCE_EXTENSIONS = ['png', 'jpg', 'jpeg'];

    /**
     * @param string $sourceDir
     *   Directory holding the originals, as {type}/{slug}/{file}.
     * @param string $cacheDir
     *   Directory the resized copies are written under, mirroring the URL.
     */
    public function __construct(
        private readonly string $sourceDir,
        private readonly string $cacheDir,
    ) {
    }

    /**
     * Return the cached copy of an image at a preset size, creating it if new.
     *
     * Every argument comes from the request URL, so each one is validated.
     *
     * @param string $type
     *   Content type folder, 'apps' or 'portfolio'.
     * @param string $slug
     *   Content item slug.
     * @param string $preset
     *   One of 'card', 'slide-sm' or 'slide'.
     * @param string $name
     *   The original's filename without its extension.
     *
     * @return string|null
     *   Path to the cached JPEG, or null if the request names no valid image.
     *
     * @throws \RuntimeException
     *   If the cache cannot be written.
     */
    public function resize(string $type, string $slug, string $preset, string $name): ?string
    {
        if (
            !in_array($type, self::TYPES, true)
            || !in_array($preset, self::PRESETS, true)
            || preg_match('/^[a-z0-9-]+$/i', $slug) !== 1
            || preg_match('~^(?!\.)[^/\\\\\x00]+$~', $name) !== 1
        ) {
            return null;
        }

        $source = $this->findSource("{$this->sourceDir}/{$type}/{$slug}/{$name}");
        if ($source === null) {
            return null;
        }

        $target = "{$this->cacheDir}/images/content/{$type}/{$slug}/{$preset}/{$name}.jpg";
        if (!is_file($target)) {
            $image = $this->apply($preset, ImageManager::usingDriver(Driver::class)->decodePath($source));
            $this->write($target, $image->encode(new JpegEncoder(quality: 85, progressive: true))->toString());
        }

        return $target;
    }

    /**
     * Find the original for a path given without its extension.
     *
     * @param string $stem
     *   Absolute path minus the extension.
     *
     * @return string|null
     *   The first matching file, or null if there is none.
     */
    private function findSource(string $stem): ?string
    {
        foreach (self::SOURCE_EXTENSIONS as $extension) {
            if (is_file("{$stem}.{$extension}")) {
                return "{$stem}.{$extension}";
            }
        }

        return null;
    }

    /**
     * Resize or crop an image for a preset. Images are never enlarged.
     *
     * @param string $preset
     *   A validated preset name.
     * @param ImageInterface $image
     *   The decoded original.
     *
     * @return ImageInterface
     *   The resized image.
     */
    private function apply(string $preset, ImageInterface $image): ImageInterface
    {
        return match ($preset) {
            // Cards are cropped to 16:10 from the top, matching AppCard.vue.
            'card' => $image->coverDown(800, 500, Alignment::TOP),
            'slide-sm' => $image->scaleDown(width: 800),
            default => $image->scaleDown(width: 1400),
        };
    }

    /**
     * Write a file so that a half-written copy is never served.
     *
     * @param string $target
     *   Final path of the file.
     * @param string $contents
     *   The bytes to write.
     *
     * @throws \RuntimeException
     *   If the directory or file cannot be written.
     */
    private function write(string $target, string $contents): void
    {
        $dir = dirname($target);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException("Cannot create image cache directory '{$dir}'.");
        }

        $temp = $target . '.' . uniqid('', true) . '.tmp';
        if (file_put_contents($temp, $contents) === false || !rename($temp, $target)) {
            throw new \RuntimeException("Cannot write cached image '{$target}'.");
        }
    }
}
