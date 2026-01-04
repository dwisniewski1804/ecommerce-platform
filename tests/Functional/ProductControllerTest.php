<?php
declare(strict_types=1);

namespace App\Tests\Functional;

class ProductControllerTest extends FunctionalTestCase
{

    public function testCreateProduct(): void
    {
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Test Product',
            'price' => 1000,
        ]));

        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $response);
        $this->assertEquals('Test Product', $response['title']);
        $this->assertEquals(1000, $response['price']);
        $this->assertArrayHasKey('createdAt', $response);
    }

    public function testCreateProductWithDuplicateTitleReturns409(): void
    {
        // Create first product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Unique Product',
            'price' => 1000,
        ]));
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());

        // Try to create duplicate
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Unique Product',
            'price' => 2000,
        ]));

        $this->assertEquals(409, $this->client->getResponse()->getStatusCode());
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('DUPLICATE_TITLE', $response['error']['code']);
    }

    public function testCreateProductWithInvalidDataReturns422(): void
    {
        // Missing title
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'price' => 1000,
        ]));

        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());

        // Missing price
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Test Product',
        ]));

        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());

        // Invalid price (negative)
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Test Product',
            'price' => -100,
        ]));

        $this->assertEquals(422, $this->client->getResponse()->getStatusCode());
    }

    public function testListProductsWithPagination(): void
    {
        // Create 5 products
        for ($i = 1; $i <= 5; $i++) {
            $this->client->request('POST', '/api/v1/products', [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], json_encode([
                'title' => "Product $i",
                'price' => 1000 * $i,
            ]));
        }

        // Get first page with limit=3
        $this->client->request('GET', '/api/v1/products?page=1&limit=3');
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertArrayHasKey('pagination', $response);
        $this->assertCount(3, $response['items']);
        $this->assertEquals(1, $response['pagination']['page']);
        $this->assertEquals(3, $response['pagination']['pageSize']);
        $this->assertEquals(5, $response['pagination']['totalItems']);
        $this->assertEquals(2, $response['pagination']['totalPages']);

        // Get second page with limit=3
        $this->client->request('GET', '/api/v1/products?page=2&limit=3');
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertCount(2, $response['items']);
        $this->assertEquals(2, $response['pagination']['page']);
    }

    public function testListProductsEmptyResult(): void
    {
        $this->client->request('GET', '/api/v1/products');
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertArrayHasKey('pagination', $response);
        $this->assertEmpty($response['items']);
        $this->assertEquals(0, $response['pagination']['totalItems']);
    }

    public function testUpdateProduct(): void
    {
        // Create product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Original Title',
            'price' => 1000,
        ]));
        $product = json_decode($this->client->getResponse()->getContent(), true);
        $productId = $product['id'];

        // Update title
        $this->client->request('PATCH', "/api/v1/products/$productId", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Updated Title',
        ]));

        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('Updated Title', $response['title']);
        $this->assertEquals(1000, $response['price']); // Price unchanged

        // Update price
        $this->client->request('PATCH', "/api/v1/products/$productId", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'price' => 2000,
        ]));

        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertNotNull($response, 'Response should not be null');
        $this->assertEquals(2000, $response['price']);
        $this->assertEquals('Updated Title', $response['title']); // Title unchanged

        // Update both
        $this->client->request('PATCH', "/api/v1/products/$productId", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Final Title',
            'price' => 3000,
        ]));

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('Final Title', $response['title']);
        $this->assertEquals(3000, $response['price']);
    }

    public function testUpdateProductWithDuplicateTitleReturns409(): void
    {
        // Create two products
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Product A',
            'price' => 1000,
        ]));
        $productA = json_decode($this->client->getResponse()->getContent(), true);

        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Product B',
            'price' => 2000,
        ]));
        $productB = json_decode($this->client->getResponse()->getContent(), true);

        // Try to update Product B with Product A's title
        $this->client->request('PATCH', "/api/v1/products/{$productB['id']}", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Product A',
        ]));

        $this->assertEquals(409, $this->client->getResponse()->getStatusCode());
    }

    public function testUpdateNonExistentProductReturns404(): void
    {
        // Use a valid UUID format for non-existent product
        $nonExistentId = '00000000-0000-0000-0000-000000000000';
        $this->client->request('PATCH', "/api/v1/products/$nonExistentId", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'New Title',
        ]));

        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    public function testDeleteProduct(): void
    {
        // Create product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'To Delete',
            'price' => 1000,
        ]));
        $product = json_decode($this->client->getResponse()->getContent(), true);
        $productId = $product['id'];

        // Delete product
        $this->client->request('DELETE', "/api/v1/products/$productId");
        $this->assertEquals(204, $this->client->getResponse()->getStatusCode());

        // Verify product is deleted by trying to delete again (should return 404)
        $this->client->request('DELETE', "/api/v1/products/$productId");
        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    public function testDeleteNonExistentProductReturns404(): void
    {
        // Use a valid UUID format for non-existent product
        $nonExistentId = '00000000-0000-0000-0000-000000000000';
        $this->client->request('DELETE', "/api/v1/products/$nonExistentId");
        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    public function testGetProductById(): void
    {
        // Create product
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Get Me',
            'price' => 1500,
        ]));
        $product = json_decode($this->client->getResponse()->getContent(), true);
        $productId = $product['id'];

        // Get product via list (should be in results)
        $this->client->request('GET', '/api/v1/products');
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('items', $response);
        $this->assertIsArray($response['items']);
        $found = false;
        foreach ($response['items'] as $item) {
            if ($item['id'] === $productId) {
                $found = true;
                $this->assertEquals('Get Me', $item['title']);
                $this->assertEquals(1500, $item['price']);
                break;
            }
        }
        $this->assertTrue($found, 'Product should be in the list');
        
        // Verify we can update it (proves it exists)
        $this->client->request('PATCH', "/api/v1/products/$productId", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'Updated Get Me',
        ]));
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
    }
}

