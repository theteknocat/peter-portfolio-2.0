<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\Yaml\Yaml;

/**
 * Reads individual content items from the flat-file content directory.
 *
 * Content lives at {contentPath}/{type}/{slug}.yaml. An optional sibling
 * {slug}.md file, when present, is attached as a 'body' string (raw Markdown).
 * Apps also get a 'version' from their GitHub repository's latest release, and
 * a download with an 'asset' suffix is pointed at that release's matching file.
 */
class ContentService
{
    /**
     * @param string $contentPath
     *   Absolute path to the content root directory (from CONTENT_PATH env var).
     * @param GitHubReleaseService $releases
     *   Looks up the current release of an app.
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
            $data = $this->withLatestRelease($data);
        }

        return $data;
    }

    /**
     * Add an app's current version and resolve its release file downloads.
     *
     * A download such as `{asset: .flatpak, url: ...}` covers filenames that
     * change every release. Its 'url' stays as the fallback when the release
     * is unknown or has no file ending that way.
     *
     * @param array<string, mixed> $data
     *   The parsed app, including its 'repo' URL.
     *
     * @return array<string, mixed>
     *   The app with 'version' set and matching download URLs replaced.
     */
    private function withLatestRelease(array $data): array
    {
        $release = $this->releases->latestRelease((string) $data['repo']);
        $data['version'] = $release['version'] ?? null;

        foreach ($data['downloads'] ?? [] as $i => $download) {
            foreach ($release['assets'] ?? [] as $name => $url) {
                if (!isset($download['asset']) || !str_ends_with((string) $name, (string) $download['asset'])) {
                    continue;
                }

                $data['downloads'][$i]['url'] = $url;
            }
        }

        return $data;
    }
}
