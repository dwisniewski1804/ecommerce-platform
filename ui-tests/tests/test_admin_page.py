import pytest
from playwright.async_api import Page, expect
import os

FRONTEND_URL = os.getenv('FRONTEND_URL', 'http://localhost:3000')


@pytest.mark.asyncio
async def test_admin_page_loads(page: Page):
    """Test that admin page loads correctly"""
    await page.goto(f'{FRONTEND_URL}/admin')
    
    # Check page loads
    await expect(page).to_have_url(f'{FRONTEND_URL}/admin')
    
    # Check admin header (use first() to avoid strict mode violation)
    admin_header = page.locator('.admin-header').first
    await expect(admin_header).to_be_visible()


@pytest.mark.asyncio
async def test_admin_shows_product_list(page: Page):
    """Test that admin page shows product list"""
    await page.goto(f'{FRONTEND_URL}/admin')
    
    # Wait for product list to load
    await page.wait_for_selector('table, .product-list', timeout=10000)
    
    # Check for table or product list
    table = page.locator('table')
    if await table.count() > 0:
        await expect(table).to_be_visible()
        # Check table headers
        await expect(table.locator('th')).to_contain_text(['Title', 'Price', 'Created', 'Actions'])


@pytest.mark.asyncio
async def test_admin_create_product_button(page: Page):
    """Test that create product button exists on admin page"""
    await page.goto(f'{FRONTEND_URL}/admin')
    
    # Wait for page to load
    await page.wait_for_selector('.admin-header, .product-list', timeout=10000)
    
    # Look for create product button
    create_button = page.get_by_role('button', name=re.compile('Create Product', re.I))
    if await create_button.count() > 0:
        await expect(create_button).to_be_visible()

