import React, { useState, useEffect } from 'react';
import api from '../services/api';

function CartSidebar({ isOpen, onClose, onItemAdded }) {
  const [cart, setCart] = useState(null);
  const [cartId, setCartId] = useState(localStorage.getItem('cartId'));
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (isOpen && cartId) {
      loadCart();
    }
  }, [isOpen, cartId, onItemAdded]);

  const loadCart = async () => {
    if (!cartId) {
      setCart(null);
      return;
    }
    try {
      setLoading(true);
      setError(null);
      const data = await api.getCart(cartId);
      setCart(data);
    } catch (err) {
      setError(err.message);
      if (err.message.includes('404')) {
        setCartId(null);
        localStorage.removeItem('cartId');
        setCart(null);
      }
    } finally {
      setLoading(false);
    }
  };

  const removeItem = async (productId) => {
    try {
      await api.removeItemFromCart(cartId, productId);
      await loadCart();
    } catch (err) {
      alert('Failed to remove item: ' + err.message);
    }
  };

  const formatPrice = (cents) => {
    return `$${(cents / 100).toFixed(2)}`;
  };

  if (!isOpen) return null;

  return (
    <>
      <div className="cart-sidebar-overlay" onClick={onClose}></div>
      <div className="cart-sidebar">
        <div className="cart-sidebar-header">
          <h2>Your Cart</h2>
          <button className="cart-close-btn" onClick={onClose}>×</button>
        </div>

        <div className="cart-sidebar-content">
          {loading && !cart && <div className="loading">Loading cart...</div>}
          
          {error && <div className="error">Error: {error}</div>}

          {!cartId ? (
            <div className="cart-empty">
              <p>Your cart is empty.</p>
              <p className="cart-empty-hint">Add products from the shop to get started!</p>
            </div>
          ) : cart && cart.items.length === 0 ? (
            <div className="cart-empty">
              <p>Your cart is empty.</p>
            </div>
          ) : cart ? (
            <>
              <div className="cart-items">
                {cart.items.map((item) => (
                  <div key={item.productId} className="cart-item">
                    <div className="cart-item-info">
                      <h4>{item.title}</h4>
                      <div className="cart-item-details">
                        <span>{item.qty} × {formatPrice(item.unitPrice)}</span>
                        <span className="cart-item-total">{formatPrice(item.lineTotal)}</span>
                      </div>
                    </div>
                    <button
                      className="cart-item-remove"
                      onClick={() => removeItem(item.productId)}
                      title="Remove item"
                    >
                      ×
                    </button>
                  </div>
                ))}
              </div>
              <div className="cart-total">
                <div className="cart-total-label">Total:</div>
                <div className="cart-total-amount">{formatPrice(cart.totalPrice || 0)}</div>
              </div>
            </>
          ) : null}
        </div>
      </div>
    </>
  );
}

export default CartSidebar;

