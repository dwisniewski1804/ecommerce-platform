<?php
declare(strict_types=1);

namespace App\Tests\Functional;

class CartControllerTest extends FunctionalTestCase
{
    public function testCreateCart(): void
    {
        $this->client->request('POST', '/api/v1/carts');
        
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('cartId', $response);
        $this->assertNotEmpty($response['cartId']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $response['cartId']);
    }

    public function testGetCart(): void
    {
        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Get cart
        $this->client->request('GET', "/api/v1/carts/$cartId");
        
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        $content = $this->client->getResponse()->getContent();
        $this->assertNotEmpty($content, 'Response should not be empty');
        $response = json_decode($content, true);
        $this->assertNotNull($response, 'Response should be valid JSON');
        $this->assertIsArray($response);
        $this->assertEquals($cartId, $response['cartId']);
        $this->assertArrayHasKey('items', $response);
        $this->assertArrayHasKey('totalPrice', $response);
        $this->assertIsArray($response['items']);
        $this->assertEquals(0, $response['totalPrice']);
    }

    public function testGetNonExistentCartReturns404(): void
    {
        // Use a valid UUID format for non-existent cart
        $nonExistentId = '00000000-0000-0000-0000-000000000000';
        $this->client->request('GET', "/api/v1/carts/$nonExistentId");
        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    public function testAddItemToCart(): void
    {
        // Create product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Cart Product',
            'price' => 1000,
        ]));
        $product = json_decode($this->client->getResponse()->getContent(), true);

        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Add item
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product['id'],
            'qty' => 2,
        ]));

        $this->assertEquals(204, $this->client->getResponse()->getStatusCode());

        // Verify item was added
        $this->client->request('GET', "/api/v1/carts/$cartId");
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertIsArray($response['items']);
        $this->assertCount(1, $response['items']);
        $this->assertEquals(2000, $response['totalPrice']); // 1000 * 2
        $this->assertEquals($product['id'], $response['items'][0]['productId']);
        $this->assertEquals('Cart Product', $response['items'][0]['title']);
        $this->assertEquals(1000, $response['items'][0]['unitPrice']);
        $this->assertEquals(2, $response['items'][0]['qty']);
        $this->assertEquals(2000, $response['items'][0]['lineTotal']);
    }

    public function testAddItemIncrementsQuantity(): void
    {
        // Create product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Increment Product',
            'price' => 1000,
        ]));
        $product = json_decode($this->client->getResponse()->getContent(), true);

        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Add item with qty 3
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product['id'],
            'qty' => 3,
        ]));

        // Add same item with qty 5 (should increment to 8, not overwrite)
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product['id'],
            'qty' => 5,
        ]));

        // Verify quantity is 8 (3 + 5), not 5
        $this->client->request('GET', "/api/v1/carts/$cartId");
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertCount(1, $response['items']);
        $this->assertEquals(8, $response['items'][0]['qty']);
        $this->assertEquals(8000, $response['totalPrice']); // 1000 * 8
    }

    public function testAddItemWithInvalidQuantityReturns422(): void
    {
        // Create product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Test Product',
            'price' => 1000,
        ]));
        $product = json_decode($this->client->getResponse()->getContent(), true);

        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Try qty 0
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product['id'],
            'qty' => 0,
        ]));
        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());

        // Try qty 11
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product['id'],
            'qty' => 11,
        ]));
        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());
    }

    public function testAddMoreThanThreeDistinctProductsReturns422(): void
    {
        // Create 4 products
        $productIds = [];
        for ($i = 1; $i <= 4; $i++) {
            $this->client->request('POST', '/api/v1/products', [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], json_encode([
                'title' => "Product $i",
                'price' => 1000 * $i,
            ]));
            $product = json_decode($this->client->getResponse()->getContent(), true);
            $productIds[] = $product['id'];
        }

        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Add 3 products (should succeed)
        for ($i = 0; $i < 3; $i++) {
            $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], json_encode([
                'productId' => $productIds[$i],
                'qty' => 1,
            ]));
            $this->assertEquals(204, $this->client->getResponse()->getStatusCode());
        }

        // Try to add 4th product (should fail)
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $productIds[3],
            'qty' => 1,
        ]));

        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('VALIDATION_ERROR', $response['error']['code']);
    }

    public function testAddItemWithNonExistentProductReturns404(): void
    {
        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Try to add non-existent product (use valid UUID format)
        $nonExistentProductId = '00000000-0000-0000-0000-000000000000';
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $nonExistentProductId,
            'qty' => 1,
        ]));

        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    public function testAddItemToNonExistentCartReturns404(): void
    {
        // Create product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Test Product',
            'price' => 1000,
        ]));
        $product = json_decode($this->client->getResponse()->getContent(), true);

        // Try to add to non-existent cart (use valid UUID format)
        $nonExistentCartId = '00000000-0000-0000-0000-000000000000';
        $this->client->request('POST', "/api/v1/carts/$nonExistentCartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product['id'],
            'qty' => 1,
        ]));

        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    public function testRemoveItemFromCart(): void
    {
        // Create products
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Product 1',
            'price' => 1000,
        ]));
        $product1 = json_decode($this->client->getResponse()->getContent(), true);

        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Product 2',
            'price' => 2000,
        ]));
        $product2 = json_decode($this->client->getResponse()->getContent(), true);

        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Add items
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product1['id'],
            'qty' => 2,
        ]));

        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $product2['id'],
            'qty' => 3,
        ]));

        // Verify both items exist
        $this->client->request('GET', "/api/v1/carts/$cartId");
        $content = $this->client->getResponse()->getContent();
        $this->assertNotEmpty($content);
        $response = json_decode($content, true);
        $this->assertNotNull($response);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertCount(2, $response['items']);
        $this->assertEquals(8000, $response['totalPrice']); // 1000*2 + 2000*3

        // Remove first item
        $this->client->request('DELETE', "/api/v1/carts/$cartId/items/{$product1['id']}");
        $this->assertEquals(204, $this->client->getResponse()->getStatusCode());

        // Verify only second item remains
        $this->client->request('GET', "/api/v1/carts/$cartId");
        $content = $this->client->getResponse()->getContent();
        $this->assertNotEmpty($content);
        $response = json_decode($content, true);
        $this->assertNotNull($response);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertCount(1, $response['items']);
        $this->assertEquals(6000, $response['totalPrice']); // 2000*3
        $this->assertEquals($product2['id'], $response['items'][0]['productId']);
    }

    public function testRemoveNonExistentItemReturns404(): void
    {
        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Try to remove non-existent item (use valid UUID format)
        $nonExistentProductId = '00000000-0000-0000-0000-000000000000';
        $this->client->request('DELETE', "/api/v1/carts/$cartId/items/$nonExistentProductId");
        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    public function testCartTotalPriceCalculation(): void
    {
        // Create products
        $products = [];
        for ($i = 1; $i <= 3; $i++) {
            $this->client->request('POST', '/api/v1/products', [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], json_encode([
                'title' => "Product $i",
                'price' => 1000 * $i,
            ]));
            $products[] = json_decode($this->client->getResponse()->getContent(), true);
        }

        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $cartId = $cart['cartId'];

        // Add items with different quantities
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $products[0]['id'],
            'qty' => 2,
        ]));

        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $products[1]['id'],
            'qty' => 3,
        ]));

        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $products[2]['id'],
            'qty' => 1,
        ]));

        // Verify total: 1000*2 + 2000*3 + 3000*1 = 11000
        $this->client->request('GET', "/api/v1/carts/$cartId");
        $content = $this->client->getResponse()->getContent();
        $this->assertNotEmpty($content);
        $response = json_decode($content, true);
        $this->assertNotNull($response);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('totalPrice', $response);
        $this->assertArrayHasKey('items', $response);
        $this->assertEquals(11000, $response['totalPrice']);
        $this->assertCount(3, $response['items']);

        // Verify each line total
        foreach ($response['items'] as $item) {
            $this->assertIsArray($item);
            $this->assertArrayHasKey('unitPrice', $item);
            $this->assertArrayHasKey('qty', $item);
            $this->assertArrayHasKey('lineTotal', $item);
            $expectedLineTotal = $item['unitPrice'] * $item['qty'];
            $this->assertEquals($expectedLineTotal, $item['lineTotal']);
        }
    }

    public function testAddItemWithMissingFieldsReturns422(): void
    {
        // Create cart
        $this->client->request('POST', '/api/v1/carts');
        $cart = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($cart);
        $this->assertArrayHasKey('cartId', $cart);
        $cartId = $cart['cartId'];

        // Missing productId
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'qty' => 1,
        ]));
        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());

        // Missing qty
        $nonExistentProductId = '00000000-0000-0000-0000-000000000000';
        $this->client->request('POST', "/api/v1/carts/$cartId/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $nonExistentProductId,
        ]));
        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());
    }
}

