import React, { useState, useEffect } from 'react';
import api from '../services/api';
import { cartEvents, CART_EVENTS } from '../utils/cartEvents';

function Shop({ onCartClick }) {
  const [products, setProducts] = useState([]);
  const [pagination, setPagination] = useState({ page: 1, totalPages: 1 });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [cartId, setCartId] = useState(localStorage.getItem('cartId'));

  useEffect(() => {
    loadProducts();
  }, []);

  const loadProducts = async (page = 1) => {
    try {
      setLoading(true);
      setError(null);
      const data = await api.getProducts(page);
      setProducts(data.items);
      setPagination(data.pagination);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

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

  if (loading) {
    return (
      <div className="shop-loading">
        <div className="loading-spinner"></div>
        <p>Loading products...</p>
      </div>
    );
  }

  if (error) {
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

          {pagination.totalPages > 1 && (
            <div className="pagination">
              <button
                disabled={pagination.page === 1}
                onClick={() => loadProducts(pagination.page - 1)}
                className="pagination-btn"
              >
                Previous
              </button>
              <span className="pagination-info">
                Page {pagination.page} of {pagination.totalPages}
              </span>
              <button
                disabled={pagination.page >= pagination.totalPages}
                onClick={() => loadProducts(pagination.page + 1)}
                className="pagination-btn"
              >
                Next
              </button>
            </div>
          )}
        </>
      )}
    </div>
  );
}

export default Shop;

