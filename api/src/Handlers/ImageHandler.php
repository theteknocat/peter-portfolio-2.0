<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Services\ImageResizeService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * Handles GET /images/content/{type}/{slug}/{preset}/{name}.jpg.
 *
 * Only reached when nginx finds no cached copy of the resized image.
 */
class ImageHandler
{
    /**
     * @param ImageResizeService $images
     *   Creates and caches the resized copy.
     */
    public function __construct(private readonly ImageResizeService $images)
    {
    }

    /**
     * Invoke the handler.
     *
     * @param ServerRequestInterface $request
     *   The incoming request.
     * @param ResponseInterface $response
     *   The outgoing response.
     * @param array<string, string> $args
     *   Route arguments: 'type', 'slug', 'preset' and 'name'.
     *
     * @return ResponseInterface
     *   The resized JPEG.
     *
     * @throws HttpNotFoundException
     *   When there is no original for the requested image.
     */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args,
    ): ResponseInterface {
        $path = $this->images->resize($args['type'], $args['slug'], $args['preset'], $args['name']);
        if ($path === null) {
            throw new HttpNotFoundException($request, 'Image not found.');
        }

        $response->getBody()->write((string) file_get_contents($path));

        // Matches the lifetime nginx sets on the cached copy.
        return $response
            ->withHeader('Content-Type', 'image/jpeg')
            ->withHeader('Cache-Control', 'public, max-age=604800');
    }
}
