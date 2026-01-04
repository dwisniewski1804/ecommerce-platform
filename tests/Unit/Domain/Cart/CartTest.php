<?php
declare(strict_types=1);

namespace App\Tests\Unit\Domain\Cart;

use App\Cart\Domain\Cart;
use App\Product\Domain\Product;
use PHPUnit\Framework\TestCase;

class CartTest extends TestCase
{
    public function testCannotAddMoreThanThreeDistinctProducts(): void
    {
        $cart = new Cart();
        $product1 = $this->createProduct('1', 'Product 1', 1000);
        $product2 = $this->createProduct('2', 'Product 2', 2000);
        $product3 = $this->createProduct('3', 'Product 3', 3000);
        $product4 = $this->createProduct('4', 'Product 4', 4000);

        $cart->addItem($product1, 1);
        $cart->addItem($product2, 1);
        $cart->addItem($product3, 1);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Cart can contain at most 3 distinct products');
        $cart->addItem($product4, 1);
    }

    public function testQuantityMustBeBetweenOneAndTen(): void
    {
        $cart = new Cart();
        $product = $this->createProduct('1', 'Product 1', 1000);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Quantity must be between 1 and 10');
        $cart->addItem($product, 11);
    }

    public function testTotalPriceCalculation(): void
    {
        $cart = new Cart();
        $product1 = $this->createProduct('1', 'Product 1', 1000);
        $product2 = $this->createProduct('2', 'Product 2', 2000);

        $cart->addItem($product1, 2); // 1000 * 2 = 2000
        $cart->addItem($product2, 3); // 2000 * 3 = 6000

        $this->assertEquals(8000, $cart->calculateTotalPrice()->getCents());
    }

    public function testAddItemIncrementsQuantityIfProductExists(): void
    {
        $cart = new Cart();
        $product = $this->createProduct('1', 'Product 1', 1000);

        $cart->addItem($product, 3);
        $this->assertEquals(3000, $cart->calculateTotalPrice()->getCents());
        $this->assertEquals(3, $cart->getItems()[0]->getQuantity());

        $cart->addItem($product, 5); // Should increment to 8 (3 + 5), not overwrite to 5
        $this->assertEquals(8000, $cart->calculateTotalPrice()->getCents());
        $this->assertEquals(8, $cart->getItems()[0]->getQuantity());
    }

    private function createProduct(string $id, string $title, int $priceCents): Product
    {
        $product = new Product($title, \App\Shared\Domain\Money::fromCents($priceCents));
        // Use reflection to set ID for testing
        $reflection = new \ReflectionClass($product);
        $property = $reflection->getProperty('id');
        $property->setAccessible(true);
        $property->setValue($product, $id);
        return $product;
    }
}

