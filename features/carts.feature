Feature: Shopping Cart Management
  As an API consumer
  I want to manage shopping carts
  So that I can handle customer orders

  Scenario: Create a new cart
    When I create a cart
    Then the response status should be 201
    And the response should contain a cart ID

  Scenario: Add item to cart
    Given a product with title "Test Product" and price 1000 exists
    And a cart exists
    When I add product to cart with quantity 2
    Then the response status should be 204
    And the cart should contain 1 item
    And the cart total price should be 2000

  Scenario: Add item overwrites existing quantity
    Given a product with title "Test Product" and price 1000 exists
    And a cart exists
    And the product is in the cart with quantity 3
    When I add product to cart with quantity 5
    Then the response status should be 204
    And the cart should contain the product with quantity 5
    And the cart total price should be 5000

  Scenario: Cannot add more than 3 distinct products
    Given I have created 4 products for cart
    And a cart exists
    And I have added 3 products to the cart
    When I try to add the 4th product to the cart
    Then the response status should be 422
    And the response should contain error code "VALIDATION_ERROR"

  Scenario: Quantity must be between 1 and 10
    Given a product with title "Test Product" and price 1000 exists
    And a cart exists
    When I try to add product to cart with quantity 11
    Then the response status should be 422
    And the response should contain error code "VALIDATION_ERROR"

  Scenario: Remove item from cart
    Given a product with title "Test Product" and price 1000 exists
    And a cart exists
    And the product is in the cart with quantity 2
    When I remove the product from the cart
    Then the response status should be 204
    And the cart should contain 0 items
    And the cart total price should be 0

  Scenario: Get cart with multiple items
    Given I have created 2 products for cart
    And a cart exists
    And I have added product 1 to cart with quantity 2
    And I have added product 2 to cart with quantity 3
    When I get the cart
    Then the response status should be 200
    And the cart should contain 2 items
    And the cart total price should be calculated correctly

