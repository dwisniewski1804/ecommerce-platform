<?php
declare(strict_types=1);

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ProductApiTest extends WebTestCase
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
    public function testCreateProductAndUniqueTitleCheck(): void
    {
        $client = static::createClient();

        $uniqueTitle = 'Test Product ' . uniqid();

        // Create first product
        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => $uniqueTitle,
            'price' => 1000,
        ]));

        $response = $client->getResponse();
        $content = $response->getContent();
        
        if ($response->getStatusCode() !== 201) {
            echo "\nResponse status: " . $response->getStatusCode() . "\n";
            echo "Response content: " . $content . "\n";
        }

        $this->assertEquals(201, $response->getStatusCode());

        // Try to create duplicate
        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => $uniqueTitle,
            'price' => 2000,
        ]));

        $this->assertEquals(409, $client->getResponse()->getStatusCode());
    }

    public function testListProductsPaginationPageSizeThree(): void
    {
        $client = static::createClient();

        // Get initial count
        $client->request('GET', '/api/v1/products?page=1');
        $initialResponse = json_decode($client->getResponse()->getContent(), true);
        $initialCount = $initialResponse['pagination']['totalItems'] ?? 0;

        // Create 5 products with unique titles
        $uniquePrefix = 'Product ' . uniqid() . ' ';
        for ($i = 1; $i <= 5; $i++) {
            $client->request('POST', '/api/v1/products', [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], json_encode([
                'title' => $uniquePrefix . $i,
                'price' => 1000 * $i,
            ]));
            
            $response = $client->getResponse();
            if ($response->getStatusCode() !== 201) {
                echo "\nFailed to create product $i. Status: " . $response->getStatusCode() . "\n";
                echo "Content: " . $response->getContent() . "\n";
            }
            
            $this->assertEquals(201, $response->getStatusCode());
        }

        // Get first page with limit=3
        $client->request('GET', '/api/v1/products?page=1&limit=3');
        $response = json_decode($client->getResponse()->getContent(), true);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertCount(3, $response['items']);
        $this->assertEquals(3, $response['pagination']['pageSize']);
        $this->assertEquals($initialCount + 5, $response['pagination']['totalItems']);
    }
}
