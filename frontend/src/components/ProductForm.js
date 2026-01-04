import React, { useState, useEffect } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import api from '../services/api';

function ProductForm() {
  const navigate = useNavigate();
  const { id } = useParams();
  const [title, setTitle] = useState('');
  const [price, setPrice] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (id) {
      loadProduct();
    }
  }, [id]);

  const loadProduct = async () => {
    try {
      setLoading(true);
      const product = await api.getProduct(id);
      setTitle(product.title);
      setPrice((product.price / 100).toFixed(2));
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);
    setError(null);

    const priceInCents = Math.round(parseFloat(price) * 100);

    try {
      if (id) {
        await api.updateProduct(id, { title, price: priceInCents });
      } else {
        await api.createProduct({ title, price: priceInCents });
      }
      navigate('/admin');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="product-form">
      <div className="form-header">
        <h2>{id ? 'Edit Product' : 'Create Product'}</h2>
        <button onClick={() => navigate('/admin')}>Back to List</button>
      </div>
      {error && <div className="error">Error: {error}</div>}
      <form onSubmit={handleSubmit}>
        <div className="form-group">
          <label htmlFor="title">Title:</label>
          <input
            id="title"
            type="text"
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            required
            disabled={loading}
          />
        </div>
        <div className="form-group">
          <label htmlFor="price">Price ($):</label>
          <input
            id="price"
            type="number"
            step="0.01"
            value={price}
            onChange={(e) => setPrice(e.target.value)}
            required
            min="0.01"
            disabled={loading}
          />
        </div>
        <div className="form-actions">
          <button type="submit" disabled={loading}>
            {loading ? 'Saving...' : (id ? 'Update Product' : 'Create Product')}
          </button>
          <button type="button" onClick={() => navigate('/admin')} disabled={loading}>
            Cancel
          </button>
        </div>
      </form>
    </div>
  );
}

export default ProductForm;
