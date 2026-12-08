<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OpenApiController extends AbstractController
{
    #[Route('/openapi.json', name: 'app_openapi', methods: ['GET'])]
    public function __invoke(
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
    ): JsonResponse {
        $path = $projectDir.'/openapi.json';
        if (!is_readable($path)) {
            return $this->json(
                ['error' => 'OpenAPI specification not found.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return $this->json(
                ['error' => 'Unable to read OpenAPI specification.'],
                Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        }

        /** @var array<string, mixed> $spec */
        $spec = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        return $this->json($spec);
    }
}