<?php

/**
 * Self-check for ImageResizeService: preset sizes and rejected requests.
 *
 * Run it with `ddev exec --dir /var/www/html/api php tests/image_resize_check.php`.
 */

declare(strict_types=1);

use App\Services\ImageResizeService;

require __DIR__ . '/../vendor/autoload.php';

$root = sys_get_temp_dir() . '/image-check-' . uniqid();
mkdir("{$root}/src/apps/demo", 0775, true);
imagepng(imagecreatetruecolor(2000, 1600), "{$root}/src/apps/demo/Big shot 1.2.png");
imagepng(imagecreatetruecolor(400, 300), "{$root}/src/apps/demo/small.png");
$service = new ImageResizeService("{$root}/src", "{$root}/cache");

$size = static function (string $preset, string $name) use ($service): string {
    $path = $service->resize('apps', 'demo', $preset, $name);
    $info = getimagesize((string) $path);

    return "{$info[0]}x{$info[1]} {$info['mime']}";
};

$checks = [
    [$size('card', 'Big shot 1.2'), '800x500 image/jpeg'],
    [$size('slide-sm', 'Big shot 1.2'), '800x640 image/jpeg'],
    [$size('slide', 'Big shot 1.2'), '1400x1120 image/jpeg'],
    [$size('slide', 'small'), '400x300 image/jpeg'],
    [$service->resize('apps', 'demo', 'huge', 'small'), null],
    [$service->resize('other', 'demo', 'card', 'small'), null],
    [$service->resize('apps', '..', 'card', 'small'), null],
    [$service->resize('apps', 'demo', 'card', '../demo/small'), null],
    [$service->resize('apps', 'demo', 'card', 'missing'), null],
];

$failed = 0;
foreach ($checks as $i => [$actual, $expected]) {
    if ($actual === $expected) {
        continue;
    }

    $failed++;
    echo "check {$i}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
}

exec('rm -rf ' . escapeshellarg($root));
echo $failed === 0 ? 'OK ' . count($checks) . " checks\n" : "{$failed} failed\n";
exit($failed === 0 ? 0 : 1);
