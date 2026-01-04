import React, { useState, useEffect, useRef, useCallback } from 'react';
import api from '../services/api';
import { cartEvents, CART_EVENTS } from '../utils/cartEvents';
import MessageBox from './MessageBox';

function Shop({ onCartClick }) {
  const [products, setProducts] = useState([]);
  const [currentPage, setCurrentPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [error, setError] = useState(null);
  const [cartId, setCartId] = useState(localStorage.getItem('cartId'));
  const [message, setMessage] = useState(null);
  const [messageType, setMessageType] = useState('error');
  const [filters, setFilters] = useState({
    title: '',
    minPrice: '',
    maxPrice: '',
  });
  const observerTarget = useRef(null);

  const loadProducts = useCallback(async (page = 1, append = false, currentFilters = filters) => {
    try {
      if (append) {
        setLoadingMore(true);
      } else {
        setLoading(true);
      }
      setError(null);
      
      // Build filter object
      const filterParams = {};
      if (currentFilters.title) {
        filterParams.title = currentFilters.title;
      }
      if (currentFilters.minPrice) {
        filterParams.minPrice = parseInt(currentFilters.minPrice) * 100; // Convert to cents
      }
      if (currentFilters.maxPrice) {
        filterParams.maxPrice = parseInt(currentFilters.maxPrice) * 100; // Convert to cents
      }
      
      const data = await api.getProducts(page, 20, filterParams);
      
      if (append) {
        setProducts(prev => [...prev, ...data.items]);
      } else {
        setProducts(data.items);
      }
      
      setHasMore(data.pagination.hasMore || false);
      setCurrentPage(page);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
      setLoadingMore(false);
    }
  }, [filters]);

  useEffect(() => {
    // Reset to page 1 when filters change
    setCurrentPage(1);
    setProducts([]);
    loadProducts(1, false, filters);
  }, [filters.title, filters.minPrice, filters.maxPrice]); // Only reload when filters change

  // Infinite scroll observer
  useEffect(() => {
    const observer = new IntersectionObserver(
      (entries) => {
        if (entries[0].isIntersecting && hasMore && !loadingMore && !loading) {
          loadProducts(currentPage + 1, true, filters);
        }
      },
      { threshold: 0.1 }
    );

    const currentTarget = observerTarget.current;
    if (currentTarget) {
      observer.observe(currentTarget);
    }

    return () => {
      if (currentTarget) {
        observer.unobserve(currentTarget);
      }
    };
  }, [hasMore, loadingMore, loading, currentPage, filters, loadProducts]);

  const handleFilterChange = (field, value) => {
    setFilters(prev => ({
      ...prev,
      [field]: value,
    }));
  };

  const clearFilters = () => {
    setFilters({
      title: '',
      minPrice: '',
      maxPrice: '',
    });
  };

  const addToCart = async (productId) => {
    let currentCartId = cartId || localStorage.getItem('cartId');
    
    // Try to add item to existing cart, or create new cart if needed
    try {
      // If we have a cartId, try to use it first
      if (currentCartId) {
        try {
          await api.addItemToCart(currentCartId, productId, 1);
          
          // Success - emit events
          cartEvents.emit(CART_EVENTS.ITEM_ADDED, {
            cartId: currentCartId,
            productId: productId,
            quantity: 1
          });
          cartEvents.emit(CART_EVENTS.CART_UPDATED, { cartId: currentCartId });
          
          if (onCartClick) {
            onCartClick();
          }
          
          // Show success feedback
          const button = document.querySelector(`[data-product-id="${productId}"]`);
          if (button) {
            const originalText = button.textContent;
            button.textContent = 'Added!';
            button.disabled = true;
            setTimeout(() => {
              button.textContent = originalText;
              button.disabled = false;
            }, 1500);
          }
          return;
        } catch (err) {
          // If cart not found, clear the invalid cartId and create a new one
          if (err.message && err.message.includes('not found')) {
            currentCartId = null;
            setCartId(null);
            localStorage.removeItem('cartId');
          } else {
            // Other error, re-throw
            throw err;
          }
        }
      }
      
      // No cart or cart was invalid - create a new one
      if (!currentCartId) {
        const newCart = await api.createCart();
        currentCartId = newCart.cartId;
        setCartId(currentCartId);
        localStorage.setItem('cartId', currentCartId);
        
        // Emit cart created event
        cartEvents.emit(CART_EVENTS.CART_CREATED, { cartId: currentCartId });
        
        // Now add the item to the new cart
        await api.addItemToCart(currentCartId, productId, 1);
        
        // Emit item added event
        cartEvents.emit(CART_EVENTS.ITEM_ADDED, {
          cartId: currentCartId,
          productId: productId,
          quantity: 1
        });
        cartEvents.emit(CART_EVENTS.CART_UPDATED, { cartId: currentCartId });
        
        if (onCartClick) {
          onCartClick();
        }
        
        // Show success feedback
        const button = document.querySelector(`[data-product-id="${productId}"]`);
        if (button && !button.disabled) {
          const originalText = button.textContent;
          button.textContent = 'Added!';
          button.disabled = true;
          setTimeout(() => {
            button.textContent = originalText;
            button.disabled = false;
          }, 1500);
        }
      }
    } catch (err) {
      setMessage('Failed to add to cart: ' + err.message);
      setMessageType('error');
      return;
    }
  };

  const formatPrice = (cents) => {
    return `$${(cents / 100).toFixed(2)}`;
  };

  if (loading && products.length === 0) {
    return (
      <div className="shop-loading">
        <div className="loading-spinner"></div>
        <p>Loading products...</p>
      </div>
    );
  }

  if (error && products.length === 0) {
    return <div className="error">Error: {error}</div>;
  }

  return (
    <div className="shop">
      <MessageBox 
        message={message} 
        type={messageType} 
        onClose={() => setMessage(null)} 
      />
      <div className="shop-header">
        <h1>Discover Great Games</h1>
        <p>Browse our curated selection of games</p>
      </div>

      {/* Filters */}
      <div className="shop-filters">
        <div className="filters-container">
          <div className="filter-group">
            <label htmlFor="filter-title">Search by Title</label>
            <input
              id="filter-title"
              type="text"
              placeholder="Enter game title..."
              value={filters.title}
              onChange={(e) => handleFilterChange('title', e.target.value)}
              className="filter-input"
            />
          </div>
          
          <div className="filter-group">
            <label htmlFor="filter-min-price">Min Price ($)</label>
            <input
              id="filter-min-price"
              type="number"
              placeholder="0.00"
              min="0"
              step="0.01"
              value={filters.minPrice}
              onChange={(e) => handleFilterChange('minPrice', e.target.value)}
              className="filter-input"
            />
          </div>
          
          <div className="filter-group">
            <label htmlFor="filter-max-price">Max Price ($)</label>
            <input
              id="filter-max-price"
              type="number"
              placeholder="999.99"
              min="0"
              step="0.01"
              value={filters.maxPrice}
              onChange={(e) => handleFilterChange('maxPrice', e.target.value)}
              className="filter-input"
            />
          </div>
          
          <button
            className="filter-clear-btn"
            onClick={clearFilters}
            disabled={!filters.title && !filters.minPrice && !filters.maxPrice}
          >
            Clear Filters
          </button>
        </div>
      </div>

      {products.length === 0 && !loading ? (
        <div className="shop-empty">
          <p>No products found matching your filters.</p>
        </div>
      ) : (
        <>
          <div className="products-grid">
            {products.map((product) => (
              <div key={product.id} className="product-card">
                <div className="product-image">
                  <div className="product-image-placeholder">
                    <span>🎮</span>
                  </div>
                </div>
                <div className="product-info">
                  <h3 className="product-title">{product.title}</h3>
                  <div className="product-price">{formatPrice(product.price)}</div>
                  <button
                    className="product-add-to-cart"
                    onClick={() => addToCart(product.id)}
                    data-product-id={product.id}
                  >
                    Add to Cart
                  </button>
                </div>
              </div>
            ))}
          </div>

          {/* Infinite scroll trigger */}
          <div ref={observerTarget} className="infinite-scroll-trigger">
            {loadingMore && (
              <div className="loading-more">
                <div className="loading-spinner"></div>
                <p>Loading more products...</p>
              </div>
            )}
            {!hasMore && products.length > 0 && (
              <div className="no-more-products">
                <p>No more products to load</p>
              </div>
            )}
          </div>
        </>
      )}
    </div>
  );
}

export default Shop;
