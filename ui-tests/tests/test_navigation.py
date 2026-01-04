import pytest
from playwright.async_api import Page, expect
import os

FRONTEND_URL = os.getenv('FRONTEND_URL', 'http://localhost:3000')


@pytest.mark.asyncio
async def test_navigation_to_admin(page: Page):
    """Test navigation to admin page"""
    await page.goto(FRONTEND_URL)
    
    # Click Admin link
    admin_link = page.get_by_role('link', name='Admin')
    await expect(admin_link).to_be_visible()
    await admin_link.click()
    
    # Check URL changed
    await expect(page).to_have_url(f'{FRONTEND_URL}/admin')
    
    # Check admin page content (use first() to avoid strict mode violation)
    await expect(page.locator('.admin-header').first).to_be_visible()


@pytest.mark.asyncio
async def test_navigation_to_store(page: Page):
    """Test navigation back to store from admin"""
    await page.goto(f'{FRONTEND_URL}/admin')
    
    # Click Store link
    store_link = page.get_by_role('link', name='Store')
    await expect(store_link).to_be_visible()
    await store_link.click()
    
    # Check URL changed to home
    await expect(page).to_have_url(f'{FRONTEND_URL}/')
    
    # Check shop page is visible
    await expect(page.locator('.shop')).to_be_visible()


@pytest.mark.asyncio
async def test_logo_navigation(page: Page):
    """Test that logo navigates to home"""
    await page.goto(f'{FRONTEND_URL}/admin')
    
    # Click logo
    logo = page.locator('.logo')
    await expect(logo).to_be_visible()
    await logo.click()
    
    # Should navigate to home
    await expect(page).to_have_url(f'{FRONTEND_URL}/')
    await expect(page.locator('.shop')).to_be_visible()

