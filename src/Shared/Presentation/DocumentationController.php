<?php
declare(strict_types=1);

namespace App\Shared\Presentation;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Yaml\Yaml;

#[Route('/api-docs', name: 'api_docs_')]
class DocumentationController extends AbstractController
{
    #[Route('', name: 'swagger_ui', methods: ['GET'])]
    public function swaggerUi(): Response
    {
        $swaggerUiHtml = <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GOG Shopping API - Swagger UI</title>
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/swagger-ui-dist@5.9.0/swagger-ui.css" />
    <style>
        html {
            box-sizing: border-box;
            overflow: -moz-scrollbars-vertical;
            overflow-y: scroll;
        }
        *, *:before, *:after {
            box-sizing: inherit;
        }
        body {
            margin:0;
            background: #fafafa;
        }
    </style>
</head>
<body>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5.9.0/swagger-ui-bundle.js"></script>
    <script src="https://unpkg.com/swagger-ui-dist@5.9.0/swagger-ui-standalone-preset.js"></script>
    <script>
        window.onload = function() {
            window.ui = SwaggerUIBundle({
                url: "/api-docs/openapi.yaml",
                dom_id: '#swagger-ui',
                deepLinking: true,
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                plugins: [
                    SwaggerUIBundle.plugins.DownloadUrl
                ],
                layout: "StandaloneLayout"
            });
        };
    </script>
</body>
</html>
HTML;

        return new Response($swaggerUiHtml, Response::HTTP_OK, ['Content-Type' => 'text/html']);
    }

    #[Route('/openapi.yaml', name: 'openapi_spec', methods: ['GET'])]
    public function openApiSpec(): Response
    {
        $openApiPath = $this->getParameter('kernel.project_dir') . '/openapi.yaml';
        
        if (!file_exists($openApiPath)) {
            return new JsonResponse(['error' => 'OpenAPI specification not found'], Response::HTTP_NOT_FOUND);
        }

        $content = file_get_contents($openApiPath);
        
        return new Response($content, Response::HTTP_OK, [
            'Content-Type' => 'application/x-yaml',
        ]);
    }

    #[Route('/openapi.json', name: 'openapi_json', methods: ['GET'])]
    public function openApiJson(): JsonResponse
    {
        $openApiPath = $this->getParameter('kernel.project_dir') . '/openapi.yaml';
        
        if (!file_exists($openApiPath)) {
            return new JsonResponse(['error' => 'OpenAPI specification not found'], Response::HTTP_NOT_FOUND);
        }

        $yamlContent = file_get_contents($openApiPath);
        
        // Parse YAML using Symfony's YAML component
        try {
            $yaml = Yaml::parse($yamlContent);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Failed to parse OpenAPI specification: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse($yaml);
    }
}

