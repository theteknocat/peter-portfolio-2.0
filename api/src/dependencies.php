<?php

declare(strict_types=1);

use App\Services\ClippyService;
use App\Services\ContentService;
use App\Services\GitHubReleaseService;
use App\Services\ImageResizeService;
use App\Services\ManifestService;
use App\Services\PageLayoutService;
use Psr\Container\ContainerInterface;

$contentPath = __DIR__ . '/../../content';

return [
    ContentService::class => static function () use ($contentPath): ContentService {
        return new ContentService($contentPath, new GitHubReleaseService(__DIR__ . '/../var/cache/github'));
    },

    ClippyService::class => static function (ContainerInterface $c): ClippyService {
        return new ClippyService(
            cacheDir: __DIR__ . '/../var/cache/clippy',
            apiKey: $_ENV['ANTHROPIC_API_KEY'] ?? '',
            model: $_ENV['CLIPPY_MODEL'] ?? 'claude-haiku-4-5',
            ttlSeconds: (int) ($_ENV['CLIPPY_CACHE_TTL'] ?? 604800),
            contentService: $c->get(ContentService::class),
        );
    },

    ImageResizeService::class => static function (): ImageResizeService {
        $root = __DIR__ . '/../..';
        // The server only has the deployed copy in dist/; a checkout has public/.
        $deployed = "{$root}/dist/images/content";

        return new ImageResizeService(
            sourceDir: is_dir($deployed) ? $deployed : "{$root}/frontend/public/images/content",
            cacheDir: __DIR__ . '/../var/cache',
        );
    },

    ManifestService::class => static function () use ($contentPath): ManifestService {
        return new ManifestService($contentPath);
    },

    PageLayoutService::class => static function (): PageLayoutService {
        return new PageLayoutService(__DIR__ . '/../layouts');
    },
];
