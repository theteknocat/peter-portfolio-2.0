<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Looks up the latest release of a GitHub repository, with a file cache.
 *
 * The last known release is served until GitHub returns a new one, so an
 * outage or rate limit never blanks it. GitHub is asked at most once per
 * repository per TTL window, whether or not the request succeeds.
 */
class GitHubReleaseService
{
    /**
     * @param string $cacheDir
     *   Directory for the cache files; created on first write.
     * @param int $ttlSeconds
     *   How long to wait before asking GitHub again.
     */
    public function __construct(
        private readonly string $cacheDir,
        private readonly int $ttlSeconds = 3600,
    ) {
    }

    /**
     * Return the latest release of a repository.
     *
     * @param string $repoUrl
     *   A repository URL, e.g. https://github.com/owner/name.
     *
     * @return array{version: string, assets: array<string, string>}|null
     *   The tag name (e.g. 'v1.1.2') and the download URL of each file keyed
     *   by filename, or null if the URL isn't a GitHub repository or no
     *   release has ever been fetched.
     */
    public function latestRelease(string $repoUrl): ?array
    {
        if (preg_match('~^https://github\.com/([\w.-]+)/([\w.-]+?)/?$~', $repoUrl, $matches) !== 1) {
            return null;
        }

        $file = "{$this->cacheDir}/{$matches[1]}__{$matches[2]}.json";
        $cached = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (is_file($file) && time() - (int) filemtime($file) < $this->ttlSeconds) {
            return $cached;
        }

        $release = $this->fetch("{$matches[1]}/{$matches[2]}") ?? $cached;

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }
        // Written on failure too, which restarts the TTL and avoids retrying on every request.
        file_put_contents($file, json_encode($release, JSON_THROW_ON_ERROR), LOCK_EX);

        return $release;
    }

    /**
     * Ask the GitHub API for a repository's latest release.
     *
     * @param string $repo
     *   The repository as 'owner/name'.
     *
     * @return array{version: string, assets: array<string, string>}|null
     *   The release, or null on any failure.
     */
    private function fetch(string $repo): ?array
    {
        $ch = curl_init("https://api.github.com/repos/{$repo}/releases/latest");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['accept: application/vnd.github+json'],
            // GitHub rejects requests without a User-Agent.
            CURLOPT_USERAGENT => 'portfolio-site',
            CURLOPT_TIMEOUT => 3,
        ]);
        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if (!is_string($raw) || $status !== 200) {
            return null;
        }

        $data = json_decode($raw, true);
        $tag = $data['tag_name'] ?? null;
        if (!is_string($tag) || $tag === '') {
            return null;
        }

        return [
            'version' => $tag,
            'assets' => array_column($data['assets'] ?? [], 'browser_download_url', 'name'),
        ];
    }
}
