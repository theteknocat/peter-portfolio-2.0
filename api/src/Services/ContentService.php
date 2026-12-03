<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\Yaml\Yaml;

/**
 * Reads individual content items from the flat-file content directory.
 *
 * Content lives at {contentPath}/{type}/{slug}.yaml. An optional sibling
 * {slug}.md file, when present, is attached as a 'body' string (raw Markdown).
 * Apps also get a 'version' from their GitHub repository's latest release.
 */
class ContentService
{
    /**
     * @param string $contentPath
     *   Absolute path to the content root directory (from CONTENT_PATH env var).
     * @param GitHubReleaseService $releases
     *   Looks up the current version of an app.
     */
    public function __construct(
        private readonly string $contentPath,
        private readonly GitHubReleaseService $releases,
    ) {
    }

    /**
     * Load a content item by type and slug.
     *
     * @param string $type
     *   The content type subdirectory (e.g. 'portfolio', 'articles', 'experience').
     * @param string $slug
     *   The content item slug (filename without extension).
     *
     * @return array<string, mixed>|null
     *   The parsed content data with 'slug' injected, or null if not found.
     */
    public function getItem(string $type, string $slug): ?array
    {
        $yamlPath = "{$this->contentPath}/{$type}/{$slug}.yaml";

        if (!file_exists($yamlPath)) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $data = Yaml::parseFile($yamlPath) ?? [];
        $data['slug'] = $slug;

        $mdPath = "{$this->contentPath}/{$type}/{$slug}.md";
        if (file_exists($mdPath)) {
            $data['body'] = file_get_contents($mdPath) ?: '';
        }

        if ($type === 'apps' && isset($data['repo'])) {
            $data['version'] = $this->releases->latestVersion((string) $data['repo']);
        }

        return $data;
    }
}
