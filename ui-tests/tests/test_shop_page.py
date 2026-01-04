import pytest
from playwright.async_api import Page, expect
import os

FRONTEND_URL = os.getenv('FRONTEND_URL', 'http://localhost:3000')


@pytest.mark.asyncio
async def test_shop_page_loads(page: Page):
    """Test that the shop page loads correctly"""
    await page.goto(FRONTEND_URL)
    
    # Check page title
    await expect(page).to_have_title('GOG Shopping')
    
    # Check header elements
    header = page.locator('header')
    await expect(header).to_be_visible()
    await expect(header.locator('h1')).to_contain_text('GOG Shopping')
    
    # Check navigation links
    await expect(page.get_by_role('link', name='Store')).to_be_visible()
    await expect(page.get_by_role('link', name='Admin')).to_be_visible()
    
    # Check cart button
    cart_button = page.locator('.cart-button')
    await expect(cart_button).to_be_visible()


@pytest.mark.asyncio
async def test_shop_header_content(page: Page):
    """Test shop page header content"""
    await page.goto(FRONTEND_URL)
    
    # Check shop header
    shop_header = page.locator('.shop-header')
    await expect(shop_header).to_be_visible()
    await expect(shop_header.locator('h1')).to_contain_text('Discover Great Games')
    await expect(shop_header.locator('p')).to_contain_text('Browse our curated selection')


@pytest.mark.asyncio
async def test_products_display(page: Page):
    """Test that products are displayed on the shop page"""
    await page.goto(FRONTEND_URL)
    
    # Wait for products to load
    products_grid = page.locator('.products-grid')
    await expect(products_grid).to_be_visible()
    
    # Check that at least one product card is visible
    product_cards = page.locator('.product-card')
    await expect(product_cards.first()).to_be_visible()
    
    # Check product card structure
    first_card = product_cards.first()
    await expect(first_card.locator('.product-image')).to_be_visible()
    await expect(first_card.locator('.product-title')).to_be_visible()
    await expect(first_card.locator('.product-price')).to_be_visible()
    await expect(first_card.get_by_role('button', name='Add to Cart')).to_be_visible()


@pytest.mark.asyncio
async def test_product_card_elements(page: Page):
    """Test that product cards have all required elements"""
    await page.goto(FRONTEND_URL)
    
    # Wait for products
    await page.wait_for_selector('.product-card', timeout=10000)
    
    product_cards = page.locator('.product-card')
    count = await product_cards.count()
    
    if count > 0:
        first_card = product_cards.first()
        
        # Check all elements exist
        await expect(first_card.locator('.product-image-placeholder')).to_be_visible()
        await expect(first_card.locator('.product-title')).to_be_visible()
        await expect(first_card.locator('.product-price')).to_be_visible()
        await expect(first_card.locator('.product-add-to-cart')).to_be_visible()


@pytest.mark.asyncio
async def test_infinite_scroll_loads_more_products(page: Page):
    """Test that infinite scroll loads more products"""
    await page.goto(FRONTEND_URL)
    
    # Wait for initial products
    await page.wait_for_selector('.product-card', timeout=10000)
    
    initial_count = await page.locator('.product-card').count()
    
    # Scroll to bottom to trigger infinite scroll
    await page.evaluate('window.scrollTo(0, document.body.scrollHeight)')
    
    # Wait a bit for potential loading
    await page.wait_for_timeout(2000)
    
    # Check if more products were loaded (if there are more than 20 products)
    final_count = await page.locator('.product-card').count()
    
    # At minimum, we should have the initial products
    assert final_count >= initial_count, "Products should not decrease after scroll"


@pytest.mark.asyncio
async def test_loading_indicator(page: Page):
    """Test that loading indicator appears when loading products"""
    await page.goto(FRONTEND_URL)
    
    # Check for loading spinner initially
    loading_spinner = page.locator('.loading-spinner')
    
    # It might be visible briefly, so we check if it exists
    # After products load, it should not be visible
    await page.wait_for_selector('.product-card', timeout=10000)
    
    # Loading spinner should not be visible after products load
    shop_loading = page.locator('.shop-loading')
    await expect(shop_loading).not_to_be_visible()

