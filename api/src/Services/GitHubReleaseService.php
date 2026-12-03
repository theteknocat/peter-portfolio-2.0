<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Looks up the latest release tag of a GitHub repository, with a file cache.
 *
 * The last known version is served until GitHub returns a new one, so an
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
     * Return the latest release tag for a repository.
     *
     * @param string $repoUrl
     *   A repository URL, e.g. https://github.com/owner/name.
     *
     * @return string|null
     *   The tag name (e.g. 'v1.1.2'), or null if the URL isn't a GitHub
     *   repository or no release has ever been fetched.
     */
    public function latestVersion(string $repoUrl): ?string
    {
        if (preg_match('~^https://github\.com/([\w.-]+)/([\w.-]+?)/?$~', $repoUrl, $matches) !== 1) {
            return null;
        }

        $file = "{$this->cacheDir}/{$matches[1]}__{$matches[2]}.txt";
        $cached = is_file($file) ? (string) file_get_contents($file) : '';

        if (is_file($file) && time() - (int) filemtime($file) < $this->ttlSeconds) {
            return $cached === '' ? null : $cached;
        }

        $version = $this->fetch("{$matches[1]}/{$matches[2]}") ?? $cached;

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }
        // Written on failure too, which restarts the TTL and avoids retrying on every request.
        file_put_contents($file, $version, LOCK_EX);

        return $version === '' ? null : $version;
    }

    /**
     * Ask the GitHub API for a repository's latest release tag.
     *
     * @param string $repo
     *   The repository as 'owner/name'.
     *
     * @return string|null
     *   The tag name, or null on any failure.
     */
    private function fetch(string $repo): ?string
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

        $tag = json_decode($raw, true)['tag_name'] ?? null;

        return is_string($tag) && $tag !== '' ? $tag : null;
    }
}
