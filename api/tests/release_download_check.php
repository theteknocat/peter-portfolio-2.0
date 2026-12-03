<?php

/**
 * Self-check for app release lookups, using a seeded cache instead of GitHub.
 *
 * Run it with `ddev exec --dir /var/www/html/api php tests/release_download_check.php`.
 */

declare(strict_types=1);

use App\Services\ContentService;
use App\Services\GitHubReleaseService;

require __DIR__ . '/../vendor/autoload.php';

$root = sys_get_temp_dir() . '/release-check-' . uniqid();
mkdir("{$root}/apps", 0775, true);
mkdir("{$root}/cache", 0775, true);
file_put_contents("{$root}/apps/demo.yaml", <<<'YAML'
    repo: https://github.com/example/no-such-repo-for-check
    downloads:
      - { asset: .flatpak, url: fallback }
      - { asset: .deb, url: fallback }
      - { url: untouched }
    YAML);

$cache = "{$root}/cache/example__no-such-repo-for-check.json";
$release = ['version' => 'v2', 'assets' => ['App-v2.flatpak.sha256' => 'sum', 'App-v2.flatpak' => 'bundle']];
file_put_contents($cache, json_encode($release));

$content = new ContentService($root, new GitHubReleaseService("{$root}/cache"));
$summary = static function () use ($content): string {
    $app = $content->getItem('apps', 'demo');

    return $app['version'] . ' ' . implode(',', array_column($app['downloads'], 'url'));
};

$fresh = $summary();
// A stale cache whose lookup fails must keep serving the last known release.
touch($cache, time() - 7200);
$stale = $summary();

exec('rm -rf ' . escapeshellarg($root));

$expected = 'v2 bundle,fallback,untouched';
$ok = $fresh === $expected && $stale === $expected;
echo $ok ? "OK 2 checks\n" : "FAILED: fresh '{$fresh}', stale '{$stale}'\n";
exit($ok ? 0 : 1);
