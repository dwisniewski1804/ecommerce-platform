import React, { useState } from 'react';
import ProductList from './components/ProductList';
import ProductForm from './components/ProductForm';
import Cart from './components/Cart';
import './index.css';

function App() {
  const [view, setView] = useState('products');
  const [editingProduct, setEditingProduct] = useState(null);
  const [refreshKey, setRefreshKey] = useState(0);

  const handleEdit = (product) => {
    setEditingProduct(product);
    setView('form');
  };

  const handleCreate = () => {
    setEditingProduct(null);
    setView('form');
  };

  const handleSave = () => {
    setEditingProduct(null);
    setView('products');
    setRefreshKey((prev) => prev + 1);
  };

  const handleCancel = () => {
    setEditingProduct(null);
    setView('products');
  };

  return (
    <div className="app">
      <header>
        <h1>GOG Shopping</h1>
        <nav>
          <button onClick={() => setView('products')}>Products</button>
          <button onClick={() => setView('cart')}>Cart</button>
        </nav>
      </header>
      <main>
        {view === 'products' && (
          <>
            <div className="actions">
              <button onClick={handleCreate}>Create Product</button>
            </div>
            <ProductList
              key={refreshKey}
              onEdit={handleEdit}
              onDelete={() => setRefreshKey((prev) => prev + 1)}
            />
          </>
        )}
        {view === 'form' && (
          <ProductForm
            product={editingProduct}
            onSave={handleSave}
            onCancel={handleCancel}
          />
        )}
        {view === 'cart' && <Cart />}
      </main>
    </div>
  );
}

export default App;

