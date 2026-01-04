import React, { useState, useEffect, useRef, useCallback } from 'react';
import api from '../services/api';
import { cartEvents, CART_EVENTS } from '../utils/cartEvents';

function Shop({ onCartClick }) {
  const [products, setProducts] = useState([]);
  const [currentPage, setCurrentPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [error, setError] = useState(null);
  const [cartId, setCartId] = useState(localStorage.getItem('cartId'));
  const observerTarget = useRef(null);

  const loadProducts = useCallback(async (page = 1, append = false) => {
    try {
      if (append) {
        setLoadingMore(true);
      } else {
        setLoading(true);
      }
      setError(null);
      
      const data = await api.getProducts(page, 20);
      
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
  }, []);

  useEffect(() => {
    loadProducts(1, false);
  }, [loadProducts]);

  // Infinite scroll observer
  useEffect(() => {
    const observer = new IntersectionObserver(
      (entries) => {
        if (entries[0].isIntersecting && hasMore && !loadingMore && !loading) {
          loadProducts(currentPage + 1, true);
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
  }, [hasMore, loadingMore, loading, currentPage, loadProducts]);

  const addToCart = async (productId) => {
    let currentCartId = cartId;
    
    if (!currentCartId) {
      try {
        const newCart = await api.createCart();
        currentCartId = newCart.cartId;
        setCartId(currentCartId);
        localStorage.setItem('cartId', currentCartId);
        
        // Emit cart created event
        cartEvents.emit(CART_EVENTS.CART_CREATED, { cartId: currentCartId });
      } catch (err) {
        alert('Failed to create cart: ' + err.message);
        return;
      }
    }
    
    try {
      await api.addItemToCart(currentCartId, productId, 1);
      
      // Emit item added event (webhook-like mechanism)
      cartEvents.emit(CART_EVENTS.ITEM_ADDED, {
        cartId: currentCartId,
        productId: productId,
        quantity: 1
      });
      
      // Emit cart updated event
      cartEvents.emit(CART_EVENTS.CART_UPDATED, { cartId: currentCartId });
      
      // Notify parent to refresh cart
      if (onCartClick) {
        onCartClick();
      }
    } catch (err) {
      alert('Failed to add to cart: ' + err.message);
      return;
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
      <div className="shop-header">
        <h1>Discover Great Games</h1>
        <p>Browse our curated selection of games</p>
      </div>

      {products.length === 0 ? (
        <div className="shop-empty">
          <p>No products available at the moment.</p>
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
