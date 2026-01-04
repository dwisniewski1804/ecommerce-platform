import React, { useState, useEffect } from 'react';
import { BrowserRouter, Routes, Route, Link, Navigate } from 'react-router-dom';
import Shop from './components/Shop';
import ProductList from './components/ProductList';
import ProductForm from './components/ProductForm';
import CartSidebar from './components/CartSidebar';
import api from './services/api';
import { cartEvents, CART_EVENTS } from './utils/cartEvents';
import './index.css';

function App() {
  const [cartOpen, setCartOpen] = useState(false);
  const [cartItemCount, setCartItemCount] = useState(0);
  const [cartId, setCartId] = useState(localStorage.getItem('cartId'));

  useEffect(() => {
    if (cartId) {
      loadCartCount();
    }
  }, [cartId]);

  // Webhook-like mechanism: Listen for cart events to update badge count
  useEffect(() => {
    const handleCartUpdated = (data) => {
      // Update cart count when cart is updated
      const currentCartId = localStorage.getItem('cartId');
      if (data.cartId === currentCartId || data.cartId === cartId) {
        loadCartCount();
      }
    };

    const handleItemAdded = (data) => {
      // Update cart count when item is added
      const currentCartId = localStorage.getItem('cartId');
      if (data.cartId === currentCartId || data.cartId === cartId) {
        loadCartCount();
      }
    };

    const handleItemRemoved = (data) => {
      // Update cart count when item is removed
      const currentCartId = localStorage.getItem('cartId');
      if (data.cartId === currentCartId || data.cartId === cartId) {
        loadCartCount();
      }
    };

    const handleCartCreated = (data) => {
      // Update cart count when new cart is created
      setCartId(data.cartId);
      loadCartCount();
    };

    // Subscribe to cart events
    cartEvents.on(CART_EVENTS.CART_UPDATED, handleCartUpdated);
    cartEvents.on(CART_EVENTS.ITEM_ADDED, handleItemAdded);
    cartEvents.on(CART_EVENTS.ITEM_REMOVED, handleItemRemoved);
    cartEvents.on(CART_EVENTS.CART_CREATED, handleCartCreated);

    // Cleanup: Unsubscribe when component unmounts
    return () => {
      cartEvents.off(CART_EVENTS.CART_UPDATED, handleCartUpdated);
      cartEvents.off(CART_EVENTS.ITEM_ADDED, handleItemAdded);
      cartEvents.off(CART_EVENTS.ITEM_REMOVED, handleItemRemoved);
      cartEvents.off(CART_EVENTS.CART_CREATED, handleCartCreated);
    };
  }, [cartId]);

  const loadCartCount = async () => {
    if (!cartId) {
      setCartItemCount(0);
      return;
    }
    try {
      const cart = await api.getCart(cartId);
      const totalItems = cart.items.reduce((sum, item) => sum + item.qty, 0);
      setCartItemCount(totalItems);
    } catch (err) {
      setCartItemCount(0);
    }
  };

  const handleCartClick = () => {
    setCartOpen(true);
    loadCartCount();
  };

  const handleCartClose = () => {
    setCartOpen(false);
  };

  const handleCartItemAdded = () => {
    loadCartCount();
  };

  return (
    <BrowserRouter>
      <div className="app">
        <header className="app-header">
          <div className="header-content">
            <Link to="/" className="logo">
              <h1>GOG Shopping</h1>
            </Link>
            <nav className="header-nav">
              <Link to="/" className="nav-link">Store</Link>
              <Link to="/admin" className="nav-link">Admin</Link>
              <button
                className="cart-button"
                onClick={handleCartClick}
                aria-label="Shopping cart"
              >
                <span className="cart-icon">🛒</span>
                {cartItemCount > 0 && (
                  <span className="cart-badge">{cartItemCount}</span>
                )}
              </button>
            </nav>
          </div>
        </header>

        <main className="app-main">
          <Routes>
            <Route
              path="/"
              element={
                <>
                  <Shop onCartClick={handleCartItemAdded} />
                  <CartSidebar
                    isOpen={cartOpen}
                    onClose={handleCartClose}
                    onItemAdded={handleCartItemAdded}
                  />
                </>
              }
            />
            <Route path="/admin" element={<ProductList />} />
            <Route path="/admin/products/new" element={<ProductForm />} />
            <Route path="/admin/products/:id/edit" element={<ProductForm />} />
            <Route path="*" element={<Navigate to="/" replace />} />
          </Routes>
        </main>
      </div>
    </BrowserRouter>
  );
}

export default App;
