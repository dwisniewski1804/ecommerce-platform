<?php
declare(strict_types=1);

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CartApiTest extends WebTestCase
{
    protected static function getKernelClass(): string
    {
        return \App\Kernel::class;
    }

    protected function setUp(): void
    {
        // Ensure test environment is set
        $_SERVER['APP_ENV'] = 'test';
        $_ENV['APP_ENV'] = 'test';
        parent::setUp();
    }
    public function testCreateCart(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/v1/carts');
        $response = json_decode($client->getResponse()->getContent(), true);

        $this->assertEquals(201, $client->getResponse()->getStatusCode());
        $this->assertArrayHasKey('cartId', $response);
    }

    public function testAddThreeProductsOkFourthReturns422(): void
    {
        $client = static::createClient();

        // Create products with unique titles
        $uniquePrefix = 'Product ' . uniqid() . ' ';
        $productIds = [];
        for ($i = 1; $i <= 4; $i++) {
            $client->request('POST', '/api/v1/products', [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], json_encode([
                'title' => $uniquePrefix . $i,
                'price' => 1000 * $i,
            ]));
            $this->assertEquals(201, $client->getResponse()->getStatusCode());
            $response = json_decode($client->getResponse()->getContent(), true);
            $this->assertArrayHasKey('id', $response);
            $productIds[] = $response['id'];
        }

        // Create cart
        $client->request('POST', '/api/v1/carts');
        $response = json_decode($client->getResponse()->getContent(), true);
        $cartId = $response['cartId'];

        // Add 3 products (should succeed)
        for ($i = 0; $i < 3; $i++) {
            $client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], json_encode([
                'productId' => $productIds[$i],
                'qty' => 1,
            ]));
            $this->assertEquals(204, $client->getResponse()->getStatusCode());
        }

        // Try to add 4th product (should fail)
        $client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $productIds[3],
            'qty' => 1,
        ]));
        $this->assertEquals(422, $client->getResponse()->getStatusCode());
    }

    public function testInvalidQuantityReturns422(): void
    {
        $client = static::createClient();

        // Create product with unique title
        $uniqueTitle = 'Test Product ' . uniqid();
        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => $uniqueTitle,
            'price' => 1000,
        ]));
        $this->assertEquals(201, $client->getResponse()->getStatusCode());
        $product = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $product);

        // Create cart
        $client->request('POST', '/api/v1/carts');
        $cart = json_decode($client->getResponse()->getContent(), true);

        // Try to add with invalid quantity
        $client->request('POST', "/api/v1/carts/{$cart['cartId']}/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product['id'],
            'qty' => 11,
        ]));
        $this->assertEquals(422, $client->getResponse()->getStatusCode());
    }

    public function testGetCartReturnsCorrectTotals(): void
    {
        $client = static::createClient();

        // Create products with unique titles
        $uniquePrefix = 'Product ' . uniqid() . ' ';
        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['title' => $uniquePrefix . '1', 'price' => 1000]));
        $this->assertEquals(201, $client->getResponse()->getStatusCode());
        $product1 = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $product1);

        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['title' => $uniquePrefix . '2', 'price' => 2000]));
        $this->assertEquals(201, $client->getResponse()->getStatusCode());
        $product2 = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $product2);

        // Create cart
        $client->request('POST', '/api/v1/carts');
        $cart = json_decode($client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Add items
        $client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['productId' => $product1['id'], 'qty' => 2]));

        $client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['productId' => $product2['id'], 'qty' => 3]));

        // Get cart
        $client->request('GET', "/api/v1/carts/$cartId");
        $response = json_decode($client->getResponse()->getContent(), true);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(8000, $response['totalPrice']); // 1000*2 + 2000*3 = 8000
        $this->assertCount(2, $response['items']);
    }

    public function testDeleteItemRemovesIt(): void
    {
        $client = static::createClient();

        // Create product with unique title
        $uniqueTitle = 'Test Product ' . uniqid();
        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['title' => $uniqueTitle, 'price' => 1000]));
        $this->assertEquals(201, $client->getResponse()->getStatusCode());
        $product = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $product);

        // Create cart
        $client->request('POST', '/api/v1/carts');
        $cart = json_decode($client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Add item
        $client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['productId' => $product['id'], 'qty' => 1]));

        // Verify item exists
        $client->request('GET', "/api/v1/carts/$cartId");
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertIsArray($response['items']);
        $this->assertCount(1, $response['items']);

        // Delete item
        $client->request('DELETE', "/api/v1/carts/$cartId/items/{$product['id']}");
        $this->assertEquals(204, $client->getResponse()->getStatusCode());

        // Verify item removed
        $client->request('GET', "/api/v1/carts/$cartId");
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(0, $response['items']);
    }
}

