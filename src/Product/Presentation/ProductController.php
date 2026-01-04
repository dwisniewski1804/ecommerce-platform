<?php
declare(strict_types=1);

namespace App\Product\Presentation;

use App\Product\Application\Command\CreateProductCommand;
use App\Product\Application\Command\DeleteProductCommand;
use App\Product\Application\Command\UpdateProductCommand;
use App\Product\Application\Query\GetPaginatedProductsQuery;
use App\Product\Application\Query\GetProductQuery;
use App\Shared\Application\CommandBusInterface;
use App\Shared\Application\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Product HTTP Adapter - Presentation Layer
 * API Version 1
 */
#[Route('/api/v1/products', name: 'products_')]
class ProductController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
        private readonly ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(100, (int) $request->query->get('limit', 20))); // Max 100 items per request
        
        // Extract filters
        $filters = [];
        if ($request->query->has('title') && $request->query->get('title')) {
            $filters['title'] = (string) $request->query->get('title');
        }
        if ($request->query->has('minPrice')) {
            $minPrice = (int) $request->query->get('minPrice');
            if ($minPrice > 0) {
                $filters['minPrice'] = $minPrice;
            }
        }
        if ($request->query->has('maxPrice')) {
            $maxPrice = (int) $request->query->get('maxPrice');
            if ($maxPrice > 0) {
                $filters['maxPrice'] = $maxPrice;
            }
        }
        
        $query = new GetPaginatedProductsQuery($page, $limit, $filters);
        $result = $this->queryBus->dispatch($query);

        $totalPages = (int) ceil($result['total'] / $limit);

        return $this->json([
            'items' => array_map(fn($product) => $this->productToArray($product), $result['items']),
            'pagination' => [
                'page' => $page,
                'pageSize' => $limit,
                'totalItems' => $result['total'],
                'totalPages' => $totalPages,
                'hasMore' => $page < $totalPages,
            ],
        ]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $constraints = new Assert\Collection([
            'title' => [new Assert\NotBlank(), new Assert\Type('string')],
            'price' => [new Assert\NotBlank(), new Assert\Type('integer'), new Assert\Positive()],
        ]);

        $violations = $this->validator->validate($data, $constraints);
        if (count($violations) > 0) {
            return $this->errorResponse('VALIDATION_ERROR', 'Invalid input', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $command = new CreateProductCommand($data['title'], $data['price']);
            $product = $this->commandBus->dispatch($command);
            return $this->json($this->productToArray($product), Response::HTTP_CREATED);
        } catch (\DomainException $e) {
            if (str_contains($e->getMessage(), 'already exists')) {
                return $this->errorResponse('DUPLICATE_TITLE', $e->getMessage(), Response::HTTP_CONFLICT);
            }
            return $this->errorResponse('ERROR', $e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
            // Handle database-level unique constraint violation
            if (str_contains($e->getMessage(), 'title') || str_contains($e->getMessage(), 'duplicate')) {
                return $this->errorResponse('DUPLICATE_TITLE', 'Product with this title already exists', Response::HTTP_CONFLICT);
            }
            return $this->errorResponse('ERROR', $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $constraints = new Assert\Collection([
            'title' => [new Assert\Optional([new Assert\Type('string'), new Assert\NotBlank()])],
            'price' => [new Assert\Optional([new Assert\Type('integer'), new Assert\Positive()])],
        ], allowExtraFields: true);

        $violations = $this->validator->validate($data, $constraints);
        if (count($violations) > 0) {
            return $this->errorResponse('VALIDATION_ERROR', 'Invalid input', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $command = new UpdateProductCommand(
                $id,
                $data['title'] ?? null,
                $data['price'] ?? null
            );
            $product = $this->commandBus->dispatch($command);
            return $this->json($this->productToArray($product));
        } catch (\DomainException $e) {
            if (str_contains($e->getMessage(), 'not found')) {
                return $this->errorResponse('NOT_FOUND', $e->getMessage(), Response::HTTP_NOT_FOUND);
            }
            if (str_contains($e->getMessage(), 'already exists')) {
                return $this->errorResponse('DUPLICATE_TITLE', $e->getMessage(), Response::HTTP_CONFLICT);
            }
            return $this->errorResponse('ERROR', $e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
            // Handle database-level unique constraint violation
            if (str_contains($e->getMessage(), 'title') || str_contains($e->getMessage(), 'duplicate')) {
                return $this->errorResponse('DUPLICATE_TITLE', 'Product with this title already exists', Response::HTTP_CONFLICT);
            }
            return $this->errorResponse('ERROR', $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        try {
            $command = new DeleteProductCommand($id);
            $this->commandBus->dispatch($command);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\DomainException $e) {
            return $this->errorResponse('NOT_FOUND', $e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(string $id): JsonResponse
    {
        try {
            $query = new GetProductQuery($id);
            $product = $this->queryBus->dispatch($query);
            return $this->json($this->productToArray($product));
        } catch (\DomainException $e) {
            return $this->errorResponse('NOT_FOUND', $e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    private function productToArray($product): array
    {
        return [
            'id' => $product->getId(),
            'title' => $product->getTitle(),
            'price' => $product->getPrice()->getCents(),
            'createdAt' => $product->getCreatedAt()->format('c'),
            'updatedAt' => $product->getUpdatedAt()?->format('c'),
        ];
    }

    private function errorResponse(string $code, string $message, int $statusCode): JsonResponse
    {
        return $this->json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $statusCode);
    }
}

