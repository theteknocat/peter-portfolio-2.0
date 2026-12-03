<?php

declare(strict_types=1);

use App\Handlers\ClippyHandler;
use App\Handlers\ContentHandler;
use App\Handlers\ImageHandler;
use App\Handlers\PageHandler;
use App\Middleware\CorsMiddleware;
use Slim\Interfaces\RouteCollectorProxyInterface;

/** @var \Slim\App $app */

$app->add(CorsMiddleware::class);

// Outside /api because the URL mirrors where the original image is served from.
$app->get('/images/content/{type}/{slug}/{preset}/{name}.jpg', ImageHandler::class);

$app->group('/api', function (RouteCollectorProxyInterface $group): void {
    $group->get('/page/{page}', PageHandler::class);
    $group->get('/content/{type}/{slug}', ContentHandler::class);
    $group->get('/clippy/quips/{scope:.+}', ClippyHandler::class);
});
