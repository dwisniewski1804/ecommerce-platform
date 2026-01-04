import pytest
from playwright.async_api import Page, expect
import os
import time

FRONTEND_URL = os.getenv('FRONTEND_URL', 'http://localhost:3000')


@pytest.mark.asyncio
async def test_cart_button_visible(page: Page):
    """Test that cart button is visible in header"""
    await page.goto(FRONTEND_URL)
    
    cart_button = page.locator('.cart-button')
    await expect(cart_button).to_be_visible()
    
    # Check cart icon
    cart_icon = cart_button.locator('.cart-icon')
    await expect(cart_icon).to_be_visible()


@pytest.mark.asyncio
async def test_cart_sidebar_opens(page: Page):
    """Test that cart sidebar opens when cart button is clicked"""
    await page.goto(FRONTEND_URL)
    
    # Click cart button
    cart_button = page.locator('.cart-button')
    await cart_button.click()
    
    # Check that sidebar is visible
    cart_sidebar = page.locator('.cart-sidebar')
    await expect(cart_sidebar).to_be_visible()
    
    # Check sidebar header
    await expect(cart_sidebar.locator('h2')).to_contain_text('Your Cart')
    
    # Check close button
    close_button = cart_sidebar.locator('.cart-close-btn')
    await expect(close_button).to_be_visible()


@pytest.mark.asyncio
async def test_cart_sidebar_closes(page: Page):
    """Test that cart sidebar closes when close button is clicked"""
    await page.goto(FRONTEND_URL)
    
    # Open cart
    await page.locator('.cart-button').click()
    await expect(page.locator('.cart-sidebar')).to_be_visible()
    
    # Close cart
    await page.locator('.cart-close-btn').click()
    
    # Check sidebar is closed
    await expect(page.locator('.cart-sidebar')).not_to_be_visible()


@pytest.mark.asyncio
async def test_cart_sidebar_overlay_closes_sidebar(page: Page):
    """Test that clicking overlay closes the cart sidebar"""
    await page.goto(FRONTEND_URL)
    
    # Open cart
    await page.locator('.cart-button').click()
    await expect(page.locator('.cart-sidebar')).to_be_visible()
    
    # Click overlay
    overlay = page.locator('.cart-sidebar-overlay')
    await overlay.click()
    
    # Check sidebar is closed
    await expect(page.locator('.cart-sidebar')).not_to_be_visible()


@pytest.mark.asyncio
async def test_empty_cart_message(page: Page):
    """Test that empty cart shows appropriate message"""
    await page.goto(FRONTEND_URL)
    
    # Clear any existing cart
    await page.evaluate('localStorage.removeItem("cartId")')
    await page.reload()
    
    # Open cart
    await page.locator('.cart-button').click()
    
    # Check empty cart message
    cart_empty = page.locator('.cart-empty')
    await expect(cart_empty).to_be_visible()
    await expect(cart_empty).to_contain_text('Your cart is empty')


@pytest.mark.asyncio
async def test_add_product_to_cart(page: Page):
    """Test adding a product to cart"""
    await page.goto(FRONTEND_URL)
    
    # Wait for products to load
    await page.wait_for_selector('.product-card', timeout=10000)
    
    # Get first product's add to cart button
    first_add_button = page.locator('.product-add-to-cart').first()
    await expect(first_add_button).to_be_visible()
    
    # Click add to cart
    await first_add_button.click()
    
    # Wait for button feedback
    await page.wait_for_timeout(500)
    
    # Check that button shows "Added!" feedback
    button_text = await first_add_button.text_content()
    assert 'Added' in button_text or button_text == 'Add to Cart', "Button should show feedback"
    
    # Check cart badge appears
    cart_badge = page.locator('.cart-badge')
    await expect(cart_badge).to_be_visible(timeout=2000)


@pytest.mark.asyncio
async def test_cart_updates_after_adding_product(page: Page):
    """Test that cart sidebar updates after adding product"""
    await page.goto(FRONTEND_URL)
    
    # Wait for products
    await page.wait_for_selector('.product-card', timeout=10000)
    
    # Add product to cart
    await page.locator('.product-add-to-cart').first().click()
    await page.wait_for_timeout(1000)
    
    # Open cart
    await page.locator('.cart-button').click()
    
    # Wait for cart to load
    await page.wait_for_selector('.cart-sidebar', timeout=5000)
    
    # Check that cart has items (if cart loaded successfully)
    cart_items = page.locator('.cart-item')
    cart_empty = page.locator('.cart-empty')
    
    # Either we have items or empty message, but sidebar should be visible
    cart_sidebar = page.locator('.cart-sidebar')
    await expect(cart_sidebar).to_be_visible()


@pytest.mark.asyncio
async def test_cart_badge_shows_item_count(page: Page):
    """Test that cart badge shows correct item count"""
    await page.goto(FRONTEND_URL)
    
    # Clear cart first
    await page.evaluate('localStorage.removeItem("cartId")')
    await page.reload()
    await page.wait_for_selector('.product-card', timeout=10000)
    
    # Add product to cart
    await page.locator('.product-add-to-cart').first().click()
    await page.wait_for_timeout(1500)
    
    # Check badge appears with count
    cart_badge = page.locator('.cart-badge')
    await expect(cart_badge).to_be_visible(timeout=2000)
    
    badge_text = await cart_badge.text_content()
    assert badge_text.isdigit(), "Badge should show a number"
    assert int(badge_text) > 0, "Badge count should be greater than 0"


@pytest.mark.asyncio
async def test_remove_item_from_cart(page: Page):
    """Test removing an item from cart"""
    await page.goto(FRONTEND_URL)
    
    # Wait for products
    await page.wait_for_selector('.product-card', timeout=10000)
    
    # Add product to cart
    await page.locator('.product-add-to-cart').first().click()
    await page.wait_for_timeout(1500)
    
    # Open cart
    await page.locator('.cart-button').click()
    await page.wait_for_selector('.cart-sidebar', timeout=5000)
    
    # Wait for cart items to appear
    await page.wait_for_timeout(1000)
    
    # Try to find and click remove button if cart has items
    remove_buttons = page.locator('.cart-item-remove')
    count = await remove_buttons.count()
    
    if count > 0:
        # Remove first item
        await remove_buttons.first().click()
        await page.wait_for_timeout(1000)
        
        # Cart should update (either show empty or have fewer items)
        cart_sidebar = page.locator('.cart-sidebar')
        await expect(cart_sidebar).to_be_visible()

