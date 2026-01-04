<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20240101000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create products, carts, and cart_items tables';
    }

    public function up(Schema $schema): void
    {
        // Products table (PostgreSQL compatible)
        $this->addSql('CREATE TABLE products (
            id VARCHAR(36) NOT NULL PRIMARY KEY,
            title VARCHAR(255) NOT NULL UNIQUE,
            price_cents INTEGER NOT NULL,
            created_at TIMESTAMP NOT NULL,
            updated_at TIMESTAMP
        )');

        // Carts table
        $this->addSql('CREATE TABLE carts (
            id VARCHAR(36) NOT NULL PRIMARY KEY,
            created_at TIMESTAMP NOT NULL
        )');

        // Cart items table (PostgreSQL compatible)
        $this->addSql('CREATE TABLE cart_items (
            id SERIAL PRIMARY KEY,
            cart_id VARCHAR(36) NOT NULL,
            product_id VARCHAR(36) NOT NULL,
            qty INTEGER NOT NULL,
            FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            UNIQUE(cart_id, product_id)
        )');

        $this->addSql('CREATE INDEX idx_cart_items_cart_id ON cart_items(cart_id)');
        $this->addSql('CREATE INDEX idx_cart_items_product_id ON cart_items(product_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE cart_items');
        $this->addSql('DROP TABLE carts');
        $this->addSql('DROP TABLE products');
    }
}

