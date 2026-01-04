import pytest
from playwright.async_api import async_playwright, Browser, BrowserContext, Page
import os
import asyncio

# Configuration
FRONTEND_URL = os.getenv('FRONTEND_URL', 'http://localhost:3000')
BACKEND_URL = os.getenv('BACKEND_URL', 'http://localhost:8080')
API_BASE_URL = f'{BACKEND_URL}/api/v1'


@pytest.fixture(scope='session')
def event_loop():
    """Create an instance of the default event loop for the test session."""
    loop = asyncio.get_event_loop_policy().new_event_loop()
    yield loop
    loop.close()


@pytest.fixture(scope='session')
async def browser():
    """Create a browser instance for the test session"""
    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=True)
        yield browser
        await browser.close()


@pytest.fixture
async def context(browser: Browser):
    """Create a new browser context for each test"""
    context = await browser.new_context(
        viewport={'width': 1920, 'height': 1080},
        locale='en-US',
    )
    yield context
    await context.close()


@pytest.fixture
async def page(context: BrowserContext):
    """Create a new page for each test"""
    page = await context.new_page()
    yield page
    await page.close()


@pytest.fixture
async def api_client():
    """Simple API client for setup/teardown"""
    import aiohttp
    
    async with aiohttp.ClientSession() as session:
        yield session

