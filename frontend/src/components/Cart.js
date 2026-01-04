import React, { useState, useEffect } from 'react';
import api from '../services/api';
import MessageBox from './MessageBox';

function Cart() {
  const [cart, setCart] = useState(null);
  const [cartId, setCartId] = useState(localStorage.getItem('cartId'));
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [products, setProducts] = useState([]);
  const [productsLoading, setProductsLoading] = useState(true);
  const [pagination, setPagination] = useState({ page: 1, totalPages: 1 });
  const [message, setMessage] = useState(null);
  const [messageType, setMessageType] = useState('error');

  useEffect(() => {
    if (cartId) {
      loadCart();
    }
    loadProducts();
  }, [cartId]);

  const loadProducts = async (page = 1) => {
    try {
      setProductsLoading(true);
      const data = await api.getProducts(page);
      setProducts(data.items);
      setPagination(data.pagination);
    } catch (err) {
      console.error('Failed to load products:', err);
    } finally {
      setProductsLoading(false);
    }
  };

  const loadCart = async () => {
    if (!cartId) return;
    try {
      setLoading(true);
      setError(null);
      const data = await api.getCart(cartId);
      setCart(data);
    } catch (err) {
      setError(err.message);
      if (err.message.includes('404')) {
        // Cart not found, clear it
        setCartId(null);
        localStorage.removeItem('cartId');
      }
    } finally {
      setLoading(false);
    }
  };

  const createCart = async () => {
    try {
      setLoading(true);
      const data = await api.createCart();
      setCartId(data.cartId);
      localStorage.setItem('cartId', data.cartId);
      await loadCart();
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  const addItem = async (productId, qty = 1) => {
    if (!cartId) {
      await createCart();
      // After creating cart, addItem will be called again
      const newCart = await api.createCart();
      setCartId(newCart.cartId);
      localStorage.setItem('cartId', newCart.cartId);
    }
    try {
      await api.addItemToCart(cartId || localStorage.getItem('cartId'), productId, qty);
      await loadCart();
      setMessage('Item added to cart successfully');
      setMessageType('success');
    } catch (err) {
      setMessage('Failed to add item: ' + err.message);
      setMessageType('error');
    }
  };

  const removeItem = async (productId) => {
    try {
      await api.removeItemFromCart(cartId, productId);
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

  return (
    <div className="cart">
      <MessageBox 
        message={message} 
        type={messageType} 
        onClose={() => setMessage(null)} 
      />
      <h2>Shopping Cart</h2>
      
      {!cartId && (
        <div className="cart-empty">
          <p>No active cart. Create one to start shopping!</p>
          <button onClick={createCart} disabled={loading}>
            {loading ? 'Creating...' : 'Create Cart'}
          </button>
        </div>
      )}

      {cartId && (
        <>
          {loading && !cart && <div className="loading">Loading cart...</div>}
          
          {error && <div className="error">Error: {error}</div>}

          {cart && (
            <>
              {cart.items.length === 0 ? (
                <p>Your cart is empty.</p>
              ) : (
                <>
                  <table>
                    <thead>
                      <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Line Total</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      {cart.items.map((item) => (
                        <tr key={item.productId}>
                          <td>{item.title}</td>
                          <td>{formatPrice(item.unitPrice)}</td>
                          <td>{item.qty}</td>
                          <td>{formatPrice(item.lineTotal)}</td>
                          <td>
                            <button onClick={() => removeItem(item.productId)}>Remove</button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                  <div className="cart-total">
                    <strong>Total: {formatPrice(cart.totalPrice || 0)}</strong>
                  </div>
                </>
              )}
            </>
          )}

          <div className="add-to-cart">
            <h3>Available Products</h3>
            {productsLoading ? (
              <div className="loading">Loading products...</div>
            ) : products.length === 0 ? (
              <p>No products available.</p>
            ) : (
              <>
                <ul className="product-list-add">
                  {products.map((product) => (
                    <li key={product.id}>
                      <span className="product-info">
                        <strong>{product.title}</strong> - {formatPrice(product.price)}
                      </span>
                      <button onClick={() => addItem(product.id, 1)}>
                        Add to Cart
                      </button>
                    </li>
                  ))}
                </ul>
                <div className="pagination">
                  <button
                    disabled={pagination.page === 1}
                    onClick={() => loadProducts(pagination.page - 1)}
                  >
                    Previous
                  </button>
                  <span>
                    Page {pagination.page} of {pagination.totalPages}
                  </span>
                  <button
                    disabled={pagination.page >= pagination.totalPages}
                    onClick={() => loadProducts(pagination.page + 1)}
                  >
                    Next
                  </button>
                </div>
              </>
            )}
          </div>
        </>
      )}
    </div>
  );
}

export default Cart;
