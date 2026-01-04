<?php
declare(strict_types=1);

namespace App\DataFixtures;

use App\Product\Domain\Product;
use App\Product\Infrastructure\Persistence\Doctrine\ProductEntity;
use App\Shared\Domain\Money;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Sample products for development
        $products = [
            ['title' => 'The Witcher 3: Wild Hunt', 'price' => 2999], // $29.99
            ['title' => 'Cyberpunk 2077', 'price' => 3999], // $39.99
            ['title' => 'GOG Galaxy 2.0', 'price' => 0], // Free
            ['title' => 'Baldur\'s Gate 3', 'price' => 5999], // $59.99
            ['title' => 'Divinity: Original Sin 2', 'price' => 4499], // $44.99
            ['title' => 'Frostpunk', 'price' => 2999], // $29.99
            ['title' => 'This War of Mine', 'price' => 1999], // $19.99
            ['title' => 'Thronebreaker: The Witcher Tales', 'price' => 1999], // $19.99
            ['title' => 'Torchlight II', 'price' => 1999], // $19.99
            ['title' => 'Pillars of Eternity', 'price' => 2999], // $29.99
        ];

        foreach ($products as $productData) {
            // Create domain product using domain logic
            $price = Money::fromCents($productData['price']);
            $domainProduct = new Product($productData['title'], $price);
            
            // Convert to entity and persist using the fixture's ObjectManager
            // This ensures the entity is managed within the fixture transaction
            $entity = ProductEntity::fromDomain($domainProduct);
            $manager->persist($entity);
        }

        // Flush all entities at once
        $manager->flush();
    }
}
