<?php
declare(strict_types=1);

namespace App\Cart\Presentation;

use App\Cart\Application\Command\AddItemToCartCommand;
use App\Cart\Application\Command\CreateCartCommand;
use App\Cart\Application\Command\RemoveItemFromCartCommand;
use App\Cart\Application\Query\GetCartQuery;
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
 * Cart HTTP Adapter - Presentation Layer
 * API Version 1
 */
#[Route('/api/v1/carts', name: 'carts_')]
class CartController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
        private readonly ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(): JsonResponse
    {
        $command = new CreateCartCommand();
        $cart = $this->commandBus->dispatch($command);
        return $this->json(['cartId' => $cart->getId()], Response::HTTP_CREATED);
    }

    #[Route('/{cartId}', name: 'get', methods: ['GET'])]
    public function get(string $cartId): JsonResponse
    {
        try {
            $query = new GetCartQuery($cartId);
            $cart = $this->queryBus->dispatch($query);
            return $this->json($this->cartToArray($cart));
        } catch (\DomainException $e) {
            return $this->errorResponse('NOT_FOUND', $e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/{cartId}/items', name: 'add_item', methods: ['POST'])]
    public function addItem(string $cartId, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $constraints = new Assert\Collection([
            'productId' => [new Assert\NotBlank(), new Assert\Type('string')],
            'qty' => [new Assert\NotBlank(), new Assert\Type('integer'), new Assert\Range(min: 1, max: 10)],
        ]);

        $violations = $this->validator->validate($data, $constraints);
        if (count($violations) > 0) {
            return $this->errorResponse('VALIDATION_ERROR', 'Invalid input', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $command = new AddItemToCartCommand($cartId, $data['productId'], $data['qty']);
            $this->commandBus->dispatch($command);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\DomainException $e) {
            if (str_contains($e->getMessage(), 'not found')) {
                return $this->errorResponse('NOT_FOUND', $e->getMessage(), Response::HTTP_NOT_FOUND);
            }
            if (str_contains($e->getMessage(), 'at most 3') || str_contains($e->getMessage(), 'between 1 and 10') || str_contains($e->getMessage(), 'cannot exceed 10')) {
                return $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            return $this->errorResponse('ERROR', $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{cartId}/items/{productId}', name: 'remove_item', methods: ['DELETE'])]
    public function removeItem(string $cartId, string $productId): JsonResponse
    {
        try {
            $command = new RemoveItemFromCartCommand($cartId, $productId);
            $this->commandBus->dispatch($command);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\DomainException $e) {
            return $this->errorResponse('NOT_FOUND', $e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    private function cartToArray($cart): array
    {
        $items = [];
        foreach ($cart->getItems() as $item) {
            $items[] = [
                'productId' => $item->getProduct()->getId(),
                'title' => $item->getProduct()->getTitle(),
                'unitPrice' => $item->getProduct()->getPrice()->getCents(),
                'qty' => $item->getQuantity(),
                'lineTotal' => $item->getLineTotal()->getCents(),
            ];
        }

        return [
            'cartId' => $cart->getId(),
            'items' => $items,
            'totalPrice' => $cart->calculateTotalPrice()->getCents(),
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

