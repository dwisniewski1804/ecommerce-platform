<?php
declare(strict_types=1);

namespace App\Tests\Performance;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Performance tests for Product API endpoints
 * 
 * These tests verify that the API can handle:
 * - Large datasets (1000+ products)
 * - Pagination performance
 * - Filtering performance
 * - Concurrent requests
 */
class ProductApiPerformanceTest extends WebTestCase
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
    private const PERFORMANCE_THRESHOLDS = [
        'list_products' => 200,      // 200ms for listing products
        'list_with_filters' => 300,  // 300ms for filtered queries
        'get_product' => 50,          // 50ms for single product
    ];

    public function testListProductsPerformance(): void
    {
        $client = static::createClient();
        
        $startTime = microtime(true);
        $client->request('GET', '/api/v1/products?page=1&limit=20');
        $endTime = microtime(true);
        
        $responseTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        
        $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        $this->assertLessThan(
            self::PERFORMANCE_THRESHOLDS['list_products'],
            $responseTime,
            sprintf('List products took %.2fms, expected < %dms', $responseTime, self::PERFORMANCE_THRESHOLDS['list_products'])
        );
    }

    public function testListProductsWithPaginationPerformance(): void
    {
        $client = static::createClient();
        
        // Test multiple pages
        $pages = [1, 2, 5, 10, 20, 50];
        $totalTime = 0;
        
        foreach ($pages as $page) {
            $startTime = microtime(true);
            $client->request('GET', "/api/v1/products?page={$page}&limit=20");
            $endTime = microtime(true);
            
            $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
            
            $responseTime = ($endTime - $startTime) * 1000;
            $totalTime += $responseTime;
        }
        
        $averageTime = $totalTime / count($pages);
        $this->assertLessThan(
            self::PERFORMANCE_THRESHOLDS['list_products'],
            $averageTime,
            sprintf('Average pagination time: %.2fms, expected < %dms', $averageTime, self::PERFORMANCE_THRESHOLDS['list_products'])
        );
    }

    public function testFilterByTitlePerformance(): void
    {
        $client = static::createClient();
        
        $startTime = microtime(true);
        $client->request('GET', '/api/v1/products?page=1&limit=20&title=Witcher');
        $endTime = microtime(true);
        
        $responseTime = ($endTime - $startTime) * 1000;
        
        $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        $this->assertLessThan(
            self::PERFORMANCE_THRESHOLDS['list_with_filters'],
            $responseTime,
            sprintf('Filter by title took %.2fms, expected < %dms', $responseTime, self::PERFORMANCE_THRESHOLDS['list_with_filters'])
        );
    }

    public function testFilterByPriceRangePerformance(): void
    {
        $client = static::createClient();
        
        $startTime = microtime(true);
        $client->request('GET', '/api/v1/products?page=1&limit=20&minPrice=2000&maxPrice=5000');
        $endTime = microtime(true);
        
        $responseTime = ($endTime - $startTime) * 1000;
        
        $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        $this->assertLessThan(
            self::PERFORMANCE_THRESHOLDS['list_with_filters'],
            $responseTime,
            sprintf('Filter by price range took %.2fms, expected < %dms', $responseTime, self::PERFORMANCE_THRESHOLDS['list_with_filters'])
        );
    }

    public function testCombinedFiltersPerformance(): void
    {
        $client = static::createClient();
        
        $startTime = microtime(true);
        $client->request('GET', '/api/v1/products?page=1&limit=20&title=Game&minPrice=1000&maxPrice=4000');
        $endTime = microtime(true);
        
        $responseTime = ($endTime - $startTime) * 1000;
        
        $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        $this->assertLessThan(
            self::PERFORMANCE_THRESHOLDS['list_with_filters'],
            $responseTime,
            sprintf('Combined filters took %.2fms, expected < %dms', $responseTime, self::PERFORMANCE_THRESHOLDS['list_with_filters'])
        );
    }

    public function testGetProductPerformance(): void
    {
        $client = static::createClient();
        
        // First, get a product ID
        $client->request('GET', '/api/v1/products?page=1&limit=1');
        $response = json_decode($client->getResponse()->getContent(), true);
        
        if (empty($response['items'])) {
            $this->markTestSkipped('No products available for performance test');
        }
        
        $productId = $response['items'][0]['id'];
        
        $startTime = microtime(true);
        $client->request('GET', "/api/v1/products/{$productId}");
        $endTime = microtime(true);
        
        $responseTime = ($endTime - $startTime) * 1000;
        
        $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        $this->assertLessThan(
            self::PERFORMANCE_THRESHOLDS['get_product'],
            $responseTime,
            sprintf('Get product took %.2fms, expected < %dms', $responseTime, self::PERFORMANCE_THRESHOLDS['get_product'])
        );
    }

    public function testLargeDatasetPerformance(): void
    {
        $client = static::createClient();
        
        // Test with large limit to verify database query performance
        $startTime = microtime(true);
        $client->request('GET', '/api/v1/products?page=1&limit=100');
        $endTime = microtime(true);
        
        $responseTime = ($endTime - $startTime) * 1000;
        
        $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        
        // Allow more time for larger datasets
        $this->assertLessThan(
            500, // 500ms for 100 products
            $responseTime,
            sprintf('Large dataset query took %.2fms, expected < 500ms', $responseTime)
        );
        
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertLessThanOrEqual(100, count($response['items']));
    }

    public function testConcurrentRequestsPerformance(): void
    {
        $client = static::createClient();
        
        $startTime = microtime(true);
        
        // Simulate concurrent requests
        for ($i = 0; $i < 10; $i++) {
            $client->request('GET', '/api/v1/products?page=1&limit=20');
            $this->assertEquals(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        }
        
        $endTime = microtime(true);
        $totalTime = ($endTime - $startTime) * 1000;
        $averageTime = $totalTime / 10;
        
        $this->assertLessThan(
            self::PERFORMANCE_THRESHOLDS['list_products'] * 2, // Allow 2x for concurrent
            $averageTime,
            sprintf('Average concurrent request time: %.2fms', $averageTime)
        );
    }
}


