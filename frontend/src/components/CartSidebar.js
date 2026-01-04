import React, { useState, useEffect } from 'react';
import api from '../services/api';
import { cartEvents, CART_EVENTS } from '../utils/cartEvents';
import MessageBox from './MessageBox';

function CartSidebar({ isOpen, onClose, onItemAdded }) {
  const [cart, setCart] = useState(null);
  const [cartId, setCartId] = useState(localStorage.getItem('cartId'));
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [message, setMessage] = useState(null);
  const [messageType, setMessageType] = useState('error');

  useEffect(() => {
    if (isOpen && cartId) {
      loadCart();
    }
  }, [isOpen, cartId, onItemAdded]);

  // Webhook-like mechanism: Listen for cart events
  useEffect(() => {
    const handleItemAdded = (data) => {
      // Refresh cart when item is added
      if (data.cartId === cartId || data.cartId === localStorage.getItem('cartId')) {
        loadCart();
      }
    };

    const handleItemRemoved = (data) => {
      // Refresh cart when item is removed
      if (data.cartId === cartId || data.cartId === localStorage.getItem('cartId')) {
        loadCart();
      }
    };

    const handleCartUpdated = (data) => {
      // Refresh cart on any update
      if (data.cartId === cartId || data.cartId === localStorage.getItem('cartId')) {
        loadCart();
      }
    };

    const handleCartCreated = (data) => {
      // If a new cart was created, refresh if we're viewing it
      const currentCartId = localStorage.getItem('cartId');
      if (data.cartId === currentCartId) {
        loadCart();
      }
    };

    // Subscribe to cart events
    cartEvents.on(CART_EVENTS.ITEM_ADDED, handleItemAdded);
    cartEvents.on(CART_EVENTS.ITEM_REMOVED, handleItemRemoved);
    cartEvents.on(CART_EVENTS.CART_UPDATED, handleCartUpdated);
    cartEvents.on(CART_EVENTS.CART_CREATED, handleCartCreated);

    // Cleanup: Unsubscribe when component unmounts
    return () => {
      cartEvents.off(CART_EVENTS.ITEM_ADDED, handleItemAdded);
      cartEvents.off(CART_EVENTS.ITEM_REMOVED, handleItemRemoved);
      cartEvents.off(CART_EVENTS.CART_UPDATED, handleCartUpdated);
      cartEvents.off(CART_EVENTS.CART_CREATED, handleCartCreated);
    };
  }, [cartId, isOpen]);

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
      
      // Emit item removed event (webhook-like mechanism)
      cartEvents.emit(CART_EVENTS.ITEM_REMOVED, {
        cartId: cartId,
        productId: productId
      });
      
      // Emit cart updated event
      cartEvents.emit(CART_EVENTS.CART_UPDATED, { cartId: cartId });
      
      await loadCart();
      setMessage('Item removed from cart');
      setMessageType('success');
    } catch (err) {
      setMessage('Failed to remove item: ' + err.message);
      setMessageType('error');
    }
  };

  const formatPrice = (cents) => {
    return `$${(cents / 100).toFixed(2)}`;
  };

  if (!isOpen) return null;

  return (
    <>
      <MessageBox 
        message={message} 
        type={messageType} 
        onClose={() => setMessage(null)} 
      />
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

