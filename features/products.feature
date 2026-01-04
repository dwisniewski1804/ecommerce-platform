Feature: Product Catalog Management
  As an API consumer
  I want to manage products
  So that I can maintain a product catalog

  Scenario: Create a new product
    When I create a product with title "Test Product" and price 1000
    Then the response status should be 201
    And the response should contain a product with title "Test Product" and price 1000
    And the product should have an id

  Scenario: Create product with duplicate title should fail
    Given a product with title "Unique Product" and price 1000 exists
    When I create a product with title "Unique Product" and price 2000
    Then the response status should be 409
    And the response should contain error code "DUPLICATE_TITLE"

  Scenario: List products with pagination
    Given I have created 5 products
    When I list products on page 1
    Then the response status should be 200
    And the response should contain 3 items
    And the pagination page size should be 3
    And the pagination total items should be 5

  Scenario: Update a product
    Given a product with title "Original Title" and price 1000 exists
    When I update the product with title "Updated Title" and price 1500
    Then the response status should be 200
    And the product should have title "Updated Title"
    And the product should have price 1500

  Scenario: Delete a product
    Given a product with title "To Delete" and price 1000 exists
    When I delete the product
    Then the response status should be 204
    And the product should not exist

  Scenario: Create product with invalid data
    When I create a product with title "" and price 1000
    Then the response status should be 422
    And the response should contain error code "VALIDATION_ERROR"

